<?php

namespace App\Services\Auth;

use App\Support\ServiceResponse;

interface AuthServiceInterface
{
    /** data: the new User. */
    public function registerUser(array $data): ServiceResponse;

    public function verifyUserEmail(?string $token): ServiceResponse;

    public function login(string $identifier, string $password): ServiceResponse;

    public function logoutUser(): ServiceResponse;

    public function resetPassword(array $data): ServiceResponse;

    public function sendPasswordResetLink(string $email): ServiceResponse;
}
