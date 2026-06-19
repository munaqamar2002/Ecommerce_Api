<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('item_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->foreignId('related_item_id')->constrained('items')->onDelete('cascade');
            $table->enum('type', ['related', 'upsell', 'cross_sell'])->default('related');
            $table->integer('sort_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('item_relationships');
    }
};