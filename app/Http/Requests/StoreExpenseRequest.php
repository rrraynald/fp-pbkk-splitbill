<?php

namespace App\Http\Requests;

use App\Enums\SplitType;
use App\Services\SplitCalculator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExpenseRequest extends FormRequest
{
    public function rules(): array
    {
        $memberIds = $this->route('group')->members()->pluck('id')->all();
        // Kategori harus aktif; saat mengubah, kategori lama tetap boleh walau sudah dinonaktifkan.
        $currentCategory = $this->route('expense')?->category_id;
        $category = Rule::exists('categories', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $currentCategory));

        return [
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'category_id' => ['required', 'integer', $category],
            'paid_by_member_id' => ['required', 'integer', Rule::in($memberIds)],
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:500'],
            'split_type' => ['required', Rule::enum(SplitType::class)],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*.member_id' => ['required', 'integer', 'distinct', Rule::in($memberIds)],
            'participants.*.amount' => ['exclude_unless:split_type,exact', 'required', 'integer', 'min:1'],
            'participants.*.percentage' => ['exclude_unless:split_type,percentage', 'required', 'numeric', 'gt:0', 'max:100', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'paid_by_member_id.in' => 'Pembayar harus anggota aktif grup.',
            'participants.*.member_id.in' => 'Peserta harus anggota aktif grup.',
            'participants.*.percentage.regex' => 'Persentase maksimal 2 angka desimal.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $amount = (int) $this->input('amount');
            $participants = $this->input('participants');
            match ($this->input('split_type')) {
                'equal' => $amount < count($participants)
                    && $validator->errors()->add('amount', 'Nominal minimal sama dengan jumlah peserta.'),
                'exact' => array_sum(array_map('intval', array_column($participants, 'amount'))) !== $amount
                    && $validator->errors()->add('participants', 'Total nominal peserta harus sama dengan nominal pengeluaran.'),
                'percentage' => array_sum(array_map(SplitCalculator::toBasisPoints(...), array_column($participants, 'percentage'))) !== 10000
                    && $validator->errors()->add('participants', 'Total persentase harus tepat 100.'),
            };
        }];
    }
}
