<!DOCTYPE html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="UTF-8">
    <title>{{ __('cms::auth.password_reset_code_subject') }}</title>
</head>

<body style="font-family: sans-serif; text-align: center; padding: 20px;">
    <h1>{{ __('cms::auth.password_reset_title') ?? 'إعادة تعيين كلمة المرور' }}</h1>
    <p>{{ __('cms::auth.reset_code_message') ?? 'كود التحقق الخاص بك هو:' }}</p>
    <div style="font-size: 24px; font-weight: bold; color: #4A90E2; padding: 10px; border: 1px solid #ddd; display: inline-block;">
        {{ $code }}
    </div>
    <p>{{ __('cms::auth.otp_expiry_notice') ?? 'هذا الكود صالح لمدة 15 دقيقة.' }}</p>
</body>

</html>