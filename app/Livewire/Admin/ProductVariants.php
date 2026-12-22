<?php

namespace App\Livewire\Admin;

use App\Exceptions\ShopApiException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CatalogSync;
use App\Services\ShopApi;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Choices of a product (colour, RAM/storage, …) on the product edit page.
 * Each choice can be linked to its own product in the shop software (own stock and price)
 * or share the main product's stock, at the main price plus an optional extra.
 */
class ProductVariants extends Component
{
    use RequiresArea;

    public const MAX_OPTIONS = 3;

    public Product $product;

    /** @var list<string> */
    public array $optionNames = ['', '', ''];

    /**
     * @var list<array{id: int|null, values: list<string>, swatch: string, image: string, shop_id: int|null, shop_label: string, shop_price: float|null, shop_stock: float|null, online_price: string, extra_price: string, active: bool}>
     */
    public array $rows = [];

    /** Comma lists to make every combination at once, one per option. @var list<string> */
    public array $generate = ['', '', ''];

    /** Row whose "link to shop product" search is open. */
    public ?int $linkRow = null;

    public string $linkSearch = '';

    /** @var list<array<string, mixed>> */
    public array $linkResults = [];

    public ?string $linkError = null;

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->optionNames = array_pad(array_slice(array_values((array) $product->option_names), 0, self::MAX_OPTIONS), self::MAX_OPTIONS, '');

        $this->rows = $product->variants()->get()->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'values' => array_pad(array_map('strval', array_values((array) $variant->values)), self::MAX_OPTIONS, ''),
            'swatch' => (string) $variant->swatch,
            'image' => (string) $variant->product_image_id,
            'shop_id' => $variant->shop_product_id,
            'shop_label' => (string) $variant->shop_name,
            'shop_price' => $variant->shop_price !== null ? (float) $variant->shop_price : null,
            'shop_stock' => (float) $variant->stock,
            'online_price' => $variant->online_price !== null ? (string) (float) $variant->online_price : '',
            'extra_price' => (float) $variant->extra_price ? (string) (float) $variant->extra_price : '',
            'active' => (bool) $variant->is_active,
        ])->all();
    }

    public function addRow(): void
    {
        $this->rows[] = $this->blankRow();
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->linkRow = null;
    }

    public function moveRow(int $index, int $direction): void
    {
        $other = $index + $direction;

        if (isset($this->rows[$index], $this->rows[$other])) {
            [$this->rows[$index], $this->rows[$other]] = [$this->rows[$other], $this->rows[$index]];
        }
    }

    /**
     * Make a row for every combination of the comma lists (rows that already exist are kept).
     */
    public function generateRows(): void
    {
        $lists = [];

        foreach (range(0, self::MAX_OPTIONS - 1) as $i) {
            $values = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($this->generate[$i] ?? ''))), fn ($value) => $value !== '')));

            if ($values !== []) {
                if (trim($this->optionNames[$i]) === '') {
                    $this->addError('optionNames.'.$i, __('Give this option a name first (e.g. Colour).'));

                    return;
                }

                $lists[$i] = $values;
            }
        }

        if ($lists === []) {
            $this->addError('generate', __('Type the values with commas, e.g. Black, Silver, Blue.'));

            return;
        }

        $combinations = [[]];

        foreach ($lists as $i => $values) {
            $next = [];

            foreach ($combinations as $combination) {
                foreach ($values as $value) {
                    $next[] = $combination + [$i => $value];
                }
            }

            $combinations = $next;
        }

        $existing = collect($this->rows)->map(fn (array $row) => $this->comboKey($row['values']))->all();

        foreach ($combinations as $combination) {
            $values = array_map(fn ($i) => $combination[$i] ?? '', range(0, self::MAX_OPTIONS - 1));

            if (! in_array($this->comboKey($values), $existing, true)) {
                $this->rows[] = [...$this->blankRow(), 'values' => $values];
            }
        }

        $this->generate = ['', '', ''];
    }

    public function openLink(int $index): void
    {
        $this->linkRow = $this->linkRow === $index ? null : $index;
        $this->linkSearch = '';
        $this->linkResults = [];
        $this->linkError = null;
    }

    public function updatedLinkSearch(ShopApi $api): void
    {
        if (mb_strlen(trim($this->linkSearch)) < 2) {
            $this->linkResults = [];

            return;
        }

        try {
            $this->linkResults = array_slice($api->products(trim($this->linkSearch), 1, null, 8)['data'] ?? [], 0, 8);
            $this->linkError = null;
        } catch (ShopApiException $e) {
            $this->linkResults = [];
            $this->linkError = $e->getMessage();
        }
    }

    /**
     * Link the open row to a shop product from the search results.
     */
    public function pickShopProduct(int $shopProductId): void
    {
        $row = collect($this->linkResults)->firstWhere('id', $shopProductId);

        if ($row === null || $this->linkRow === null || ! isset($this->rows[$this->linkRow])) {
            return;
        }

        $this->rows[$this->linkRow]['shop_id'] = (int) $row['id'];
        $this->rows[$this->linkRow]['shop_label'] = trim(($row['sku'] ?? '').' '.$row['name']);
        $this->rows[$this->linkRow]['shop_price'] = (float) ($row['price'] ?? 0);
        $this->rows[$this->linkRow]['shop_stock'] = max(0, (float) ($row['stock'] ?? 0));
        $this->linkRow = null;
    }

    public function unlink(int $index): void
    {
        if (isset($this->rows[$index])) {
            $this->rows[$index]['shop_id'] = null;
            $this->rows[$index]['shop_label'] = '';
            $this->rows[$index]['shop_price'] = null;
            $this->rows[$index]['shop_stock'] = null;
        }
    }

    /**
     * Remove every choice: the product is sold as one item again.
     */
    public function removeAll(CatalogSync $sync): void
    {
        $this->product->variants()->delete();
        $this->product->update(['option_names' => null]);
        $this->product->refreshChoiceSpecs();
        $this->product->recalculateStock();

        session()->flash('ok', __('Choices removed. The product is sold as one item again.'));
        $this->redirect(route('admin.products.edit', $this->product->id).'#variants');
    }

    public function save(CatalogSync $sync): void
    {
        $this->validate([
            'optionNames.*' => ['nullable', 'string', 'max:40'],
            'rows.*.values.*' => ['nullable', 'string', 'max:60'],
            'rows.*.swatch' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'rows.*.online_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'rows.*.extra_price' => ['nullable', 'numeric', 'min:-9999999', 'max:9999999'],
        ], [], [
            'rows.*.online_price' => __('Own price'),
            'rows.*.extra_price' => __('Extra price'),
        ]);

        // Only the named options count; their values move along with them.
        $used = array_keys(array_filter($this->optionNames, fn ($name) => trim((string) $name) !== ''));
        $names = array_map(fn ($i) => trim($this->optionNames[$i]), $used);

        if ($this->rows !== [] && $names === []) {
            throw ValidationException::withMessages(['optionNames.0' => __('Give at least one option a name (e.g. Colour).')]);
        }

        $imageIds = $this->product->images()->pluck('id')->map(fn ($id) => (string) $id)->all();
        $seen = [];

        foreach ($this->rows as $index => $row) {
            $values = array_map(fn ($i) => trim((string) ($row['values'][$i] ?? '')), $used);

            foreach ($values as $position => $value) {
                if ($value === '') {
                    throw ValidationException::withMessages(["rows.{$index}.values.{$used[$position]}" => __('Fill in :option for every choice.', ['option' => $names[$position]])]);
                }
            }

            $key = $this->comboKey($values);

            if (isset($seen[$key])) {
                throw ValidationException::withMessages(["rows.{$index}.values.{$used[0]}" => __('“:choice” is there twice.', ['choice' => implode(' · ', $values)])]);
            }

            $seen[$key] = true;

            if ($row['image'] !== '' && ! in_array((string) $row['image'], $imageIds, true)) {
                $this->rows[$index]['image'] = '';
            }
        }

        $keep = [];

        foreach (array_values($this->rows) as $position => $row) {
            $linked = $row['shop_id'] !== null;
            $attributes = [
                'values' => array_map(fn ($i) => trim((string) ($row['values'][$i] ?? '')), $used),
                'swatch' => $row['swatch'] ?: null,
                'product_image_id' => $row['image'] !== '' ? (int) $row['image'] : null,
                'shop_product_id' => $linked ? (int) $row['shop_id'] : null,
                'shop_name' => $linked ? $row['shop_label'] : null,
                'shop_price' => $linked ? $row['shop_price'] : null,
                'stock' => $linked ? (float) $row['shop_stock'] : 0,
                'online_price' => trim((string) $row['online_price']) === '' ? null : (float) $row['online_price'],
                'extra_price' => trim((string) $row['extra_price']) === '' ? 0 : (float) $row['extra_price'],
                'is_active' => (bool) $row['active'],
                'sort_order' => $position,
            ];

            $variant = $row['id'] ? $this->product->variants()->find($row['id']) : null;
            $variant ? $variant->update($attributes) : $variant = $this->product->variants()->create($attributes);
            $keep[] = $variant->id;
        }

        $this->product->variants()->whereNotIn('id', $keep)->delete();
        $this->product->update(['option_names' => $this->rows === [] ? null : $names]);
        $this->product->refreshChoiceSpecs();

        // Fresh stock and price of linked shop products (the last known numbers stay if the shop is offline).
        if (! $sync->refreshQuietly(collect([$this->product->fresh()]))) {
            $this->product->fresh()->recalculateStock();
        }

        session()->flash('ok', __('Choices saved.'));
        $this->redirect(route('admin.products.edit', $this->product->id).'#variants');
    }

    protected function area(): string
    {
        return 'products';
    }

    public function render(): View
    {
        return view('livewire.admin.product-variants', [
            'images' => $this->product->images()->get(),
            'mainPrice' => $this->product->price(),
        ]);
    }

    /**
     * @return array{id: null, values: list<string>, swatch: string, image: string, shop_id: null, shop_label: string, shop_price: null, shop_stock: null, online_price: string, extra_price: string, active: bool}
     */
    private function blankRow(): array
    {
        return ['id' => null, 'values' => ['', '', ''], 'swatch' => '', 'image' => '', 'shop_id' => null, 'shop_label' => '', 'shop_price' => null, 'shop_stock' => null, 'online_price' => '', 'extra_price' => '', 'active' => true];
    }

    /**
     * @param  list<string>  $values
     */
    private function comboKey(array $values): string
    {
        return mb_strtolower(implode('|', array_map('trim', $values)));
    }
}
