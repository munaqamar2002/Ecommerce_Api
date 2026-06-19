<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // جدول الإضافات الأساسي
        Schema::create('item_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->enum('type', ['select', 'radio', 'checkbox', 'text', 'textarea', 'boolean'])->default('select');
            $table->decimal('price', 10, 2)->default(0.00);
            $table->boolean('is_required')->default(false);
            $table->integer('sort_number')->default(0);
            $table->timestamps();
        });

        // ترجمة الإضافات
        Schema::create('item_addon_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_addon_id')->constrained('item_addons')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('title');
            $table->unique(['item_addon_id', 'locale']);
        });

        // خيارات الإضافات (في حال كان النوع select/radio/checkbox)
        Schema::create('item_addon_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_addon_id')->constrained('item_addons')->onDelete('cascade');
            $table->decimal('price', 10, 2)->default(0.00);
            $table->boolean('is_default')->default(false);
            $table->integer('sort_number')->default(0);
            $table->timestamps();
        });

        // ترجمة خيارات الإضافات
        Schema::create('item_addon_option_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_addon_option_id', 'addon_opt_trans_fk')->constrained('item_addon_options')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('title');
        });
    }

    public function down(): void {
        Schema::dropIfExists('item_addon_option_translations');
        Schema::dropIfExists('item_addon_options');
        Schema::dropIfExists('item_addon_translations');
        Schema::dropIfExists('item_addons');
    }
};