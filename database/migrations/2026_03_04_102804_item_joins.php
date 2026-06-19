<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_joins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_item_id')
                ->comment('المنتج الأب (الحزمة/المجموعة)')
                ->constrained('items')
                ->onDelete('cascade');

            $table->foreignId('child_item_id')
                ->comment('المنتج الابن (المكون)')
                ->constrained('items')
                ->onDelete('cascade');

            $table->integer('quantity')->default(1);

            // منع تكرار نفس المنتج داخل نفس الحزمة
            $table->unique(['parent_item_id', 'child_item_id'], 'parent_child_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_joins');
    }
};
