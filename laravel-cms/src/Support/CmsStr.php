<?php

namespace HMsoft\Cms\Support;

use Illuminate\Support\Str;

class CmsStr
{
    public function slug(string $title, string $separator = '-', string $lang = 'en'): string
    {
        return Str::slug($title, $separator, $lang);
    }

    public function uuid(): string
    {
        return Str::uuid()->toString();
    }

    public function stripTags(?string $html): string
    {
        return strip_tags(str_replace('&nbsp;', ' ', $html ?? ''));
    }

    public function formatDescription($description, int $maxLength = 100): string
    {
        $plainText = strip_tags($description);
        if (mb_strlen($plainText) > $maxLength) {
            return mb_substr($plainText, 0, $maxLength) . '...';
        }
        return $plainText;
    }

    public function youtubeId(string $url): ?string
    {
        $pattern = '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:watch|embed|live|v|shorts)/|(?:watch\?.*v=)|(?:embed|live|v|shorts)/)|youtu\.be/)([^"&?/ ]{11})%i';
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public function objectToBase64($object): string
    {
        return base64_encode(json_encode($object));
    }

    public function base64ToObject(string $base64)
    {
        return json_decode(base64_decode($base64));
    }
}