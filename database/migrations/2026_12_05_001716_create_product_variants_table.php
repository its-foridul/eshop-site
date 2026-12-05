<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Choices of a product (colour, RAM/storage, …). A choice can be linked to its own
     * product in the shop software (own stock and price) or share the main product's stock.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Names of the choices, e.g. ["Colour", "RAM/Storage"] (up to 3).
            $table->json('option_names')->nullable()->after('extra_models');
            // Stock of the main shop product. "stock" is what the website can sell (all choices together).
            $table->decimal('shop_stock', 12, 3)->default(0)->after('stock');
        });

        DB::table('products')->update(['shop_stock' => DB::raw('stock')]);

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->json('values');
            $table->string('swatch', 7)->nullable();
            $table->foreignId('product_image_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('shop_product_id')->nullable()->index();
            $table->string('shop_name')->nullable();
            $table->decimal('shop_price', 12, 2)->nullable();
            $table->decimal('stock', 12, 3)->default(0);
            $table->decimal('online_price', 12, 2)->nullable();
            $table->decimal('extra_price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $table->string('variant_label')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn('variant_label');
        });

        Schema::dropIfExists('product_variants');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['option_names', 'shop_stock']);
        });
    }
};
