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
        // جدول العلامات التجارية الأساسي
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->text('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_number')->default(0); // حقل الترتيب الجديد
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
        });

        // جدول الترجمات لدعم تعدد اللغات
        Schema::create('brand_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('name');
            $table->text('description')->nullable();
            
            $table->unique(['brand_id', 'locale'], 'brand_trans_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brand_translations');
        Schema::dropIfExists('brands');
    }
};