<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Services\ImageService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The website's own categories: main categories and their sub-categories.
 */
#[Layout('layouts::admin')]
class CategoryIndex extends Component
{
    use RequiresArea, WithFileUploads;

    public bool $editing = false;

    public ?int $categoryId = null;

    public string $name = '';

    public string $name_bn = '';

    public ?int $parent_id = null;

    public int $sort_order = 0;

    public bool $is_visible = true;

    public ?TemporaryUploadedFile $image = null;

    public ?string $currentImage = null;

    public ?int $deletingId = null;

    /**
     * Open the form for a new category, optionally under a main category.
     */
    public function create(?int $parentId = null): void
    {
        $this->resetForm();
        $this->parent_id = $parentId;
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $category = Category::query()->findOrFail($id);

        $this->resetForm();
        $this->fill([
            'categoryId' => $category->id,
            'name' => $category->name,
            'name_bn' => (string) $category->name_bn,
            'parent_id' => $category->parent_id,
            'sort_order' => $category->sort_order,
            'is_visible' => $category->is_visible,
            'currentImage' => $category->image_path,
        ]);
        $this->editing = true;
    }

    public function save(ImageService $images): void
    {
        $hasChildren = $this->categoryId && Category::query()->where('parent_id', $this->categoryId)->exists();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_bn' => ['nullable', 'string', 'max:100'],
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$this->categoryId])),
                Rule::prohibitedIf($hasChildren),
            ],
            'sort_order' => ['integer', 'min:-9999', 'max:9999'],
            'is_visible' => ['boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ], [
            'parent_id.prohibited' => __('This category has sub-categories, so it must stay a main category.'),
        ], [
            'name' => __('Name (English)'),
            'parent_id' => __('Main category'),
        ]);

        unset($data['image']);
        $data['name_bn'] = trim($data['name_bn']) ?: null;

        $category = $this->categoryId ? Category::query()->findOrFail($this->categoryId) : new Category;

        if (! $category->exists || $category->name !== $data['name']) {
            $data['slug'] = Category::uniqueSlug($data['name'], $category->id);
        }

        if ($this->image) {
            $images->delete($category->image_path);
            $data['image_path'] = $images->store($this->image, 'categories', 400);
        }

        $category->fill($data)->save();

        $this->editing = false;
        $this->resetForm();
        session()->flash('ok', __('Category saved.'));
    }

    public function removeImage(ImageService $images): void
    {
        if ($this->categoryId) {
            $category = Category::query()->findOrFail($this->categoryId);
            $images->delete($category->image_path);
            $category->update(['image_path' => null]);
        }

        $this->currentImage = null;
    }

    /**
     * Move a category up or down among its siblings (menu order).
     */
    public function move(int $id, int $direction): void
    {
        $category = Category::query()->findOrFail($id);
        $siblings = Category::query()
            ->when($category->parent_id, fn ($query) => $query->where('parent_id', $category->parent_id), fn ($query) => $query->whereNull('parent_id'))
            ->ordered()
            ->get()
            ->values();

        $index = $siblings->search(fn (Category $item) => $item->id === $category->id);
        $neighbour = $siblings->get($index + ($direction < 0 ? -1 : 1));

        if (! $neighbour) {
            return;
        }

        foreach ($siblings as $i => $item) {
            $item->update(['sort_order' => $i]);
        }

        $siblings[$index]->update(['sort_order' => $index + ($direction < 0 ? -1 : 1)]);
        $neighbour->update(['sort_order' => $index]);
    }

    /**
     * Switch "show in top menu" or "show on home page category board".
     */
    public function toggle(int $id, string $field): void
    {
        abort_unless(in_array($field, ['show_in_menu', 'show_on_home', 'is_visible'], true), 400);

        $category = Category::query()->findOrFail($id);
        $category->update([$field => ! $category->{$field}]);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    /**
     * Delete a category. Its products stay on the website without a category.
     */
    public function delete(ImageService $images): void
    {
        $category = Category::query()->withCount('children')->findOrFail($this->deletingId);

        if ($category->children_count > 0) {
            $this->addError('delete', __('Delete or move its sub-categories first.'));
            $this->deletingId = null;

            return;
        }

        $images->delete($category->image_path);
        $category->delete();
        $this->deletingId = null;

        session()->flash('ok', __('Category deleted.'));
    }

    public function cancel(): void
    {
        $this->editing = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('categoryId', 'name', 'name_bn', 'parent_id', 'sort_order', 'is_visible', 'image', 'currentImage');
        $this->resetValidation();
    }

    protected function area(): string
    {
        return 'categories';
    }

    public function render(): View
    {
        $mains = Category::query()
            ->whereNull('parent_id')
            ->withCount('products')
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->ordered()
            ->get();

        return view('livewire.admin.category-index', [
            'mains' => $mains,
            'parentOptions' => $mains->reject(fn (Category $main) => $main->id === $this->categoryId),
            'deleting' => $this->deletingId ? Category::query()->withCount(['products', 'children'])->find($this->deletingId) : null,
        ])->title(__('Categories'));
    }
}
