<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Http\Request;

interface AuthRepositoryInterface
{
    public function register(array $data);

    public function login(array $data);

    public function logout(Request $request);

    public function user(Request $request);

    public function forgotPassword(array $data);

    public function resetPassword(array $data);

    public function verifyOtp(array $data);

}
