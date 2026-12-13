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
        if (Schema::hasTable('product_filter_value_translations')) {
            if (! Schema::hasForeignKey('product_filter_value_translations', ['product_filter_value_id'])) {
                Schema::table('product_filter_value_translations', function (Blueprint $table) {
                    $table->foreign(['product_filter_value_id'], 'pf_value_translation_fk')
                        ->references(['id'])
                        ->on('product_filter_values')
                        ->cascadeOnDelete();
                });
            }

            if (! Schema::hasIndex('product_filter_value_translations', ['product_filter_value_id', 'locale'], 'unique')) {
                Schema::table('product_filter_value_translations', function (Blueprint $table) {
                    $table->unique(['product_filter_value_id', 'locale'], 'pf_value_locale_uq');
                });
            }

            return;
        }

        Schema::create('product_filter_value_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_filter_value_id')
                ->constrained('product_filter_values', 'id', 'pf_value_translation_fk')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('label');
            $table->timestamps();

            $table->unique(['product_filter_value_id', 'locale'], 'pf_value_locale_uq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_filter_value_translations');
    }
};
