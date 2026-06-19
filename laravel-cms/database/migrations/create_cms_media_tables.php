<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول الوسائط الأساسي (Media Table)
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            
            // الربط البوليمورفي (Polymorphic) لربط الميديا بأي موديول (Items, Categories, etc.)
            $table->unsignedBigInteger('owner_id')->index();
            $table->string('owner_type')->index();
            
            $table->text('file_path');          // مسار الملف في التخزين
            $table->string('file_name');        // اسم الملف الأصلي
            $table->string('file_type')->nullable(); // نوع الملف (image, video, pdf)
            $table->string('media_type')->default('gallery'); // نوع الاستخدام (gallery, manual, etc.)
            
            $table->integer('sort_number')->default(0);
            $table->boolean('is_default')->default(false);
            
            $table->timestamps();
        });

        // 2. جدول تراجم الوسائط (Media Meta/Translations)
        Schema::create('media_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medium_id')->constrained('media')->onDelete('cascade');
            $table->string('locale')->index(); // اللغة (ar, en)

            // البيانات الوصفية (The Meta Data)
            $table->string('title')->nullable();             // عنوان الصورة
            $table->text('alt')->nullable();               // النص البديل (Alt Text) لـ SEO
            $table->text('short_description')->nullable();  // وصف قصير للوسائط

            $table->unique(['medium_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_translations');
        Schema::dropIfExists('media');
    }
};