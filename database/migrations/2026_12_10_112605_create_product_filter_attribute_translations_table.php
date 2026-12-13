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
        Schema::create('product_filter_attribute_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_filter_attribute_id')
                ->constrained('product_filter_attributes', 'id', 'pf_attr_translation_fk')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('label');
            $table->timestamps();

            $table->unique(['product_filter_attribute_id', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_filter_attribute_translations');
    }
};
