<?php

namespace App\Http\Requests\Order;

use HMsoft\Cms\Http\Requests\MyRequest;
use App\Enums\OrderStatusEnum;
use Illuminate\Validation\Rule;

class ChangeOrderStatusRequest extends MyRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatusEnum::class)],
            'reason' =>['required_if:status,rejected', 'nullable', 'string', 'max:255'],
        ];
    }
}

