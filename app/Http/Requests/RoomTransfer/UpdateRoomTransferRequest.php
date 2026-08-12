<?php

namespace App\Http\Requests\RoomTransfer;

use App\Enums\RoomTransferStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomTransferRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'previous_room_id' => 'sometimes|required|exists:rooms,id',
            'new_room_id' => 'sometimes|required|exists:rooms,id|different:previous_room_id',
            'transfer_date' => 'sometimes|required|date',
            'additional_cost' => 'nullable|numeric|min:0',
            'refund_amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => ['sometimes', Rule::enum(RoomTransferStatus::class)],
        ];
    }
}
