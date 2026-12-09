<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('sku', 32)->unique();
            $table->string('name', 160);
            $table->string('category', 80);
            $table->string('unit', 16);
            $table->decimal('stock_qty', 12, 2)->default(0);
            $table->decimal('minimum_stock', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'name'], 'ix_materials_active_name');
            $table->index(['category', 'name'], 'ix_materials_category_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
