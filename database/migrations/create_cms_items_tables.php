<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->text('icon')->nullable();
            $table->enum('type', ['simple','variable','digital','service','grouped','bundled'])->default('simple');
            $table->string('sku', 100)->nullable()->unique();
            $table->decimal('price', 10, 2)->default(0.00);
            $table->integer('stock_quantity')->nullable();
            $table->boolean('manage_stock')->default(false);
            $table->boolean('is_virtual')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_best_selling')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_number')->default(0);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
        });

        Schema::create('item_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->string('locale', 10)->index();
            $table->string('title');
            $table->text('short_content')->nullable();
            $table->longText('content')->nullable();
            $table->string('slug')->nullable()->index();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();
            $table->unique(['item_id', 'locale']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('item_translations');
        Schema::dropIfExists('items');
    }
};