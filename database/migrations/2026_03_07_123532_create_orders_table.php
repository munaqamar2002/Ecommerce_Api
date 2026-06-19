<?php

use App\Enums\{OrderStatusEnum, PaymentMethodEnum, DeliveryMethodEnum};
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('shipping_company_id')->nullable()->constrained('shipping_companies')->cascadeOnDelete();
            $table->json('address');
            $table->decimal('price', 10, 2);
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->integer('quantity')->default(1);
            $table->string('order_code')->unique();
            $table->boolean('is_accepted')->default(false);
            $table->string('status')->default(OrderStatusEnum::PENDING->value);
            $table->string('payment_method')->default(PaymentMethodEnum::CASH->value);
            $table->string('delivery_method')->default(DeliveryMethodEnum::BY_HAND->value);
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    /*
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
