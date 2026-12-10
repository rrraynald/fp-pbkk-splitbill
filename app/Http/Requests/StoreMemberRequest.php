<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('group'));
    }

    /** Isi tepat salah satu: email (user terdaftar) atau name (tamu). */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'required_without:name', 'prohibits:name', 'email', Rule::exists('users', 'email')->where('is_active', true)],
            'name' => ['nullable', 'required_without:email', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return ['email.exists' => 'Email tidak terdaftar atau akun nonaktif.'];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('email')) {
                return;
            }
            $userId = User::where('email', $this->input('email'))->value('id');
            if ($this->route('group')->members()->where('user_id', $userId)->exists()) {
                $validator->errors()->add('email', 'User sudah menjadi anggota grup.');
            }
        }];
    }
}
