<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_tiered_prices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');

            $table->foreignId('user_category_id')->constrained('categories')->onDelete('cascade');

            $table->foreignId('price_category_id')->constrained('categories')->onDelete('cascade');

            $table->decimal('price', 10, 2);

            $table->timestamps();

            $table->unique(
                ['item_id', 'user_category_id', 'price_category_id'],
                'item_tier_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_tiered_prices');
    }
};
