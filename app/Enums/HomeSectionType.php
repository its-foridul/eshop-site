<?php

namespace App\Enums;

/**
 * Kinds of blocks the home page is built from.
 */
enum HomeSectionType: string
{
    case PromoBanners = 'promo_banners';
    case FeaturedCategories = 'featured_categories';
    case FeaturedProducts = 'featured_products';
    case NewArrivals = 'new_arrivals';
    case CategoryProducts = 'category_products';
    case Brands = 'brands';
    case RecentlyViewed = 'recently_viewed';
    case Testimonials = 'testimonials';
    case FlashSale = 'flash_sale';

    public function label(): string
    {
        return __('enums.section.'.$this->value);
    }

    /**
     * Only "products of a category" can be added more than once.
     */
    public function isRepeatable(): bool
    {
        return $this === self::CategoryProducts;
    }
}
