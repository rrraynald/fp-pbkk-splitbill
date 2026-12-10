<?php

namespace App\Http\Requests;

class UpdateGroupRequest extends StoreGroupRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('group'));
    }
}
