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
        Schema::create('shipping_companies', function (Blueprint $table) {
            $table->id();
            $table->text('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_number')->default(0); // حقل الترتيب الجديد
            // chekc  f items  table exists and no brand_id field
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
        });

        // جدول الترجمات لدعم تعدد اللغات
        Schema::create('shipping_company_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_company_id')->constrained('shipping_companies')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('name');
            $table->text('description')->nullable();

            $table->unique(['shipping_company_id', 'locale'], 'shipping_company_trans_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_company_translations');
        Schema::dropIfExists('shipping_companies');
    }
};
