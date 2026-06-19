<?php

namespace HMsoft\Cms\Services\Auth;

use Exception;

/**
 * محرك TOTP (Time-based One-time Password).
 * مسؤول عن توليد المفاتيح السرية، روابط QR، والتحقق من الأكواد الزمنية.
 */
class CmsTotpService
{
    protected const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * توليد مفتاح سري عشوائي متوافق مع Base32.
     */
    public function generateSecret(int $length = 16): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_CHARS[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * توليد الرابط القياسي (otpauth) لإعداد تطبيقات المصادقة.
     */
    public function getQrUrl(string $companyName, string $holderEmail, string $secret): string
    {
        $company = urlencode($companyName);
        $email = urlencode($holderEmail);

        return "otpauth://totp/{$company}:{$email}?secret={$secret}&issuer={$company}&digits=6&period=30";
    }

    /**
     * التحقق من الكود المدخل مع مراعاة الانحراف الزمني (±30 ثانية).
     */
    public function verify(string $secret, string $code): bool
    {
        if (strlen($code) !== 6) return false;

        $timestamp = time();

        // فحص الكود الحالي، والكود السابق، والكود القادم لتجنب مشاكل عدم مزامنة الوقت
        for ($i = -1; $i <= 1; $i++) {
            $calculated = $this->getCode($secret, $timestamp + ($i * 30));
            if (hash_equals($calculated, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * حساب الكود البرمجي لطابع زمني محدد.
     */
    private function getCode(string $secret, int $timestamp): string
    {
        $binarySecret = $this->base32Decode($secret);
        $timeSlice = floor($timestamp / 30);

        // تحويل الوقت إلى سلسلة ثنائية 8-byte (Big-endian)
        $timePacked = pack('N*', 0) . pack('N*', $timeSlice);

        // حساب التوقيع الرقمي HMAC-SHA1
        $hash = hash_hmac('sha1', $timePacked, $binarySecret, true);

        // استخراج الجزء الديناميكي (Dynamic Truncation)
        $offset = ord(substr($hash, -1)) & 0x0F;
        $hashPart = substr($hash, $offset, 4);

        $value = unpack('N', $hashPart)[1] & 0x7FFFFFFF;
        $modulo = $value % 1000000;

        return str_pad((string)$modulo, 6, '0', STR_PAD_LEFT);
    }

    /**
     * تحويل سلسلة Base32 إلى بيانات ثنائية الخام.
     */
    private function base32Decode(string $base32): string
    {
        $base32charsFlipped = array_flip(str_split(self::BASE32_CHARS));
        $base32 = str_replace('=', '', strtoupper($base32));
        $binaryString = '';

        foreach (str_split($base32) as $char) {
            if (!isset($base32charsFlipped[$char])) continue;
            $binaryString .= str_pad(base_convert($base32charsFlipped[$char], 10, 2), 5, '0', STR_PAD_LEFT);
        }

        $finalBinaryString = '';
        foreach (str_split($binaryString, 8) as $bin) {
            if (strlen($bin) < 8) break;
            $finalBinaryString .= chr(bindec($bin));
        }

        return $finalBinaryString;
    }
}
