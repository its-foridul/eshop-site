<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * "Recently viewed" row at the bottom of the home page (only shows when the visitor has looked at products).
     */
    public function up(): void
    {
        DB::table('home_sections')->insert([
            'type' => 'recently_viewed', 'item_limit' => 10, 'sort_order' => 95, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('home_sections')->where('type', 'recently_viewed')->delete();
    }
};
