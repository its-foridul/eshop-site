<?php

namespace App\Services;

use App\Enums\DeliveryMethod;
use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Works out what the customer pays: products, "buy together" offers, coupon and delivery.
 * Used by the cart, the checkout and when the order is saved, so all three always agree.
 */
class CartPricing
{
    public function __construct(private Settings $settings) {}

    /**
     * @param  Collection<int, array{product: Product, quantity: int, price: float, total: float}>  $lines
     * @return array{
     *     subtotal: float,
     *     bundles: list<array{bundle: Bundle, sets: int, discount: float}>,
     *     bundle_discount: float,
     *     coupon: Coupon|null,
     *     coupon_discount: float,
     *     coupon_problem: string|null,
     *     discount: float,
     *     delivery_charge: float,
     *     total: float,
     * }
     */
    public function quote(Collection $lines, ?string $couponCode = null, ?string $phone = null, ?DeliveryMethod $delivery = null, ?string $area = null): array
    {
        $subtotal = round($lines->sum('total'), 2);

        [$bundles, $bundleDiscount] = $this->bundles($lines);

        $coupon = null;
        $couponDiscount = 0.0;
        $couponProblem = null;

        if ($couponCode !== null && trim($couponCode) !== '') {
            $coupon = Coupon::findByCode($couponCode);
            $afterBundles = round($subtotal - $bundleDiscount, 2);

            if (! $coupon) {
                $couponProblem = __('This coupon code is not valid.');
            } elseif ($problem = $coupon->problemFor($afterBundles, $phone ?: null)) {
                $couponProblem = $problem;
                $coupon = null;
            } else {
                $couponDiscount = $coupon->discountFor($afterBundles);
            }
        }

        $discount = round(min($subtotal, $bundleDiscount + $couponDiscount), 2);
        $deliveryCharge = $delivery ? $this->deliveryCharge($delivery, $area, $subtotal - $discount) : 0.0;

        return [
            'subtotal' => $subtotal,
            'bundles' => $bundles,
            'bundle_discount' => $bundleDiscount,
            'coupon' => $coupon,
            'coupon_discount' => $couponDiscount,
            'coupon_problem' => $couponProblem,
            'discount' => $discount,
            'delivery_charge' => $deliveryCharge,
            'total' => round($subtotal - $discount + $deliveryCharge, 2),
        ];
    }

    public function deliveryCharge(DeliveryMethod $method, ?string $area, float $productsTotal): float
    {
        if ($method === DeliveryMethod::Pickup) {
            return 0.0;
        }

        $freeOver = (float) $this->settings->get('free_delivery_over');

        if ($freeOver > 0 && $productsTotal >= $freeOver) {
            return 0.0;
        }

        return (float) $this->settings->get($area === 'outside' ? 'delivery_charge_outside' : 'delivery_charge_inside');
    }

    /**
     * Offers whose products are all in the cart. Each unit counts towards one offer only
     * (bigger discounts first), so overlapping offers never give double discount.
     *
     * @param  Collection<int, array{product: Product, quantity: int, price: float, total: float}>  $lines
     * @return array{0: list<array{bundle: Bundle, sets: int, discount: float}>, 1: float}
     */
    private function bundles(Collection $lines): array
    {
        // Different choices of one product count together.
        $left = $lines->groupBy(fn (array $line) => $line['product']->id)->map(fn ($group) => (int) $group->sum('quantity'))->all();

        if (count($left) < 2) {
            return [[], 0.0];
        }

        $offers = Bundle::query()
            ->where('is_active', true)
            ->whereHas('products', fn ($query) => $query->whereIn('products.id', array_keys($left)))
            ->with('products')
            ->orderByDesc('discount')
            ->get();

        $applied = [];
        $total = 0.0;

        foreach ($offers as $offer) {
            $sets = $offer->setsIn($left);

            if ($sets < 1) {
                continue;
            }

            foreach ($offer->products as $product) {
                $left[$product->id] -= $sets;
            }

            $discount = round($sets * (float) $offer->discount, 2);
            $applied[] = ['bundle' => $offer, 'sets' => $sets, 'discount' => $discount];
            $total += $discount;
        }

        return [$applied, round($total, 2)];
    }
}
