<?php

namespace App\Traits\User;

use App\Models\User;
use HMsoft\Cms\Models\Shared\Attribute;
use HMsoft\Cms\Traits\Attributes\ValidatesCustomAttributes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

trait UserValidationRules
{
    use ValidatesCustomAttributes;
    /**
     * Get the base validation rules for a User.
     *
     * @param string $method 'create' or 'update'
     * @return array
     */

    protected $userId = null;
    protected $user = null;

    protected function getUserRules(string $method): array
    {
        // 1. تحديد المعرف والموديل (لجلب الفئة الحالية)
        $userParam = $this->route('user');
        $this->userId = ($userParam instanceof \Illuminate\Database\Eloquent\Model ? $userParam->id : $userParam) ?? Auth::id();

        // جلب بيانات المستخدم من قاعدة البيانات إذا لم تكن موجودة
        $this->user = ($userParam instanceof User) ? $userParam : User::find($this->userId);

        // 2. تحديد الفئة (سواء من الطلب أو من بيانات المستخدم المخزنة)
        $categoryId = $this->determineUserCategory($method);

        // 3. تعيين الخصائص المطلوبة بناءً على الفئة التي حددناها
        $this->requiredAttributes = $this->getRequiredAttributesForCategory($categoryId);


        $baseRules = [
            // == Base User Details ==
            'first_name' => [
                'string',
                'max:255',
            ],
            'last_name' => [
                'nullable',
                'string',
                'max:255'
            ],
            'mobile' => [
                'nullable',
                'string',
            ],
            'type' => [
                'sometimes',
                'string',
                Rule::in(['client', 'admin', 'agent'])
            ],
            'status' => [
                'sometimes',
                'string',
                Rule::in(['enabled', 'disabled', 'pending'])
            ],
            'user_category_id'  => [
                'nullable',
                'integer',
                'exists:categories,id'
            ],
            'price_category_id' => [
                'nullable',
                'integer',
                'exists:categories,id'
            ],
            'work' => [
                'nullable',
                'sometimes',
                'string',
                'max:255'
            ],
            'password' => [
                'sometimes',
                'string',
            ],
            'password_confirmation' => [
                'sometimes',
                'string',
            ],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
            ],
            'delete_image' => [
                'sometimes',
            ],
        ];

        $methodRules = [];

        switch ($method) {
            case 'create':
                $methodRules = [
                    'first_name' => array_merge(['required'], $baseRules['first_name']),
                    'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                    'password'   => array_merge(['required'], $baseRules['password']),
                    'password_confirmation' => array_merge(['required'], $baseRules['password_confirmation']),
                ];
                break;

            case 'update':

                $methodRules = [
                    'first_name' => array_merge(['sometimes'], $baseRules['first_name']),
                    'email'      => [
                        'sometimes',
                        'email',
                        'max:255',
                        Rule::unique('users', 'email')->ignore($this->userId)
                    ],
                    'mobile'     => [
                        'nullable',
                        'sometimes',
                        'string',
                        'max:20',
                        Rule::unique('users', 'mobile')->ignore($this->userId)
                    ],
                    'is_blacklist'     => [
                        'sometimes',
                    ],
                    'password'   => array_merge(['nullable', 'sometimes'], $baseRules['password']),
                    'password_confirmation' => array_merge(['nullable', 'sometimes'], $baseRules['password_confirmation']),
                ];
                break;
        }

        // 🌟 التعديل هنا: لا نقوم بجلب قواعد الخصائص إلا إذا وُجدت فئة 🌟
        $attributeRules = $categoryId
            ? $this->getAttributeValidationRules(resolve(User::class)->getMorphClass(), enforceRequired: !request()->isDashboardAndAdmin())
            : [];

        return array_merge(
            $baseRules,
            $methodRules,
            $attributeRules
        );
    }


    /**
     * منطق تحديد الفئة:
     * - إذا تم تمرير فئة جديدة: نستخدمها فوراً.
     * - في التحديث: إذا تم تمرير قيم للخصائص بدون فئة، "نستعير" فئة المستخدم الحالية.
     */
    private function determineUserCategory(string $method): ?int
    {
        // 1. إذا تم تمرير فئة جديدة في الطلب
        if ($this->has('user_category_id')) {
            return (int) $this->input('user_category_id');
        }

        // 2. في حالة التحديث: استخدام الفئة الحالية للمستخدم من قاعدة البيانات
        if ($method === 'update' && $this->user) {
            return $this->user->user_category_id;
        }

        return null;
    }

    private function getRequiredAttributesForCategory(?int $categoryId)
    {
        if (!$categoryId) {
            return collect([]);
        }

        return Attribute::where('scope', 'users')
            ->where('is_required', true)
            ->whereIn('id', function ($query) use ($categoryId) {
                $query->select('attribute_id')
                    ->from('attribute_category')
                    ->where('category_id', $categoryId);
            })->get();
    }
}
