<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        /*
         * Products picked from the shop software. Price and stock come from the shop;
         * name, text, photos and online price can be set just for the website.
         */
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_product_id')->unique();
            $table->string('slug')->unique();
            $table->string('sku', 50)->nullable();
            $table->string('shop_name');
            $table->string('name')->nullable();
            $table->string('name_bn')->nullable();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('category_name')->nullable();
            $table->string('category_name_bn')->nullable();
            $table->string('brand')->nullable();
            $table->string('compatible_models')->nullable();
            $table->unsignedInteger('warranty_days')->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('shop_price', 12, 2)->default(0);
            $table->decimal('online_price', 12, 2)->nullable();
            $table->decimal('compare_price', 12, 2)->nullable();
            $table->decimal('stock', 14, 3)->default(0);
            $table->string('shop_image_url')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('in_shop')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 30)->nullable()->unique();
            $table->string('status', 20)->index();
            $table->string('customer_name');
            $table->string('phone', 20)->index();
            $table->string('address')->nullable();
            $table->string('delivery_method', 20);
            $table->string('delivery_area', 20)->nullable();
            $table->string('payment_method', 20);
            $table->string('transaction_ref', 60)->nullable();
            $table->string('payer_number', 20)->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('shop_invoice_no', 30)->nullable();
            $table->timestamp('shop_synced_at')->nullable();
            $table->text('shop_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('shop_product_id');
            $table->string('name');
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('settings');
    }
};
