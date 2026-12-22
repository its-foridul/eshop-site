<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\ProductSpec;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Details of a product (RAM: 8GB, Display: AMOLED, …) on the product edit page.
 * They show on the product page and become filters on the shop pages.
 */
class ProductSpecs extends Component
{
    use RequiresArea;

    public const MAX_ROWS = 40;

    public Product $product;

    /** @var list<array{name: string, value: string}> */
    public array $rows = [];

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->rows = $product->specs()->where('source', ProductSpec::SOURCE_SPEC)->get()
            ->map(fn (ProductSpec $spec) => ['name' => $spec->name, 'value' => $spec->value])
            ->all();

        if ($this->rows === []) {
            $this->addRow();
        }
    }

    public function addRow(string $name = ''): void
    {
        if (count($this->rows) < self::MAX_ROWS) {
            $this->rows[] = ['name' => $name, 'value' => ''];
        }
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function move(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (isset($this->rows[$index], $this->rows[$target])) {
            [$this->rows[$index], $this->rows[$target]] = [$this->rows[$target], $this->rows[$index]];
        }
    }

    /**
     * Add empty rows for the details other products of this category use, so names stay the same.
     */
    public function useCategoryNames(): void
    {
        $have = collect($this->rows)->map(fn (array $row) => mb_strtolower(trim($row['name'])))->filter()->all();
        $this->rows = array_values(array_filter($this->rows, fn (array $row) => trim($row['name']) !== '' || trim($row['value']) !== ''));

        foreach ($this->categoryNames() as $name) {
            if (! in_array(mb_strtolower($name), $have, true)) {
                $this->addRow($name);
            }
        }

        if ($this->rows === []) {
            $this->addRow();
        }
    }

    public function save(): void
    {
        $this->validate([
            'rows' => ['array', 'max:'.self::MAX_ROWS],
            'rows.*.name' => ['nullable', 'string', 'max:60'],
            'rows.*.value' => ['nullable', 'string', 'max:120'],
        ], [], [
            'rows.*.name' => __('Detail name'),
            'rows.*.value' => __('Value'),
        ]);

        $clean = [];

        foreach ($this->rows as $index => $row) {
            $name = trim($row['name']);
            $value = trim($row['value']);

            if ($name === '' && $value === '') {
                continue;
            }

            if ($name === '' || $value === '') {
                throw ValidationException::withMessages([
                    "rows.{$index}.".($name === '' ? 'name' : 'value') => __('Fill in both the name and the value, or leave both empty.'),
                ]);
            }

            // The same detail twice adds nothing.
            $clean[mb_strtolower($name.'|'.$value)] = ['name' => $name, 'value' => $value];
        }

        $this->product->specs()->where('source', ProductSpec::SOURCE_SPEC)->delete();

        foreach (array_values($clean) as $position => $row) {
            $this->product->specs()->create($row + ['source' => ProductSpec::SOURCE_SPEC, 'sort_order' => $position]);
        }

        $this->rows = array_values($clean) ?: [['name' => '', 'value' => '']];
        session()->flash('specs_ok', __('Details saved. Customers can now filter by them.'));
    }

    /**
     * Names used by other products in the same website category, most used first.
     *
     * @return Collection<int, string>
     */
    private function categoryNames(): Collection
    {
        if (! $this->product->site_category_id) {
            return collect();
        }

        return ProductSpec::query()
            ->where('source', ProductSpec::SOURCE_SPEC)
            ->where('product_id', '!=', $this->product->id)
            ->whereHas('product', fn ($query) => $query->where('site_category_id', $this->product->site_category_id))
            ->selectRaw('name, count(*) as uses, min(sort_order) as first_position')
            ->groupBy('name')
            ->orderBy('first_position')
            ->orderByDesc('uses')
            ->limit(self::MAX_ROWS)
            ->pluck('name');
    }

    protected function area(): string
    {
        return 'products';
    }

    public function render(): View
    {
        // Typing suggestions so the same detail is always written the same way.
        $known = ProductSpec::query()
            ->where('source', ProductSpec::SOURCE_SPEC)
            ->select('name', 'value')
            ->distinct()
            ->limit(2000)
            ->get();

        return view('livewire.admin.product-specs', [
            'nameSuggestions' => $known->pluck('name')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'valueSuggestions' => $known->groupBy(fn (ProductSpec $spec) => mb_strtolower($spec->name))
                ->map(fn (Collection $specs) => $specs->pluck('value')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()),
            'categoryNames' => $this->categoryNames(),
            'choiceSpecs' => $this->product->specs()->where('source', ProductSpec::SOURCE_VARIANT)->get()->groupBy('name'),
        ]);
    }
}
