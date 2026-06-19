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
        // 1. جدول العناصر الأساسي (our_values_items)
        Schema::create('our_values', function (Blueprint $table) {
            $table->id();
            $table->text('image')->nullable();
            $table->text('url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('sort_number')->default(1);
            // Tracking Columns
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();
        });

        // 2. Translations table (our_values_items_translations)
        Schema::create('our_values_translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 50)->index();
            $table->foreignId('our_value_id')
                ->constrained('our_values')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->string('title', 255);
            $table->text('slug')->nullable();
            $table->text('sub_title');
            $table->longText('content')->nullable();

            // SEO fields
            $table->text('meta_title')->nullable();
            $table->text('meta_description')->nullable();

            // Tracking columns for translations
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // Add compound index for faster search by language
            $table->index(['locale', 'our_value_id'], 'val_item_locale_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('our_values_translations');
        Schema::dropIfExists('our_values');
    }
};
