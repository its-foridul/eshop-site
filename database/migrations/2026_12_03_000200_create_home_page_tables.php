<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Home page set up from the admin panel: banners (slider, side, promo),
     * the order of home page sections, and category menu/home switches.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('position', 20)->index();
            $table->string('image_path');
            $table->string('title')->nullable();
            $table->string('link')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('category_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('title_bn')->nullable();
            $table->unsignedSmallInteger('item_limit')->default(10);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('show_in_menu')->default(true)->after('is_visible');
            $table->boolean('show_on_home')->default(true)->after('show_in_menu');
        });

        $now = now();
        DB::table('home_sections')->insert([
            ['type' => 'promo_banners', 'item_limit' => 4, 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['type' => 'featured_categories', 'item_limit' => 16, 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['type' => 'featured_products', 'item_limit' => 10, 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['type' => 'new_arrivals', 'item_limit' => 10, 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['show_in_menu', 'show_on_home']);
        });

        Schema::dropIfExists('home_sections');
        Schema::dropIfExists('banners');
    }
};
