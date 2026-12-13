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
        if (Schema::hasTable('product_specification_translations')) {
            if (! Schema::hasForeignKey('product_specification_translations', ['product_specification_id'])) {
                Schema::table('product_specification_translations', function (Blueprint $table) {
                    $table->foreign(['product_specification_id'], 'spec_translation_spec_fk')
                        ->references(['id'])
                        ->on('product_specifications')
                        ->cascadeOnDelete();
                });
            }

            if (! Schema::hasIndex('product_specification_translations', ['product_specification_id', 'locale'], 'unique')) {
                Schema::table('product_specification_translations', function (Blueprint $table) {
                    $table->unique(['product_specification_id', 'locale'], 'spec_translation_locale_uq');
                });
            }

            return;
        }

        Schema::create('product_specification_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_specification_id')
                ->constrained('product_specifications', 'id', 'spec_translation_spec_fk')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('label');
            $table->text('value');
            $table->timestamps();

            $table->unique(['product_specification_id', 'locale'], 'spec_translation_locale_uq');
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
