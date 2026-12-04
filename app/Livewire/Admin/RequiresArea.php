<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Gate;

/**
 * Admin pages: the logged-in user needs this page's area ticked (the owner has all).
 * Livewire runs boot hooks on every request, so every button press is checked too,
 * not only opening the page.
 */
trait RequiresArea
{
    /**
     * The area this page belongs to: orders, products, categories, design, settings or staff.
     */
    abstract protected function area(): string;

    public function bootRequiresArea(): void
    {
        Gate::authorize($this->area());
    }
}
