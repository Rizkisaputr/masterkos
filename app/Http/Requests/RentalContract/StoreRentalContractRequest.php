<?php

namespace App\Http\Requests\RentalContract;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\ContractStatus;
use App\Enums\LateFeeType;
use App\Enums\RentalCycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRentalContractRequest extends FormRequest
{
    use ValidatesCompanyOwnership;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lease_term_type' => $this->input('lease_term_type', $this->filled('end_date') ? 'fixed_term' : 'open_ended'),
            'deposit_amount' => $this->filled('deposit_amount') ? $this->input('deposit_amount') : 0,
            'administration_fee' => $this->filled('administration_fee') ? $this->input('administration_fee') : 0,
            'late_fee_amount' => $this->filled('late_fee_amount') ? $this->input('late_fee_amount') : 0,
            'due_day' => $this->filled('due_day') ? $this->input('due_day') : 1,
        ]);
    }

    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_id' => [
                'required',
                $this->currentCompanyRoomRule('property_id'),
            ],
            'reservation_id' => ['nullable', $this->currentCompanyReservationRule()],
            'start_date' => 'required|date',
            'lease_term_type' => ['required', Rule::in(['open_ended', 'fixed_term'])],
            'end_date' => 'nullable|required_if:lease_term_type,fixed_term|date|after:start_date',
            'rental_cycle' => ['required', new Enum(RentalCycle::class)],
            'rental_duration' => 'required|integer|min:1',
            'rental_price' => 'required|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'administration_fee' => 'nullable|numeric|min:0',
            'due_day' => 'nullable|integer|min:1|max:31',
            'billing_anchor_date' => 'nullable|required_with:billing_interval_months,next_due_date|date',
            'billing_interval_months' => 'nullable|required_with:billing_anchor_date,next_due_date|integer|min:1|max:120',
            'next_due_date' => 'nullable|required_with:billing_anchor_date,billing_interval_months|date',
            'late_fee_type' => [new Enum(LateFeeType::class)],
            'late_fee_amount' => 'nullable|numeric|min:0',
            'status' => [new Enum(ContractStatus::class)],
            'contract_file' => 'nullable|file|mimes:pdf|max:5120',
            'notes' => 'nullable|string',
            'created_by' => 'nullable|exists:users,id',
            'onboarding' => 'sometimes|boolean',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('lease_term_type') !== 'open_ended') {
                return;
            }

            foreach ([
                'rental_cycle' => [$this->input('rental_cycle') === 'monthly', 'Kontrak tanpa tanggal akhir harus menggunakan siklus bulanan.'],
                'billing_interval_months' => [(int) $this->input('billing_interval_months') === 1, 'Interval kontrak bulanan berjalan harus 1 bulan.'],
                'next_due_date' => [$this->filled('next_due_date'), 'Jatuh tempo berikutnya wajib diisi untuk kontrak bulanan berjalan.'],
                'billing_anchor_date' => [$this->filled('billing_anchor_date'), 'Tanggal anchor wajib diisi untuk tagihan otomatis.'],
                'status' => [$this->input('status') === ContractStatus::Active->value, 'Kontrak bulanan berjalan harus berstatus aktif.'],
            ] as $field => [$valid, $message]) {
                if (! $valid) $validator->errors()->add($field, $message);
            }
        });
    }
}
