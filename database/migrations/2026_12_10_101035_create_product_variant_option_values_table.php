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
        if (Schema::hasTable('product_variant_option_values')) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                if (! Schema::hasForeignKey('product_variant_option_values', ['product_variant_id'])) {
                    Schema::table('product_variant_option_values', function (Blueprint $table) {
                        $table->foreign(['product_variant_id'], 'pv_variant_fk')
                            ->references(['id'])
                            ->on('product_variants')
                            ->cascadeOnDelete();
                    });
                }

                if (! Schema::hasForeignKey('product_variant_option_values', ['product_option_id'])) {
                    Schema::table('product_variant_option_values', function (Blueprint $table) {
                        $table->foreign(['product_option_id'], 'pv_option_fk')
                            ->references(['id'])
                            ->on('product_options')
                            ->cascadeOnDelete();
                    });
                }

                if (! Schema::hasForeignKey('product_variant_option_values', ['product_option_value_id', 'product_option_id'])) {
                    Schema::table('product_variant_option_values', function (Blueprint $table) {
                        $table->foreign(['product_option_value_id', 'product_option_id'], 'pvov_option_value_fk')
                            ->references(['id', 'product_option_id'])
                            ->on('product_option_values')
                            ->cascadeOnDelete();
                    });
                }
            }

            return;
        }

        Schema::create('product_variant_option_values', function (Blueprint $table) {
            $table->foreignId('product_variant_id')
                ->constrained('product_variants', 'id', 'pv_variant_fk')
                ->cascadeOnDelete();
            $table->foreignId('product_option_id')
                ->constrained('product_options', 'id', 'pv_option_fk')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('product_option_value_id');

            $table->foreign(['product_option_value_id', 'product_option_id'], 'pvov_option_value_fk')
                ->name('pvov_option_value_fk')
                ->references(['id', 'product_option_id'])
                ->on('product_option_values')
                ->cascadeOnDelete();
            $table->primary(['product_variant_id', 'product_option_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variant_option_values');
    }
};
