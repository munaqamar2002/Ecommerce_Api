<?php

namespace App\Data;


class NotificationData
{
    public function __construct(
        public string $targetType, // 'token', 'topic', or 'condition'
        public string|array $targetValue,
        public array $data = [], // title, body, and extra data
    ) {}
}
