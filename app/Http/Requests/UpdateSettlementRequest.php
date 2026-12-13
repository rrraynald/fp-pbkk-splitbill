<?php

namespace App\Http\Requests;

use App\Services\BalanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Mengubah nominal, tanggal, dan catatan. Pengirim dan penerima tidak bisa diganti (hapus lalu buat ulang). */
class UpdateSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $settlement = $this->route('settlement')->setRelation('group', $this->route('group'));

        return $this->user()->can('update', $settlement);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'paid_at' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $settlement = $this->route('settlement');
            $problem = app(BalanceService::class)->settlementProblem(
                $settlement->from_member_id, $settlement->to_member_id, $this->integer('amount'), $settlement,
            );
            if ($problem) {
                $validator->errors()->add(...$problem);
            }
        }];
    }
}
