<?php

namespace App\Http\Requests\RoomTransfer;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\RoomTransferStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomTransferRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'rental_contract_id' => ['required', $this->currentCompanyContractRule()],
            'previous_room_id' => ['required', $this->currentCompanyRoomRule()],
            'new_room_id' => ['required', $this->currentCompanyRoomRule(), 'different:previous_room_id'],
            'transfer_date' => 'required|date',
            'additional_cost' => 'nullable|numeric|min:0',
            'refund_amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => [Rule::enum(RoomTransferStatus::class)],
        ];
    }
}
