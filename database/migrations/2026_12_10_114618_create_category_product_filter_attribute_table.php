<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('category_product_filter_attribute')) {
            if (! Schema::hasForeignKey('category_product_filter_attribute', ['category_id'])) {
                Schema::table('category_product_filter_attribute', function (Blueprint $table) {
                    $table->foreign(['category_id'], 'cpfa_category_fk')
                        ->references(['id'])
                        ->on('categories')
                        ->cascadeOnDelete();
                });
            }

            if (! Schema::hasForeignKey('category_product_filter_attribute', ['product_filter_attribute_id'])) {
                Schema::table('category_product_filter_attribute', function (Blueprint $table) {
                    $table->foreign(['product_filter_attribute_id'], 'cpfa_attribute_fk')
                        ->references(['id'])
                        ->on('product_filter_attributes')
                        ->cascadeOnDelete();
                });
            }

            if (! Schema::hasIndex('category_product_filter_attribute', ['category_id', 'product_filter_attribute_id'], 'primary')) {
                Schema::table('category_product_filter_attribute', function (Blueprint $table) {
                    $table->primary(['category_id', 'product_filter_attribute_id']);
                });
            }

            if (! Schema::hasIndex('category_product_filter_attribute', ['product_filter_attribute_id', 'category_id'])) {
                Schema::table('category_product_filter_attribute', function (Blueprint $table) {
                    $table->index(['product_filter_attribute_id', 'category_id'], 'cpfa_attribute_category_idx');
                });
            }

            return;
        }

        Schema::create('category_product_filter_attribute', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('product_filter_attribute_id')
                ->constrained('product_filter_attributes', 'id', 'cpfa_attribute_fk')
                ->cascadeOnDelete();

            $table->primary(['category_id', 'product_filter_attribute_id']);
            $table->index(['product_filter_attribute_id', 'category_id'], 'cpfa_attribute_category_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_product_filter_attribute');
    }
};
