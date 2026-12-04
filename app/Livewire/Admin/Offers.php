<?php

namespace App\Livewire\Admin;

use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\Testimonial;
use App\Services\ImageService;
use App\Services\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Offers & reviews: coupons, buy-together offers, customer reviews and testimonials.
 */
#[Layout('layouts::admin')]
class Offers extends Component
{
    use RequiresArea, WithFileUploads;

    #[Url]
    public string $tab = 'coupons';

    /*
     * ---------- Coupons ----------
     */

    public ?int $couponId = null;

    public bool $couponForm = false;

    /** @var array{code: string, type: string, value: string, min_order: string, max_discount: string, starts_at: string, ends_at: string, usage_limit: string, per_phone_limit: string, is_active: bool} */
    public array $coupon = [];

    public function newCoupon(): void
    {
        $this->couponId = null;
        $this->coupon = ['code' => '', 'type' => 'fixed', 'value' => '', 'min_order' => '0', 'max_discount' => '', 'starts_at' => '', 'ends_at' => '', 'usage_limit' => '', 'per_phone_limit' => '1', 'is_active' => true];
        $this->resetValidation();
        $this->couponForm = true;
    }

    public function editCoupon(int $id): void
    {
        $c = Coupon::query()->findOrFail($id);
        $this->couponId = $c->id;
        $this->coupon = [
            'code' => $c->code,
            'type' => $c->type,
            'value' => (string) ((float) $c->value),
            'min_order' => (string) ((float) $c->min_order),
            'max_discount' => $c->max_discount !== null ? (string) ((float) $c->max_discount) : '',
            'starts_at' => $c->starts_at?->format('Y-m-d\TH:i') ?? '',
            'ends_at' => $c->ends_at?->format('Y-m-d\TH:i') ?? '',
            'usage_limit' => (string) ($c->usage_limit ?? ''),
            'per_phone_limit' => (string) ($c->per_phone_limit ?? ''),
            'is_active' => $c->is_active,
        ];
        $this->resetValidation();
        $this->couponForm = true;
    }

    public function saveCoupon(): void
    {
        $this->coupon['code'] = strtoupper(preg_replace('/\s+/', '', (string) ($this->coupon['code'] ?? '')));

        $this->validate([
            'coupon.code' => ['required', 'alpha_num', 'max:30', Rule::unique('coupons', 'code')->ignore($this->couponId)],
            'coupon.type' => ['required', Rule::in(['fixed', 'percent'])],
            'coupon.value' => ['required', 'numeric', 'min:1', $this->coupon['type'] === 'percent' ? 'max:90' : 'max:100000'],
            'coupon.min_order' => ['nullable', 'numeric', 'min:0'],
            'coupon.max_discount' => ['nullable', 'numeric', 'min:1'],
            'coupon.starts_at' => ['nullable', 'date'],
            'coupon.ends_at' => ['nullable', 'date', 'after:coupon.starts_at'],
            'coupon.usage_limit' => ['nullable', 'integer', 'min:1'],
            'coupon.per_phone_limit' => ['nullable', 'integer', 'min:1'],
        ], [], [
            'coupon.code' => __('Code'),
            'coupon.value' => __('Discount'),
            'coupon.ends_at' => __('Ends'),
        ]);

        $blank = fn (string $key) => trim((string) ($this->coupon[$key] ?? '')) === '' ? null : $this->coupon[$key];

        Coupon::query()->updateOrCreate(['id' => $this->couponId], [
            'code' => $this->coupon['code'],
            'type' => $this->coupon['type'],
            'value' => $this->coupon['value'],
            'min_order' => $blank('min_order') ?? 0,
            'max_discount' => $this->coupon['type'] === 'percent' ? $blank('max_discount') : null,
            'starts_at' => $blank('starts_at'),
            'ends_at' => $blank('ends_at'),
            'usage_limit' => $blank('usage_limit'),
            'per_phone_limit' => $blank('per_phone_limit'),
            'is_active' => (bool) ($this->coupon['is_active'] ?? true),
        ]);

        $this->couponForm = false;
        session()->flash('ok', __('Coupon saved.'));
    }

    public function toggleCoupon(int $id): void
    {
        $c = Coupon::query()->findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
    }

    public function deleteCoupon(int $id): void
    {
        Coupon::query()->findOrFail($id)->delete();
    }

    /*
     * ---------- Buy together offers ----------
     */

    public ?int $bundleId = null;

    public bool $bundleForm = false;

    public string $bundleName = '';

    public string $bundleNameBn = '';

    public string $bundleDiscount = '';

    /** @var list<int> */
    public array $bundleProducts = [];

    public string $bundleSearch = '';

    public function newBundle(): void
    {
        $this->reset('bundleId', 'bundleName', 'bundleNameBn', 'bundleDiscount', 'bundleProducts', 'bundleSearch');
        $this->resetValidation();
        $this->bundleForm = true;
    }

    public function editBundle(int $id): void
    {
        $b = Bundle::query()->with('products')->findOrFail($id);
        $this->bundleId = $b->id;
        $this->bundleName = $b->name;
        $this->bundleNameBn = (string) $b->name_bn;
        $this->bundleDiscount = (string) ((float) $b->discount);
        $this->bundleProducts = $b->products->pluck('id')->all();
        $this->bundleSearch = '';
        $this->resetValidation();
        $this->bundleForm = true;
    }

    public function toggleBundleProduct(int $productId): void
    {
        $this->bundleProducts = in_array($productId, $this->bundleProducts, true)
            ? array_values(array_diff($this->bundleProducts, [$productId]))
            : [...$this->bundleProducts, $productId];
    }

    public function saveBundle(): void
    {
        $this->validate([
            'bundleName' => ['required', 'string', 'max:100'],
            'bundleNameBn' => ['nullable', 'string', 'max:100'],
            'bundleDiscount' => ['required', 'numeric', 'min:1'],
            'bundleProducts' => ['array', 'min:2'],
            'bundleProducts.*' => ['integer', 'exists:products,id'],
        ], ['bundleProducts.min' => __('Pick at least 2 products.')], [
            'bundleName' => __('Name'),
            'bundleDiscount' => __('Discount for the set'),
        ]);

        $setPrice = Product::query()->whereIn('id', $this->bundleProducts)->get()->sum(fn (Product $product) => $product->regularPrice());

        if ((float) $this->bundleDiscount >= $setPrice) {
            $this->addError('bundleDiscount', __('The discount must be less than the set price (:price).', ['price' => money($setPrice)]));

            return;
        }

        $bundle = Bundle::query()->updateOrCreate(['id' => $this->bundleId], [
            'name' => $this->bundleName,
            'name_bn' => $this->bundleNameBn ?: null,
            'discount' => $this->bundleDiscount,
        ]);
        $bundle->products()->sync($this->bundleProducts);

        $this->bundleForm = false;
        session()->flash('ok', __('Offer saved.'));
    }

    public function toggleBundle(int $id): void
    {
        $b = Bundle::query()->findOrFail($id);
        $b->update(['is_active' => ! $b->is_active]);
    }

    public function deleteBundle(int $id): void
    {
        Bundle::query()->findOrFail($id)->delete();
    }

    /*
     * ---------- Reviews ----------
     */

    #[Url(as: 'reviews', except: 'waiting')]
    public string $reviewFilter = 'waiting';

    public bool $autoPublish = false;

    public function mount(Settings $settings): void
    {
        $this->autoPublish = $settings->bool('reviews_auto_publish');
    }

    public function updatedAutoPublish(Settings $settings): void
    {
        $settings->save(['reviews_auto_publish' => $this->autoPublish]);
    }

    public function approveReview(int $id): void
    {
        Review::query()->findOrFail($id)->update(['is_approved' => true]);
    }

    public function hideReview(int $id): void
    {
        Review::query()->findOrFail($id)->update(['is_approved' => false]);
    }

    public function deleteReview(int $id, ImageService $images): void
    {
        $review = Review::query()->findOrFail($id);
        $images->delete($review->photo_path);
        $review->delete();
    }

    /*
     * ---------- Testimonials ----------
     */

    public ?int $testimonialId = null;

    public bool $testimonialForm = false;

    public string $tName = '';

    public string $tPlace = '';

    public string $tText = '';

    public int $tRating = 5;

    public ?TemporaryUploadedFile $tPhoto = null;

    public function newTestimonial(): void
    {
        $this->reset('testimonialId', 'tName', 'tPlace', 'tText', 'tRating', 'tPhoto');
        $this->resetValidation();
        $this->testimonialForm = true;
    }

    public function editTestimonial(int $id): void
    {
        $t = Testimonial::query()->findOrFail($id);
        $this->testimonialId = $t->id;
        $this->tName = $t->name;
        $this->tPlace = (string) $t->place;
        $this->tText = $t->text;
        $this->tRating = $t->rating;
        $this->tPhoto = null;
        $this->resetValidation();
        $this->testimonialForm = true;
    }

    public function saveTestimonial(ImageService $images): void
    {
        $this->validate([
            'tName' => ['required', 'string', 'max:100'],
            'tPlace' => ['nullable', 'string', 'max:100'],
            'tText' => ['required', 'string', 'max:500'],
            'tRating' => ['required', 'integer', 'min:1', 'max:5'],
            'tPhoto' => ['nullable', 'image', 'max:4096'],
        ], [], ['tName' => __('Name'), 'tText' => __('What they said')]);

        $testimonial = $this->testimonialId ? Testimonial::query()->findOrFail($this->testimonialId) : new Testimonial;
        $testimonial->fill(['name' => $this->tName, 'place' => $this->tPlace ?: null, 'text' => $this->tText, 'rating' => $this->tRating]);

        if ($this->tPhoto) {
            $images->delete($testimonial->photo_path);
            $testimonial->photo_path = $images->store($this->tPhoto, 'testimonials', 300);
        }

        $testimonial->save();
        $this->testimonialForm = false;
        session()->flash('ok', __('Saved.'));
    }

    public function toggleTestimonial(int $id): void
    {
        $t = Testimonial::query()->findOrFail($id);
        $t->update(['is_active' => ! $t->is_active]);
    }

    public function deleteTestimonial(int $id, ImageService $images): void
    {
        $t = Testimonial::query()->findOrFail($id);
        $images->delete($t->photo_path);
        $t->delete();
    }

    /**
     * Turn a good review into a home page testimonial in one click.
     */
    public function reviewToTestimonial(int $id): void
    {
        $review = Review::query()->findOrFail($id);

        Testimonial::query()->create([
            'name' => $review->shortName(),
            'text' => (string) ($review->comment ?: '★★★★★'),
            'rating' => $review->rating,
        ]);

        session()->flash('ok', __('Added to “What customers say” on the home page.'));
    }

    protected function area(): string
    {
        return 'marketing';
    }

    public function render(): View
    {
        $search = trim($this->bundleSearch);

        return view('livewire.admin.offers', [
            'coupons' => $this->tab === 'coupons' ? Coupon::query()->latest('id')->get() : collect(),
            'bundles' => $this->tab === 'bundles' ? Bundle::query()->with('products.mainImage')->latest('id')->get() : collect(),
            'bundlePickable' => $this->bundleForm
                ? Product::query()->with('mainImage')
                    ->where(fn ($q) => $q->whereIn('id', $this->bundleProducts)
                        ->orWhere(fn ($q) => $q->where('is_visible', true)->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('shop_name', 'like', "%{$search}%")))))
                    ->orderByRaw('COALESCE(name, shop_name)')
                    ->limit(40)
                    ->get()
                : collect(),
            'reviews' => $this->tab === 'reviews'
                ? Review::query()->with('product')
                    ->when($this->reviewFilter === 'waiting', fn ($q) => $q->where('is_approved', false))
                    ->when($this->reviewFilter === 'published', fn ($q) => $q->where('is_approved', true))
                    ->latest()->limit(100)->get()
                : collect(),
            'waitingReviews' => Review::query()->where('is_approved', false)->count(),
            'testimonials' => $this->tab === 'testimonials' ? Testimonial::query()->orderBy('sort_order')->latest('id')->get() : collect(),
        ])->title(__('Offers & reviews'));
    }
}
