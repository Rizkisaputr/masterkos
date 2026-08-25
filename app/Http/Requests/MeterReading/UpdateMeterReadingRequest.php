<?php

namespace App\Http\Requests\MeterReading;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\ReadingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMeterReadingRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_id' => ['required', $this->currentCompanyRoomRule('property_id')],
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'reading_type' => ['required', Rule::enum(ReadingType::class)],
            'period' => ['required', 'date_format:Y-m', Rule::unique('meter_readings')->ignore($this->route('id'))->where(fn ($query) => $query->where('room_id', $this->room_id)->where('reading_type', $this->reading_type))],
            'previous_reading' => ['required', 'numeric', 'min:0'],
            'current_reading' => ['required', 'numeric', 'gte:previous_reading'],
            'rate' => ['required', 'numeric', 'min:0'],
            'reading_date' => ['required', 'date'],
        ];
    }
}
