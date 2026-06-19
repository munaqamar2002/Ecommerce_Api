<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legals', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);
            $table->text('image')->nullable();

            // حقول التتبع (Tracking Columns)
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps(); // سيقوم بإنشاء created_at و updated_at
        });


        Schema::create('legal_translations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable()->index();
            $table->foreignId('legal_id')->constrained('legals')->onDelete('cascade');
            $table->string('locale', 10)->index();

            $table->longText('content')->nullable();
            $table->text('short_content')->nullable();

            // حقول الـ SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();

            // حقول التتبع
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // إضافة فهارس البحث الكامل (Fulltext Indexes) كما في الـ SQL
            $table->fullText('content', 'ft_legal_content');
            $table->fullText('short_content', 'ft_legal_short_content');
            $table->fullText('meta_title', 'ft_legal_meta_title');
            $table->fullText('meta_description', 'ft_legal_meta_desc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_translations');
        Schema::dropIfExists('legals');
    }
};
