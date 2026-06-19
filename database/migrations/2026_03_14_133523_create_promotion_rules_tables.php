<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. الجدول الرئيسي للقواعد الترويجية
        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();

            // الشروط (Conditions)
            $table->decimal('min_spend', 12, 2)->default(0)->comment('الحد الأدنى لمبلغ السلة لتفعيل العرض');
            $table->integer('min_item_count')->default(0)->comment('الحد الأدنى لعدد المنتجات في السلة لتفعيل العرض');

            // المزايا (Benefits)
            $table->enum('benefit_target', ['subtotal', 'shipping'])->default('subtotal')->comment('الهدف من الخصم: المجموع الفرعي للمنتجات أو كلفة الشحن');
            $table->enum('benefit_type', ['fixed', 'percentage'])->comment('نوع الخصم: مبلغ ثابت أو نسبة مئوية');
            $table->decimal('benefit_value', 12, 2)->default(0)->comment('قيمة الخصم (مبلغ أو نسبة)');

            // حدود التحكم والحماية
            $table->decimal('max_discount_amount', 12, 2)->nullable()->comment('الحد الأقصى لمبلغ الخصم (سقف الخصم)');
            $table->integer('priority')->default(0)->comment('أولوية العرض عند وجود عروض متعددة صالحة');
            $table->boolean('is_active')->default(true)->comment('حالة تفعيل أو تعطيل العرض يدوياً');
            $table->dateTime('start_date')->nullable()->comment('تاريخ ووقت بداية صلاحية العرض');
            $table->dateTime('end_date')->nullable()->comment('تاريخ ووقت نهاية صلاحية العرض');

            // منطق التطبيق والاستخدام
            $table->enum('apply_to', ['entire_order', 'specific_items'])->default('entire_order')->comment('نطاق التطبيق: الطلب بالكامل أو منتجات مختارة فقط');
            $table->integer('usage_limit_total')->nullable()->comment('إجمالي عدد مرات الاستخدام المسموحة للمتجر ككل');
            $table->integer('usage_limit_per_user')->default(1)->comment('عدد مرات الاستخدام المسموحة لكل مستخدم على حدة');
            $table->boolean('is_stackable')->default(false)->comment('هل يسمح بدمج هذا العرض مع خصومات أخرى في نفس الطلب');

            $table->timestamps();
        });

        // 2. جدول ترجمات القواعد الترويجية
        Schema::create('promotion_rule_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_rule_id')->constrained('promotion_rules')->onDelete('cascade')->comment('المعرف الخاص بالقاعدة الترويجية المرتبطة');
            $table->string('locale', 10)->index()->comment('رمز اللغة (مثلاً ar, en)');
            $table->string('title')->comment('عنوان العرض المترجم');
            $table->text('description')->nullable()->comment('وصف العرض المترجم');

            $table->unique(['promotion_rule_id', 'locale'], 'prom_rule_trans_unique');
        });

        // 3. جدول نطاقات القواعد (تحديد الأقسام/الماركات المستهدفة)
        Schema::create('promotion_rule_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_rule_id')->constrained()->onDelete('cascade')->comment('المعرف الخاص بالقاعدة الترويجية');
            $table->enum('scope_type', ['category', 'brand', 'item', 'user_category'])->comment('نوع الكيان المستهدف (قسم، ماركة، منتج، فئة مستخدم)');
            $table->unsignedBigInteger('scope_id')->comment('المعرف الخاص بالهدف (مثلاً معرف القسم)');
            $table->boolean('is_exclusion')->default(false)->comment('يحدد ما إذا كان النطاق للاستثناء (True) أم للتضمين (False)');
        });

        // 4. جدول تتبع استخدام القواعد الترويجية
        Schema::create('promotion_rule_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_rule_id')->constrained()->onDelete('cascade')->comment('معرف العرض المستخدم');
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('معرف المستخدم الذي استفاد من العرض');
            $table->foreignId('order_id')->constrained()->onDelete('cascade')->comment('معرف الطلب المرتبط بعملية الخصم');
            $table->decimal('discount_amount', 12, 2)->comment('المبلغ الفعلي الذي تم توفيره في هذا الطلب');
            $table->timestamp('used_at')->useCurrent()->comment('تاريخ ووقت عملية الاستخدام');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_rule_usages');
        Schema::dropIfExists('promotion_rule_scopes');
        Schema::dropIfExists('promotion_rule_translations');
        Schema::dropIfExists('promotion_rules');
    }
};
