<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('group'));
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $this->route('member')->isGuest()) {
                $validator->errors()->add('name', 'Hanya nama tamu yang bisa diubah.');
            }
        }];
    }
}
