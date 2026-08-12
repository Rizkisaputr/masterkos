<?php

namespace App\Http\Requests\RoomTransfer;

use App\Enums\RoomTransferStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomTransferRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id' => 'required|exists:tenants,id',
            'rental_contract_id' => 'required|exists:rental_contracts,id',
            'previous_room_id' => 'required|exists:rooms,id',
            'new_room_id' => 'required|exists:rooms,id|different:previous_room_id',
            'transfer_date' => 'required|date',
            'additional_cost' => 'nullable|numeric|min:0',
            'refund_amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => [Rule::enum(RoomTransferStatus::class)],
        ];
    }
}
