<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\UserResource;
use App\Models\Category;
use App\Models\User;
use App\Repositories\Contracts\AuthRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\Request;
use HMsoft\Cms\Traits\Auth\CmsAuthHelpers;
use HMsoft\Cms\Facades\CmsAuth;
use HMsoft\Cms\Facades\CmsResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use CmsAuthHelpers;

    protected AuthRepositoryInterface $authRepository;
    protected UserRepositoryInterface $userRepository;

    public function __construct(AuthRepositoryInterface $authRepository, UserRepositoryInterface $userRepository)
    {
        $this->authRepository = $authRepository;
        $this->userRepository = $userRepository;
    }

    public function register(RegisterRequest $request)
    {
        try {
            $user = $this->authRepository->register($request->validated());
            $user->load(
                'userCategory',
                'priceCategory',
                'attributeValues.attribute.translations',
                'attributeValues.attribute.options.translations',
                'attributeValues.selectedOptions.option.translations',
            );
            return CmsResponse::success(
                message: __('auth.registered'),
                data: resolve(UserResource::class, ['resource' => $user])->withFields(request()->get('fields'))
            );
        } catch (\Exception $e) {
            return CmsResponse::error(message: __('auth.registration_failed'), state: 500);
        }
    }

    public function registerUserCategory(Request $request)
    {
        $data = Category::OfType('users')->with([
            'translations',
            'attributes.translations',
            'attributes.options.translations',
            // 'attributes.options.selectedOptions.option.translations',
        ])->get()->map(function ($item) use ($request) {
            return (new CategoryResource($item))->withFields($request->get('fields'))->toArray($request);
        });
        return CmsResponse::success(data: $data);
    }

    public function login(Request $request)
    {

        // dd(Hash::make('12345678'));
        $request->validate([
            'login_identifier' => 'required',
            'password'         => 'required'
        ]);

        $result = $this->authRepository->login([
            'login_identifier' => $request->login_identifier,
            'password' => $request->password
        ]);


        $user = $result['user'];
        $user->load(
            'userCategory',
            'priceCategory',
            'attributeValues.attribute.translations',
            'attributeValues.attribute.options.translations',
            'attributeValues.selectedOptions.option.translations',
        );
        return $this->sendAuthenticatedResponse(
            user: $user,
            token: $result['token']
        );
    }

    protected function sendAuthenticatedResponse(User $user, ?string $token = null)
    {
        return CmsResponse::success(data: [
            'user'  => (new UserResource($user))->withFields(request()->get('fields'))->toArray(request()),
            'token' => [
                'access_token' => $token ?? $user->createToken('token')->plainTextToken,
                'token_type'   => 'Bearer'
            ]
        ], message: 'تم تسجيل الدخول بنجاح');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['login_identifier' => 'required']);

        CmsAuth::sendResetLink(\App\Models\User::class, $request->login_identifier);

        return CmsResponse::success(message: __('cms::auth.password_reset.sent'), data: []);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'login_identifier' => 'required',
            'otp'              => 'required',
            'password'         => 'required|confirmed|min:8',
        ]);

        $success = $this->authRepository->resetPassword([
            'login_identifier' => $request->input('login_identifier'),
            'otp' => $request->input('otp'),
            'password' => $request->input('password')
        ]);

        if ($success) {
            return CmsResponse::success(message: __('cms::auth.password_reset.reset_success'), data: []);
        }

        return CmsResponse::error(message: __('cms::auth.password_reset.reset_failed'), state: 422);
    }

    protected function resolveCmsUser(Request $request)
    {
        return Auth::user();
        // return \App\Models\User::find($request->user_id);
    }

    public function user(Request $request)
    {
        $user = $this->authRepository->user($request);

        $user->load(
            'addresses',

            'userCategory.translations',
            'userCategory.attributes.translations',
            'userCategory.attributes.options.translations',
            // 'userCategory.attributes.options.selectedOptions.option.translations',

            'priceCategory.translations',
            'attributeValues.attribute.translations',
            'attributeValues.attribute.options.translations',
            'attributeValues.selectedOptions.option.translations',
        );

        return CmsResponse::success(
            message: 'تم استرجاع المستخدم بنجاح.',
            data: [
                'user' => (new UserResource($user))->withFields(request()->get('fields'))->toArray(request()),
                'token' => [
                    'access_token' => $request->bearerToken(),
                    'token_type' => 'Bearer'
                ]
            ]
        );
    }

    public function logout(Request $request)
    {
        // $request->user()->currentAccessToken()->delete();
        $this->authRepository->logout($request);
        return CmsResponse::success(message: 'تم تسجيل الخروج بنجاح');
    }

    public function updateProfile(UpdateUserRequest $request)
    {

        /** @var User $user */
        $user = Auth::user();

        $user = $this->userRepository->update($user, $request->validated());
        $user->load(
            'userCategory',
            'priceCategory',
            'attributeValues.attribute.translations',
            'attributeValues.attribute.options.translations',
            'attributeValues.selectedOptions.option.translations',
        );

        return CmsResponse::success(
            message: 'تم تحديث الملف الشخصي بنجاح.',
            data: (new UserResource($user->fresh()))->withFields(request()->get('fields'))->toArray(request())
        );
    }


    public function uploadImage(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'delete_image' => 'nullable|boolean',
        ]);

        $updatedUser = $this->userRepository->syncImage(
            $user,
            $request->file('image'),
            delete: $request->boolean('delete_image')
        );

        $message = $request->boolean('delete_image')
            ? 'cms.messages.image_deleted_successfully'
            : 'cms.messages.image_updated_successfully';

        return CmsResponse::success(
            message: __($message),
            data: (new UserResource($updatedUser))->withFields(request()->get('fields'))->toArray(request())
        );
    }


    // 2-FACTOR AUTHENTICATION

    public function verifyLogin(Request $request)
    {
        $request->validate(['user_id' => 'required', 'code' => 'required']);

        $user = \App\Models\User::findOrFail($request->user_id);

        if (CmsAuth::verify($user, $request->code)) {
            return $this->sendAuthenticatedResponse($user);
        }

        return CmsResponse::error(message: 'الكود غير صحيح', state: 422);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'login_identifier' => 'required',
            'otp' => 'required'
        ]);

        $isValid = $this->authRepository->verifyOtp([
            'login_identifier' => $request->input('login_identifier'),
            'otp' => $request->input('otp')
        ]);

        if ($isValid) {
            return CmsResponse::success(message: __('cms::auth.password_reset.verified'), data: []);
        }

        return CmsResponse::error(message: __('cms::auth.password_reset.invalid_otp'), state: 422);
    }

    public function enableTotp(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return CmsResponse::error(message: __('cms::auth.unauthorized'), state: 401);
        }

        $data = CmsAuth::twoFactor()->prepareTotpSetup($user);
        return CmsResponse::success(message: __('cms::auth.scan_qr_code'), data: $data);
    }

    public function confirmTotp(Request $request)
    {
        $request->validate(['secret' => 'required', 'code' => 'required']);

        $user = Auth::user();

        if (!$user) {
            return CmsResponse::error(message: __('cms::auth.unauthorized'), state: 401);
        }

        $success = CmsAuth::twoFactor()->confirmTotp($user, $request->input('secret'), $request->input('code'));

        if ($success) {
            return CmsResponse::success(message: __('cms::auth.totp_enabled_successfully'), data: []);
        }

        return CmsResponse::error(message: __('cms::auth.invalid_code'), state: 422);
    }

    public function disableTotp(Request $request)
    {
        $request->validate([
            'password' => 'required|string'
        ]);

        if (!Hash::check($request->password, Auth::user()->password)) {
            return CmsResponse::success(
                message: __('cms::auth.2fa.disable_incorrect_password'),
                state: 422
            );
        }

        $success = CmsAuth::twoFactor()->disableTwoFactor(Auth::user());

        if ($success) {

            return CmsResponse::success(
                message: __('cms::auth.2fa.disable_success')
            );
        }

        return CmsResponse::error(
            message: __('cms::auth.2fa.disable_failed'),
            state: 422
        );
    }

    public function enableEmail(Request $request)
    {
        CmsAuth::twoFactor()->sendEmailOtp(Auth::user());
        return CmsResponse::success(
            data: [],
            message: __('cms::auth.2fa.email_otp_sent')
        );
    }

    public function confirmEmail(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6'
        ]);
        $success = CmsAuth::twoFactor()->confirmEmail(Auth::user(), $request->code);
        if ($success) {
            return CmsResponse::success(
                data: [],
                message: __('cms::auth.2fa.email_enabled_successfully')
            );
        }
        return CmsResponse::error(
            message: __('cms::auth.2fa.email_invalid_code'),
            state: 422
        );
    }
}
