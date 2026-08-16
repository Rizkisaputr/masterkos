<?php
namespace App\Http\Requests\Settings;
use Illuminate\Foundation\Http\FormRequest;
class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('edit settings') ?? false; }
    public function rules(): array
    {
        return match ($this->route('group')) {
            'business-profile' => ['name'=>['required','string','max:150'],'phone'=>['nullable','string','max:30'],'email'=>['nullable','email'],'address'=>['nullable','string','max:1000']],
            'payment-accounts' => ['bank_name'=>['required','string','max:100'],'account_number'=>['required','string','max:100'],'account_holder'=>['required','string','max:150'],'instructions'=>['nullable','string','max:1000']],
            'contract-template' => ['title'=>['required','string','max:150'],'content'=>['required','string','max:20000']],
            'late-fee' => ['type'=>['required','in:fixed,percentage'],'amount'=>['required','numeric','min:0'],'grace_days'=>['required','integer','min:0','max:365'],'maximum_amount'=>['nullable','numeric','min:0']],
            default => ['_invalid' => ['required']],
        };
    }
}
