<?php

namespace App\Repositories\Eloquent;

use App\Exceptions\CredentialsDoNotMatchException;
use App\Models\User;
use App\Repositories\Contracts\AuthRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Exception;
use HMsoft\Cms\Facades\CmsAuth;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Traits\Attributes\HandlesAttributeSyncing;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;

class AuthRepository implements AuthRepositoryInterface
{
    use HandlesSingleMedia, HandlesAttributeSyncing;

    private string $folder = 'users';

    public function __construct() {}

    /**
     * Register the user
     * @param array $data
     * @return User
     */
    public function register(array $data)
    {

        $attributeValues = $data['attribute_values'] ?? null;
        unset($data['attribute_values']);

        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);


        $this->syncAttributeValues($user, $attributeValues);

        $user->refresh();
        return $user;
    }


    public function subscribeToTopic($user, string $topicName)
    {
        throw new \Exception('Not implemented');
        if ($user->fcm_token) {
            $this->subscribeToTopicHandler($topicName, $user->fcm_token);
        } else {

            /**
             * @var \Symfony\Component\HttpFoundation\Response $response
             */
            $response = CmsResponse::error(
                message: __('notifications.no_fcm_token_found'),
                state: 400
            );
            throw new \Illuminate\Http\Exceptions\HttpResponseException($response);
        }
    }


    /**
     * Login the user
     * @param array $data
     * @return array [user, token]
     * @throws CredentialsDoNotMatchException
     * @throws \Exception
     */
    public function login(array $data)
    {
        $loginIdentifier = $data['login_identifier'];

        // Determine login field type
        if (filter_var($loginIdentifier, FILTER_VALIDATE_EMAIL)) {
            $field = 'email';
        } else {
            $field = 'mobile';
        }

        // Fetch the user
        $user = User::where($field, $loginIdentifier)->first();

        $applicationType = request()->header('X-Application');

        // Check if user exists
        if (! $user) {
            throw new CredentialsDoNotMatchException(__('auth.credentials_do_not_match'));
        }

        if (!$user->is_admin && $applicationType == "admin") {
            throw new CredentialsDoNotMatchException(__('auth.credentials_do_not_match'));
        }

        if ($user->is_admin && $applicationType != "admin") {
            throw new CredentialsDoNotMatchException(__('auth.credentials_do_not_match'));
        }

        // Check if password matches
        if (! Hash::check($data['password'], $user->password)) {
            throw new CredentialsDoNotMatchException(__('auth.credentials_do_not_match'));
        }

        // Check if account is enabled
        if ($user->status != 'enabled') {
            throw new CredentialsDoNotMatchException(__('auth.account_not_active'));
        }


        // Create Sanctum token
        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'user'  => $user,
            'token' => $token
        ];
    }


    /**
     * Logout the user
     * @param Request $request
     * @return bool
     */
    public function logout(Request $request)
    {
        // حذف التوكن الحالي المستخدم في هذه الجلسة فقط
        $request->user()->currentAccessToken()->delete();

        return true;
    }

    /**
     * Logout the user From All Sections
     * @param Request $request
     * @return bool
     */
    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return true;
    }

    /**
     * Get the user
     * @param Request $request
     * @return User
     */
    public function user(Request $request)
    {
        return $request->user();
    }

    /**
     * Send the reset link
     * @param array $data
     * @return bool
     */
    public function forgotPassword(array $data)
    {
        $loginIdentifier = $data['login_identifier'];

        CmsAuth::sendResetLink(\App\Models\User::class, $loginIdentifier);
        return true;
    }

    /**
     * Reset the password
     * @param array $data
     * @return bool
     * @throws Exception
     */
    public function resetpassword(array $data)
    {
        $loginIdentifier = $data['login_identifier'];
        $otp = $data['otp'];
        $newpassword = $data['password'];

        $success = CmsAuth::resetPassword(
            \App\Models\User::class,
            $loginIdentifier,
            $otp,
            $newpassword
        );
        return $success;
    }


    /**
     * Verify the OTP
     * @param array $data
     * @return bool
     */
    public function verifyOtp(array $data)
    {
        $loginIdentifier = $data['login_identifier'];
        $otp = $data['otp'];

        $isValid = CmsAuth::verifyResetCode(
            \App\Models\User::class,
            $loginIdentifier,
            $otp
        );
        return $isValid;
    }
}
