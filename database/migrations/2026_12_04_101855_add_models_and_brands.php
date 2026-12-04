<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - products.extra_models: phone models typed on the website, added to the shop's "fits models".
     * - brands: logo and switches for each brand name used by products (brand row on the home page).
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('extra_models', 500)->nullable()->after('compatible_models');
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('logo_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('show_on_home')->default(true);
            $table->timestamps();
        });

        DB::table('home_sections')->insert([
            'type' => 'brands', 'item_limit' => 12, 'sort_order' => 90, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('home_sections')->where('type', 'brands')->delete();
        Schema::dropIfExists('brands');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('extra_models');
        });
    }
};
