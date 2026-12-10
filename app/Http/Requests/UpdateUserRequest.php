<?php

namespace App\Http\Requests;

class UpdateUserRequest extends StoreUserRequest
{
    public function rules(): array
    {
        // Password opsional saat mengubah.
        return ['password' => ['nullable', 'string', 'min:8'], 'is_active' => ['required', 'boolean']] + parent::rules();
    }
}
