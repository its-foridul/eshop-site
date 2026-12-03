<?php

namespace Database\Seeders;

use App\Enums\BannerPosition;
use App\Enums\HomeSectionType;
use App\Models\Banner;
use App\Models\Category;
use App\Models\HomeSection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Sample website content for a mobile accessories shop: categories with
 * sub-categories and line icons, slider/side/promo banners and home sections.
 * All pictures are drawn here as SVG (no outside images). Safe to run again:
 * existing categories (matched by English name) are updated, not doubled.
 *
 * php artisan db:seed --class=SampleContentSeeder
 */
class SampleContentSeeder extends Seeder
{
    private const ORANGE = '#f26b1d';

    public function run(): void
    {
        $this->categories();
        $this->banners();
        $this->sections();
    }

    /**
     * Main categories (with icon) and their sub-categories (with icon).
     */
    private function categories(): void
    {
        $tree = [
            ['Smartphone', 'স্মার্টফোন', 'phone', [
                ['Android Phone', 'অ্যান্ড্রয়েড ফোন', 'phone'],
                ['iPhone', 'আইফোন', 'phone'],
                ['Feature Phone', 'বাটন ফোন', 'keypad'],
            ]],
            ['Chargers & Cables', 'চার্জার ও ক্যাবল', 'charger', [
                ['Fast Charger', 'ফাস্ট চার্জার', 'charger'],
                ['Car Charger', 'কার চার্জার', 'car'],
                ['Type-C Cable', 'টাইপ-সি ক্যাবল', 'cable'],
                ['Lightning Cable', 'লাইটনিং ক্যাবল', 'cable'],
                ['Micro USB Cable', 'মাইক্রো ইউএসবি ক্যাবল', 'cable'],
            ]],
            ['Power Bank', 'পাওয়ার ব্যাংক', 'powerbank', [
                ['10000 mAh', '১০০০০ এমএএইচ', 'powerbank'],
                ['20000 mAh', '২০০০০ এমএএইচ', 'powerbank'],
            ]],
            ['HeadPhones', 'হেডফোন ও ইয়ারফোন', 'headphone', [
                ['Earbuds (TWS)', 'ইয়ারবাডস', 'earbuds'],
                ['Wired Earphone', 'তারের ইয়ারফোন', 'earphone'],
                ['Headphone', 'হেডফোন', 'headphone'],
                ['Neckband', 'নেকব্যান্ড', 'neckband'],
            ]],
            ['Smart Watch', 'স্মার্ট ওয়াচ', 'watch', [
                ['Smart Watch', 'স্মার্ট ওয়াচ', 'watch', 'smart-watches'],
                ['Fitness Band', 'ফিটনেস ব্যান্ড', 'band'],
            ]],
            ['Bluetooth Speaker', 'ব্লুটুথ স্পিকার', 'speaker', [
                ['Mini Speaker', 'মিনি স্পিকার', 'speaker'],
                ['Party Speaker', 'পার্টি স্পিকার', 'speaker'],
            ]],
            ['Cover & Protector', 'কভার ও প্রোটেক্টর', 'cover', [
                ['Back Cover', 'ব্যাক কভার', 'cover'],
                ['Glass Protector', 'গ্লাস প্রোটেক্টর', 'glass'],
            ]],
            ['Memory & Storage', 'মেমোরি ও স্টোরেজ', 'sdcard', [
                ['Memory Card', 'মেমোরি কার্ড', 'sdcard'],
                ['Pen Drive', 'পেনড্রাইভ', 'pendrive'],
                ['OTG Adapter', 'ওটিজি অ্যাডাপ্টার', 'otg'],
            ]],
            ['Spare Parts', 'স্পেয়ার পার্টস', 'tools', [
                ['Display', 'ডিসপ্লে', 'phone'],
                ['Battery', 'ব্যাটারি', 'battery'],
                ['Charging Port', 'চার্জিং পোর্ট', 'port'],
            ]],
            ['Gadgets', 'গ্যাজেট', 'gadget', [
                ['Selfie Stick', 'সেলফি স্টিক', 'selfie'],
                ['Ring Light', 'রিং লাইট', 'ringlight'],
                ['Phone Holder', 'ফোন হোল্ডার', 'holder'],
            ]],
        ];

        foreach ($tree as $mainIndex => [$name, $nameBn, $icon, $children]) {
            $main = $this->category($name, $nameBn, $icon, null, $mainIndex);

            foreach ($children as $childIndex => $child) {
                $this->category($child[0], $child[1], $child[2], $main->id, $childIndex, $child[3] ?? null);
            }
        }
    }

    private function category(string $name, string $nameBn, string $icon, ?int $parentId, int $order, ?string $slug = null): Category
    {
        $category = Category::query()
            ->where('name', $name)
            ->where(fn ($query) => $parentId ? $query->where('parent_id', $parentId) : $query->whereNull('parent_id'))
            ->first() ?? new Category;

        $category->fill([
            'parent_id' => $parentId,
            'name' => $name,
            'name_bn' => $nameBn,
            'slug' => $category->slug ?: Category::uniqueSlug($slug ?? $name, $category->id),
            'image_path' => $this->putIcon($icon),
            'sort_order' => $order,
            'is_visible' => true,
            'show_in_menu' => true,
            'show_on_home' => $parentId === null,
        ])->save();

        return $category;
    }

    /**
     * Save an orange line icon (64×64 SVG) and return its storage path.
     */
    private function putIcon(string $name): string
    {
        $shapes = [
            'phone' => '<rect x="19" y="6" width="26" height="52" rx="5"/><path d="M28 12h8M30 51h4"/>',
            'keypad' => '<rect x="18" y="6" width="28" height="52" rx="6"/><rect x="23" y="11" width="18" height="14" rx="2"/><path d="M25 32h2M31 32h2M37 32h2M25 39h2M31 39h2M37 39h2M25 46h2M31 46h2M37 46h2"/>',
            'charger' => '<rect x="16" y="22" width="32" height="30" rx="6"/><path d="M26 22V10M38 22V10M32 30l-5 9h10l-5 9"/>',
            'car' => '<path d="M10 40l5-14a5 5 0 0 1 5-3h24a5 5 0 0 1 5 3l5 14v10H10z"/><circle cx="20" cy="46" r="3"/><circle cx="44" cy="46" r="3"/><path d="M33 8l-4 8h6l-4 8"/>',
            'cable' => '<path d="M14 8v12a6 6 0 0 0 6 6h0a6 6 0 0 1 6 6v6a6 6 0 0 0 6 6h0a6 6 0 0 1 6 6v6"/><rect x="10" y="4" width="8" height="8" rx="2"/><rect x="34" y="52" width="8" height="8" rx="2"/>',
            'powerbank' => '<rect x="16" y="6" width="32" height="52" rx="7"/><path d="M33 18l-6 12h10l-6 12"/><path d="M28 52h8"/>',
            'headphone' => '<path d="M12 38v-6a20 20 0 0 1 40 0v6"/><rect x="10" y="36" width="10" height="18" rx="4"/><rect x="44" y="36" width="10" height="18" rx="4"/>',
            'earbuds' => '<circle cx="20" cy="24" r="9"/><path d="M24 31l3 21"/><circle cx="44" cy="24" r="9"/><path d="M40 31l-3 21"/>',
            'earphone' => '<circle cx="18" cy="16" r="7"/><circle cx="46" cy="16" r="7"/><path d="M18 23c0 14 14 14 14 24M46 23c0 14-14 14-14 24M32 47v10"/>',
            'neckband' => '<path d="M10 20c0 22 44 22 44 0"/><rect x="6" y="12" width="8" height="12" rx="3"/><rect x="50" y="12" width="8" height="12" rx="3"/><circle cx="18" cy="48" r="4"/><circle cx="46" cy="48" r="4"/><path d="M14 24l4 20M50 24l-4 20"/>',
            'watch' => '<rect x="17" y="17" width="30" height="30" rx="8"/><path d="M24 17l2-11h12l2 11M24 47l2 11h12l2-11M32 26v7l5 3"/>',
            'band' => '<rect x="23" y="16" width="18" height="32" rx="8"/><path d="M27 16V6h10v10M27 48v10h10V48M28 28h8M28 34h5"/>',
            'speaker' => '<rect x="14" y="6" width="36" height="52" rx="8"/><circle cx="32" cy="38" r="10"/><circle cx="32" cy="38" r="3"/><circle cx="32" cy="17" r="4"/>',
            'cover' => '<rect x="18" y="5" width="28" height="54" rx="7"/><rect x="23" y="10" width="10" height="12" rx="3"/><circle cx="28" cy="16" r="2"/>',
            'glass' => '<rect x="18" y="6" width="28" height="52" rx="5"/><path d="M24 20l8-8M24 30l16-16M30 34l10-10"/>',
            'sdcard' => '<path d="M20 6h20l8 8v44H20z"/><path d="M26 6v8M31 6v8M36 6v8M41 9v6"/><path d="M26 40h16"/>',
            'pendrive' => '<rect x="20" y="20" width="24" height="38" rx="5"/><rect x="25" y="6" width="14" height="14" rx="1"/><path d="M29 11h2M33 11h2"/>',
            'otg' => '<rect x="10" y="22" width="22" height="20" rx="4"/><rect x="32" y="27" width="16" height="10" rx="2"/><path d="M48 32h8M16 32h10"/>',
            'tools' => '<path d="M40 8a10 10 0 0 0-10 13L10 41l7 7 20-20A10 10 0 0 0 50 18l-6 6-6-2-2-6z"/><path d="M14 10l12 12M44 42l10 10"/>',
            'battery' => '<rect x="18" y="10" width="28" height="48" rx="5"/><path d="M26 10V5h12v5M33 22l-5 10h8l-5 10"/>',
            'port' => '<rect x="10" y="22" width="44" height="20" rx="10"/><rect x="18" y="29" width="28" height="6" rx="3"/>',
            'gadget' => '<rect x="8" y="16" width="30" height="40" rx="5"/><rect x="34" y="6" width="22" height="22" rx="5"/><circle cx="45" cy="17" r="5"/><path d="M18 48h10"/>',
            'selfie' => '<rect x="26" y="4" width="16" height="26" rx="3"/><path d="M34 30v28M28 58h12M30 36h8"/>',
            'ringlight' => '<circle cx="32" cy="24" r="16"/><circle cx="32" cy="24" r="9"/><path d="M32 40v18M24 58h16"/>',
            'holder' => '<rect x="20" y="6" width="24" height="34" rx="4"/><path d="M14 22v12a6 6 0 0 0 6 6h24a6 6 0 0 0 6-6V22M32 40v12M22 58h20"/>',
        ];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64" fill="none" stroke="'.self::ORANGE.'" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">'.($shapes[$name] ?? $shapes['gadget']).'</svg>';
        $path = "categories/icons/{$name}.svg";
        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    /**
     * Slider, side and promo banners. Earlier banners are only hidden, not deleted.
     */
    private function banners(): void
    {
        Banner::query()->where('image_path', 'not like', 'banners/sample/%')->update(['is_active' => false]);

        $slug = fn (string $name) => Category::query()->where('name', $name)->whereNull('parent_id')->value('slug');

        $banners = [
            [BannerPosition::Slider, 'slide-1', 'নতুন স্মার্টফোন', 'সেরা দামে, অফিসিয়াল ওয়ারেন্টিসহ', 'এখনই কিনুন', ['#0b1d3a', '#1d4ed8'], 'phone', $slug('Smartphone')],
            [BannerPosition::Slider, 'slide-2', 'ইয়ারবাডস মেলা', '৩০% পর্যন্ত ছাড় · সীমিত সময়', 'অফার দেখুন', ['#111827', '#f26b1d'], 'earbuds', $slug('HeadPhones')],
            [BannerPosition::Slider, 'slide-3', 'ফাস্ট চার্জার ও ক্যাবল', 'মিনিটেই ফুল চার্জ', 'কিনুন', ['#064e3b', '#10b981'], 'charger', $slug('Chargers & Cables')],
            [BannerPosition::Side, 'side-1', 'স্মার্ট ওয়াচ', 'নতুন কালেকশন', null, ['#4c1d95', '#a855f7'], 'watch', $slug('Smart Watch')],
            [BannerPosition::Side, 'side-2', 'পাওয়ার ব্যাংক', 'সারাদিন চার্জ', null, ['#7c2d12', '#f97316'], 'powerbank', $slug('Power Bank')],
            [BannerPosition::Promo, 'promo-1', 'সারা বাংলাদেশে হোম ডেলিভারি', 'ক্যাশ অন ডেলিভারি · bKash · Nagad', null, ['#0f172a', '#334155'], 'truck', null],
            [BannerPosition::Promo, 'promo-2', 'কভার ও গ্লাস প্রোটেক্টর', 'সব মডেলের জন্য · মাত্র ৳১৫০ থেকে', null, ['#9f1239', '#f43f5e'], 'cover', $slug('Cover & Protector')],
        ];

        foreach ($banners as $order => [$position, $file, $title, $sub, $button, $colors, $art, $categorySlug]) {
            $path = "banners/sample/{$file}.svg";
            Storage::disk('public')->put($path, $this->bannerSvg($position, $title, $sub, $button, $colors, $art));

            Banner::query()->updateOrCreate(['image_path' => $path], [
                'position' => $position,
                'title' => $title,
                'link' => $categorySlug ? '/category/'.$categorySlug : null,
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }
    }

    /**
     * A banner picture: gradient, soft circles, big heading, sub line, optional button and a line drawing.
     *
     * @param  array{0: string, 1: string}  $colors
     */
    private function bannerSvg(BannerPosition $position, string $title, string $sub, ?string $button, array $colors, string $art): string
    {
        [$w, $h] = match ($position) {
            BannerPosition::Slider => [1200, 600],
            BannerPosition::Side => [600, 500],
            BannerPosition::Promo => [1600, 400],
        };

        $font = "Hind Siliguri, 'Noto Sans Bengali', 'Nirmala UI', Vrinda, sans-serif";
        $big = (int) round($h * ($position === BannerPosition::Promo ? 0.15 : 0.1));
        $small = (int) round($big * 0.45);
        $x = (int) round($w * 0.07);
        $titleY = $position === BannerPosition::Side ? (int) round($h * 0.2) : (int) round($h * 0.42);
        $subY = $titleY + (int) round($big * 0.95);
        $artSize = (int) round(min($w, $h) * ($position === BannerPosition::Side ? 0.5 : 0.6));
        $artX = $position === BannerPosition::Side ? (int) round(($w - $artSize) / 2) : (int) round($w - $artSize - $w * 0.08);
        $artY = $position === BannerPosition::Side ? (int) round($h * 0.36) : (int) round(($h - $artSize) / 2);
        $scale = round($artSize / 64, 3);

        $art = [
            'phone' => '<rect x="19" y="6" width="26" height="52" rx="5"/><path d="M28 12h8M30 51h4"/>',
            'earbuds' => '<circle cx="20" cy="24" r="9"/><path d="M24 31l3 21"/><circle cx="44" cy="24" r="9"/><path d="M40 31l-3 21"/>',
            'charger' => '<rect x="16" y="22" width="32" height="30" rx="6"/><path d="M26 22V10M38 22V10M32 30l-5 9h10l-5 9"/>',
            'watch' => '<rect x="17" y="17" width="30" height="30" rx="8"/><path d="M24 17l2-11h12l2 11M24 47l2 11h12l2-11M32 26v7l5 3"/>',
            'powerbank' => '<rect x="16" y="6" width="32" height="52" rx="7"/><path d="M33 18l-6 12h10l-6 12"/><path d="M28 52h8"/>',
            'truck' => '<path d="M4 18h34v26H4zM38 26h12l10 10v8H38"/><circle cx="16" cy="48" r="5"/><circle cx="48" cy="48" r="5"/>',
            'cover' => '<rect x="18" y="5" width="28" height="54" rx="7"/><rect x="23" y="10" width="10" height="12" rx="3"/><circle cx="28" cy="16" r="2"/>',
        ][$art];

        $buttonSvg = '';

        if ($button) {
            $bw = (int) round($small * 0.62 * mb_strlen($button) + $small * 2.4);
            $bh = (int) round($small * 2.1);
            $by = $subY + (int) round($small * 1.6);
            $buttonSvg = '<rect x="'.$x.'" y="'.$by.'" width="'.$bw.'" height="'.$bh.'" rx="'.(int) ($bh / 2).'" fill="'.self::ORANGE.'"/>'
                .'<text x="'.($x + (int) ($bw / 2)).'" y="'.($by + (int) ($bh * 0.66)).'" text-anchor="middle" font-size="'.$small.'" font-weight="700" fill="#fff">'.e($button).' →</text>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$w.' '.$h.'" width="'.$w.'" height="'.$h.'" font-family="'.e($font).'">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$colors[0].'"/><stop offset="1" stop-color="'.$colors[1].'"/></linearGradient></defs>'
            .'<rect width="'.$w.'" height="'.$h.'" fill="url(#g)"/>'
            .'<circle cx="'.(int) ($w * 0.85).'" cy="'.(int) ($h * 0.1).'" r="'.(int) ($h * 0.55).'" fill="#fff" fill-opacity=".07"/>'
            .'<circle cx="'.(int) ($w * 0.6).'" cy="'.(int) ($h * 1.05).'" r="'.(int) ($h * 0.45).'" fill="#fff" fill-opacity=".06"/>'
            .'<g transform="translate('.$artX.' '.$artY.') scale('.$scale.')" fill="#ffffff" fill-opacity=".12" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'.$art.'</g>'
            .'<text x="'.$x.'" y="'.$titleY.'" font-size="'.$big.'" font-weight="700" fill="#fff">'.e($title).'</text>'
            .'<text x="'.$x.'" y="'.$subY.'" font-size="'.$small.'" fill="#fff" fill-opacity=".9">'.e($sub).'</text>'
            .$buttonSvg
            .'</svg>';
    }

    /**
     * Home sections in eerna order, plus product rows for two categories.
     */
    private function sections(): void
    {
        $order = [
            HomeSectionType::FeaturedCategories,
            HomeSectionType::PromoBanners,
            HomeSectionType::FeaturedProducts,
            HomeSectionType::NewArrivals,
        ];

        foreach ($order as $i => $type) {
            HomeSection::query()->updateOrCreate(['type' => $type, 'category_id' => null], [
                'sort_order' => $i * 10,
                'is_active' => true,
                'item_limit' => $type === HomeSectionType::FeaturedCategories ? 16 : ($type === HomeSectionType::PromoBanners ? 2 : 10),
            ]);
        }

        foreach (['HeadPhones', 'Chargers & Cables'] as $i => $name) {
            $category = Category::query()->where('name', $name)->whereNull('parent_id')->first();

            if ($category) {
                HomeSection::query()->firstOrCreate(
                    ['type' => HomeSectionType::CategoryProducts, 'category_id' => $category->id],
                    ['sort_order' => 25 + $i, 'is_active' => true, 'item_limit' => 10],
                );
            }
        }
    }
}
