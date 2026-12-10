<?php

namespace App\Http\Requests;

/** Body lengkap seperti POST; aturan validasi sama. */
class UpdateExpenseRequest extends StoreExpenseRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('expense'));
    }
}
