<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول التصنيفات الأساسي
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->text('parents_id')->nullable();
            $table->text('image')->nullable();
            $table->string('type')->index()->comment('Scope: portfolio, blog, product, etc.');
            $table->unsignedBigInteger('sector_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_number')->default(0); // حقل الترتيب الجديد
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // 2. جدول الترجمات (Category Translations)
        Schema::create('category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
            $table->string('locale', 10);
            $table->string('title')->nullable();

            $table->unique(['category_id', 'locale'], 'cat_trans_cat_id_locale_unique');
        });

        // 3. جدول الربط المتعدد (Polymorphic Categorizables)
        // هذا الجدول يسمح بربط التصنيفات مع أي موديل (Post, Item, etc.)
        Schema::create('categorizables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id'); // معرف الموديل المرتبط (مثلاً id المنتج)
            $table->string('owner_type', 50)->nullable(); // نوع الموديل (مثلاً 'App\Models\Product')
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');

            // إضافة index لسرعة الاستعلامات المتعددة (Polymorphic Index)
            $table->index(['owner_id', 'owner_type']);
        });
    }

    public function down(): void
    {
        // الترتيب هنا عكسي (نحذف الجداول التي تعتمد على مفاتيح خارجية أولاً)
        Schema::dropIfExists('categorizables');
        Schema::dropIfExists('category_translations');
        Schema::dropIfExists('categories');
    }
};
