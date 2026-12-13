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
        Schema::create('product_specification_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_specification_id')
                ->constrained('product_specifications', 'id', 'spec_translation_spec_fk')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('label');
            $table->text('value');
            $table->timestamps();

            $table->unique(['product_specification_id', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_specification_translations');
    }
};
