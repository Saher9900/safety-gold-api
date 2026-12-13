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
        if (Schema::hasTable('product_filter_value_product')) {
            if (! Schema::hasForeignKey('product_filter_value_product', ['product_id'])) {
                Schema::table('product_filter_value_product', function (Blueprint $table) {
                    $table->foreign(['product_id'], 'pfvp_product_fk')
                        ->references(['id'])
                        ->on('products')
                        ->cascadeOnDelete();
                });
            }

            if (! Schema::hasForeignKey('product_filter_value_product', ['product_filter_value_id'])) {
                Schema::table('product_filter_value_product', function (Blueprint $table) {
                    $table->foreign(['product_filter_value_id'], 'pfvp_filter_value_fk')
                        ->references(['id'])
                        ->on('product_filter_values')
                        ->cascadeOnDelete();
                });
            }

            if (! Schema::hasIndex('product_filter_value_product', ['product_id', 'product_filter_value_id'], 'primary')) {
                Schema::table('product_filter_value_product', function (Blueprint $table) {
                    $table->primary(['product_id', 'product_filter_value_id']);
                });
            }

            if (! Schema::hasIndex('product_filter_value_product', ['product_filter_value_id', 'product_id'])) {
                Schema::table('product_filter_value_product', function (Blueprint $table) {
                    $table->index(['product_filter_value_id', 'product_id'], 'pfvp_value_product_idx');
                });
            }

            return;
        }

        Schema::create('product_filter_value_product', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('product_filter_value_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->primary(['product_id', 'product_filter_value_id']);
            $table->index(['product_filter_value_id', 'product_id'], 'pfvp_value_product_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_filter_value_product');
    }
};
