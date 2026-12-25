<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class FirstAccessService
{
    public function changeTemporaryPassword(User $user, string $newPassword): FirstAccessResult
    {
        if (Hash::check($newPassword, $user->password)) {
            return FirstAccessResult::SameAsTemporaryPassword;
        }

        // O cast "hashed" do model criptografa a senha ao salvar
        $user->password = $newPassword;
        $user->must_change_password = false;
        $user->save();

        return FirstAccessResult::PasswordChanged;
    }
}
