<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Details of a product used by the shop filters, e.g. "RAM: 8GB" or "Display: AMOLED".
     * Rows with source "spec" are typed by the admin; rows with source "variant" are copied
     * from the product's choices (colour, storage, …) so those can be filtered too.
     */
    public function up(): void
    {
        Schema::create('product_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('value', 120);
            $table->string('source', 10)->default('spec');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['name', 'value', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_specs');
    }
};
