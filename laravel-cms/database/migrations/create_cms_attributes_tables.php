<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. جدول السمات الأساسي (Attributes)
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('scope')->index(); // للفصل بين المنتجات، المشاريع، إلخ
            $table->text('image')->nullable();
            $table->string('type', 50); // نوع الحقل (text, select, checkbox)
            $table->integer('sort_number')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_filterable')->default(true);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_sortable')->default(true);
            $table->boolean('is_fast_search')->default(false);
            $table->boolean('is_in_card')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });

        // 2. جدول ترجمة السمات (Attribute Translations)
        Schema::create('attribute_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('title');
            $table->unique(['attribute_id', 'locale']);
        });

        // 3. جدول خيارات السمات (Attribute Options) - للقوائم المنسدلة
        Schema::create('attribute_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes')->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_number')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });

        // 4. جدول ترجمة خيارات السمات (Attribute Option Translations)
        Schema::create('attribute_option_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_option_id', 'attr_opt_trans_id_foreign')
                ->constrained('attribute_options')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('title');
            $table->unique(['attribute_option_id', 'locale'], 'attr_opt_locale_unique');
        });

        // 5. جدول قيم السمات (Attribute Values) - الربط مع المنتجات أو أي موديول آخر
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->string('attribute_type', 50)->nullable(); // يتم تعبئته عبر التطبيق أو Trigger
            $table->unsignedBigInteger('owner_id'); // ID المنتج أو المشروع
            $table->string('owner_type'); // Class الموديول
            $table->foreignId('attribute_id')->constrained('attributes')->onDelete('cascade');
            $table->text('value')->nullable(); // للقيمة النصية المباشرة
            $table->string('locale', 10)->nullable();

            $table->index(['owner_id', 'owner_type'], 'attr_values_owner_idx');
        });

        // 6. جدول الخيارات المختارة (Attribute Selected Options) - للقيم التي تعتمد على خيارات
        Schema::create('attribute_selected_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_value_id')->constrained('attribute_values')->onDelete('cascade');
            $table->foreignId('attribute_option_id')->constrained('attribute_options')->onDelete('cascade');
            $table->string('locale', 10)->nullable();

            $table->unique(['attribute_value_id', 'attribute_option_id'], 'attr_val_opt_unique');
        });

        // 7. جدول الربط بين السمات والأصناف (Attribute Category Pivot)
        Schema::create('attribute_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // الترتيب العكسي عند الحذف لتجنب أخطاء Foreign Key
        Schema::dropIfExists('attribute_category');
        Schema::dropIfExists('attribute_selected_options');
        Schema::dropIfExists('attribute_values');
        Schema::dropIfExists('attribute_option_translations');
        Schema::dropIfExists('attribute_options');
        Schema::dropIfExists('attribute_translations');
        Schema::dropIfExists('attributes');
    }
};
