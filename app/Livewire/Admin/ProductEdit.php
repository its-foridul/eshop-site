<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\CatalogSync;
use App\Services\ImageService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Website-only details of a product: name, text, photos, online price.
 * Shop data (stock, shop price, category) is shown read-only.
 */
#[Layout('layouts::admin')]
class ProductEdit extends Component
{
    use RequiresArea, WithFileUploads;

    public Product $product;

    public string $name = '';

    public string $name_bn = '';

    public string $description = '';

    public string $description_bn = '';

    public string $online_price = '';

    public string $compare_price = '';

    public bool $is_visible = true;

    public bool $is_featured = false;

    public int $sort_order = 0;

    public ?int $site_category_id = null;

    public string $extra_models = '';

    public string $sale_price = '';

    public string $sale_starts_at = '';

    public string $sale_ends_at = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    public ?string $syncNote = null;

    public bool $confirmRemove = false;

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->fill([
            'name' => (string) $product->name,
            'name_bn' => (string) $product->name_bn,
            'description' => (string) $product->description,
            'description_bn' => (string) $product->description_bn,
            'online_price' => $product->online_price !== null ? (string) (float) $product->online_price : '',
            'compare_price' => $product->compare_price !== null ? (string) (float) $product->compare_price : '',
            'is_visible' => (bool) ($product->is_visible ?? true),
            'is_featured' => (bool) $product->is_featured,
            'sort_order' => (int) $product->sort_order,
            'site_category_id' => $product->site_category_id,
            'extra_models' => (string) $product->extra_models,
            'sale_price' => $product->sale_price !== null ? (string) (float) $product->sale_price : '',
            'sale_starts_at' => $product->sale_starts_at?->format('Y-m-d\TH:i') ?? '',
            'sale_ends_at' => $product->sale_ends_at?->format('Y-m-d\TH:i') ?? '',
        ]);
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'nullable|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'description_bn' => 'nullable|string|max:5000',
            'online_price' => 'nullable|numeric|min:0|max:9999999',
            'compare_price' => 'nullable|numeric|min:0|max:9999999',
            'is_visible' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer|min:-9999|max:9999',
            'site_category_id' => 'required|integer|exists:categories,id',
            'extra_models' => 'nullable|string|max:500',
            'sale_price' => 'nullable|numeric|min:0|max:9999999',
            'sale_starts_at' => 'nullable|date',
            'sale_ends_at' => 'nullable|date|after:sale_starts_at',
        ], [], [
            'online_price' => __('Online price'),
            'compare_price' => __('Old price (crossed out)'),
            'site_category_id' => __('Category'),
            'sale_price' => __('Flash sale price'),
            'sale_starts_at' => __('Sale starts'),
            'sale_ends_at' => __('Sale ends'),
        ]);

        foreach (['name', 'name_bn', 'description', 'description_bn', 'online_price', 'compare_price', 'extra_models', 'sale_price', 'sale_starts_at', 'sale_ends_at'] as $field) {
            $data[$field] = trim((string) $data[$field]) === '' ? null : $data[$field];
        }

        $regularPrice = (float) ($data['online_price'] ?? $this->product->shop_price);

        if ($data['sale_price'] !== null && (float) $data['sale_price'] >= $regularPrice) {
            $this->addError('sale_price', __('The flash sale price must be lower than the normal price (:price).', ['price' => money($regularPrice)]));

            return;
        }

        $newName = $data['name'] ?: $this->product->shop_name;

        if ($newName !== ($this->product->name ?: $this->product->shop_name)) {
            $data['slug'] = Product::uniqueSlug($newName, $this->product->id);
        }

        $this->product->update($data);

        session()->flash('ok', __('Saved.'));
        $this->redirectRoute('admin.products.edit', $this->product->id);
    }

    public function updatedPhotos(ImageService $images): void
    {
        $this->validate(['photos.*' => 'image|max:8192'], [], ['photos.*' => __('Photo')]);

        $next = (int) $this->product->images()->max('sort_order') + 1;

        foreach ($this->photos as $photo) {
            $this->product->images()->create([
                'path' => $images->store($photo),
                'sort_order' => $next++,
            ]);
        }

        $this->photos = [];
    }

    public function makeMain(int $imageId): void
    {
        $min = (int) $this->product->images()->min('sort_order');
        $this->product->images()->whereKey($imageId)->update(['sort_order' => $min - 1]);
    }

    public function move(int $imageId, int $direction): void
    {
        $images = $this->product->images()->get()->values();
        $index = $images->search(fn ($image) => $image->id === $imageId);
        $swap = $index === false ? null : $images->get($index + $direction);

        if ($index === false || ! $swap) {
            return;
        }

        foreach ($images as $i => $image) {
            $image->update(['sort_order' => $i]);
        }

        $images[$index]->update(['sort_order' => $index + $direction]);
        $swap->update(['sort_order' => $index]);
    }

    public function deleteImage(int $imageId, ImageService $images): void
    {
        $image = ProductImage::query()->where('product_id', $this->product->id)->findOrFail($imageId);
        $images->delete($image->path);
        $image->delete();
    }

    public function refreshFromShop(CatalogSync $sync): void
    {
        $this->syncNote = $sync->refreshQuietly(collect([$this->product]))
            ? __('Updated from the shop.')
            : __('Could not reach the shop software. Showing the last known data.');

        $this->product->refresh();
    }

    /**
     * Take the product off the website (the shop software is not touched).
     */
    public function removeFromSite(ImageService $images): void
    {
        if (! $this->confirmRemove) {
            $this->confirmRemove = true;

            return;
        }

        foreach ($this->product->images as $image) {
            $images->delete($image->path);
        }

        $this->product->delete();

        session()->flash('ok', __('Removed from the website.'));
        $this->redirectRoute('admin.products');
    }

    protected function area(): string
    {
        return 'products';
    }

    public function render(): View
    {
        $this->product->load('images');

        return view('livewire.admin.product-edit', [
            'categories' => Category::query()->whereNull('parent_id')->with('children')->ordered()->get(),
        ])->title($this->product->name ?: $this->product->shop_name);
    }
}
