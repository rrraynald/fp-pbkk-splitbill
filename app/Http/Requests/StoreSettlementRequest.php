<?php

namespace App\Http\Requests;

use App\Models\Settlement;
use App\Services\BalanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [
            Settlement::class, $this->route('group'),
            $this->integer('from_member_id') ?: null, $this->integer('to_member_id') ?: null,
        ]);
    }

    public function rules(): array
    {
        $memberIds = $this->route('group')->members()->pluck('id')->all();

        return [
            'from_member_id' => ['required', 'integer', 'different:to_member_id', Rule::in($memberIds)],
            'to_member_id' => ['required', 'integer', Rule::in($memberIds)],
            'amount' => ['required', 'integer', 'min:1'],
            'paid_at' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_member_id.in' => 'Pengirim harus anggota aktif grup.',
            'to_member_id.in' => 'Penerima harus anggota aktif grup.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $from = $this->integer('from_member_id');
            $to = $this->integer('to_member_id');
            $nets = app(BalanceService::class)->nets([$from, $to]);

            if ($nets[$from]['net'] >= 0) {
                $validator->errors()->add('from_member_id', 'Pengirim tidak punya utang.');
            } elseif ($nets[$to]['net'] <= 0) {
                $validator->errors()->add('to_member_id', 'Penerima tidak punya piutang.');
            } elseif ($this->integer('amount') > ($max = min(-$nets[$from]['net'], $nets[$to]['net']))) {
                $validator->errors()->add('amount', 'Nominal maksimal Rp'.number_format($max, 0, ',', '.').'.');
            }
        }];
    }
}
