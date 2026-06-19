<?php

namespace HMsoft\Cms\Traits\Auth;

/**
 * هذا التريت يمنح الموديل (User) القدرة على التعامل مع ميزات الـ Auth
 * مع منح المطور تحكماً كاملًا في أسماء الأعمدة في قاعدة بياناته.
 */
trait HasCmsAuthentication
{
    /**
     * تعريف خريطة الأعمدة (Column Mapping).
     * يمكن للمطور إعادة تعريف هذه الدالة في موديل User الخاص به لتغيير المسميات.
     */
    public function getCmsAuthColumns(): array
    {
        return [
            'two_fa_enabled'    => 'two_fa_enabled',
            'two_fa_type'       => 'two_fa_type',
            'two_fa_secret'     => 'two_fa_secret',
            'two_fa_email_code' => 'two_fa_email_code',
            'two_fa_expires_at' => 'two_fa_email_expires_at', // العمود المطلوب للتحويل الزمني
        ];
    }

    /**
     * جلب اسم العمود الحقيقي بناءً على المفتاح المطلوب من الخريطة.
     */
    public function getCmsAuthColumn(string $key): string
    {
        $map = $this->getCmsAuthColumns();
        return $map[$key] ?? $key;
    }

    /**
     * فحص هل المصادقة الثنائية مفعلة لهذا المستخدم.
     */
    public function isCmsTwoFactorEnabled(): bool
    {
        $column = $this->getCmsAuthColumn('two_fa_enabled');
        return (bool) $this->{$column};
    }

    /**
     * جلب نوع المصادقة الثنائية (email أو totp).
     */
    public function getCmsTwoFactorType(): ?string
    {
        $column = $this->getCmsAuthColumn('two_fa_type');
        return $this->{$column};
    }

    /**
     * تهيئة الـ Casts والـ Hidden تلقائياً عند استخدام التريت.
     * يتم دمج الإعدادات لضمان عدم الكتابة فوق إعدادات المطور الأصلية.
     */
    protected function initializeHasCmsAuthentication()
    {
        $map = $this->getCmsAuthColumns();

        // حماية الأعمدة السرية من الظهور في JSON تلقائياً
        $this->mergeHidden([
            $map['two_fa_secret'],
            $map['two_fa_email_code']
        ]);

        // إضافة التحويلات (Casting) المطلوبة بشكل ديناميكي
        $this->mergeCasts([
            $map['two_fa_enabled']    => 'boolean',
            $map['two_fa_expires_at'] => 'datetime',
        ]);
    }
}