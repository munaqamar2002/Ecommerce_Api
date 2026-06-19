<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sliders', function (Blueprint $table) {
            $table->id();

            // الصورة الأساسية (جعلناها nullable تحسباً لاستخدام فيديو بدلاً منها)
            $table->string('media_type')->default('image'); // 'image', 'video', 'youtube'
            $table->text('media')->nullable(); // سيحمل مسار الملف المرفوع أو رابط اليوتيوب المباشر

            // حالة السلايدر
            $table->boolean('is_active')->default(true);
            $table->string('type')->index(); // popup, header, footer...

            // 🌟 الربط الديناميكي (Polymorphic) 🌟
            // هذه الدالة السحرية ستقوم بإنشاء حقلين: resource_type و resource_id وتقوم بعمل Index لهما
            $table->nullableMorphs('resource');

            // 🎨 خصائص التصميم (الأعمدة المباشرة بدلاً من metadata) 🎨
            $table->string('background_color')->nullable();
            $table->string('text_color')->nullable(); // لون النص

            $table->string('content_position')->default('center'); // left, center, right

            // التوقيت والترتيب
            $table->dateTime('from_time')->nullable();
            $table->dateTime('to_time')->nullable();
            $table->integer('sort_number')->default(0);

            // التتبع
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('sliders_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slider_id')->constrained('sliders')->onDelete('cascade');
            $table->string('locale', 50)->index();

            // المحتوى النصي
            $table->string('title');
            $table->string('sub_title')->nullable();
            $table->string('button_text')->nullable();
            $table->text('content')->nullable();
            $table->string('url')->nullable();

            // التتبع
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['slider_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sliders_translations');
        Schema::dropIfExists('sliders');
    }
};
