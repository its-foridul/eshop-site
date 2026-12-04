<?php

namespace App\Enums;

/**
 * Owner (everything) or staff (only the areas the owner ticks for them).
 */
enum StaffRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';

    /**
     * Areas of the admin panel that can be given to a staff member.
     * "staff" (managing logins) is never given: only the owner has it.
     */
    public const AREAS = ['orders', 'products', 'categories', 'design', 'marketing', 'settings', 'sales'];

    /**
     * Ready-made sets of ticks.
     *
     * @var array<string, list<string>>
     */
    public const PRESETS = [
        'order_staff' => ['orders'],
        'product_staff' => ['products', 'categories', 'design', 'marketing', 'orders'],
    ];

    public function label(): string
    {
        return __('enums.role.'.$this->value);
    }

    public static function areaLabel(string $area): string
    {
        return __('enums.area.'.$area);
    }

    public static function areaHint(string $area): string
    {
        return __('enums.area_hint.'.$area);
    }

    /**
     * Admin page to open after login, for someone with these areas.
     *
     * @param  list<string>  $areas
     */
    public static function homeRouteFor(bool $isOwner, array $areas): string
    {
        if ($isOwner || in_array('sales', $areas, true)) {
            return 'admin.dashboard';
        }

        foreach (['orders' => 'admin.orders', 'products' => 'admin.products', 'marketing' => 'admin.offers', 'categories' => 'admin.categories', 'design' => 'admin.design', 'settings' => 'admin.settings'] as $area => $route) {
            if (in_array($area, $areas, true)) {
                return $route;
            }
        }

        return 'admin.dashboard';
    }
}
