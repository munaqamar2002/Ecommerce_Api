<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // المفاتيح الأجنبية للـ Promotions
            $table->foreignId('subtotal_promotion_id')->nullable()->constrained('promotion_rules')->nullOnDelete();
            $table->foreignId('shipping_promotion_id')->nullable()->constrained('promotion_rules')->nullOnDelete();

            // حقول إجمالي السعر بعد الخصم
            $table->decimal('sub_total_after_discount', 10, 2)->nullable();
            $table->decimal('delivery_fee_after_discount', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['subtotal_promotion_id']);
            $table->dropForeign(['shipping_promotion_id']);
            $table->dropColumn([
                'subtotal_promotion_id',
                'shipping_promotion_id',
                'sub_total_after_discount',
                'delivery_fee_after_discount'
            ]);
        });
    }
};
