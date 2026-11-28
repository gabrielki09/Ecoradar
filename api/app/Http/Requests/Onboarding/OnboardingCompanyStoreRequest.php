<?php

namespace App\Http\Requests\Onboarding;

use App\Enum\Days\WeekDay;
use App\Enum\ProfileTypes;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OnboardingCompanyStoreRequest extends ApiFormRequest
{
    protected function prepareForValidation()
    {
        $this->merge([
            'company_name' => trim((string) $this->input('company_name')),
            'responsible' => trim((string) $this->input('responsible')),
            'neighborhood' => trim((string) $this->input('neighborhood')),
            'address' => trim((string) $this->input('address')),

            'contact_email' => $this->input('contact_email')
                ? Str::lower(trim((string) $this->input('contact_email')))
                : null
            ,

            'document' => preg_replace(
                '/\D/',
                '',
                (string) $this->input('document')
            ),

            'cep' => preg_replace(
                '/\D/',
                '',
                (string) $this->input('cep')
            ),
        ]);
    }
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user->profile_type !== ProfileTypes::COMPANY) return false;

        abort_if($user->onboarding_completed_at !== null, 409, 'O cadastro já foi concluído.');

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company_name' => [
                'required',
                'string',
                'max:255'
            ],

            'document' => [
                'required',
                'string',
                'size:14',
                'cnpj',
                'unique:companies,document'
            ],

            'responsible' => [
                'required',
                'string',
                'max:120'
            ],

            'cep' => [
                'nullable',
                'string',
                'min:8',
                'max:8',
            ],

            'neighborhood' => [
                'nullable',
                'string',
                'max:255'
            ],

            'address' => [
                'nullable',
                'string',
                'max:255'
            ],

            'contact_email' => [
                'nullable',
                'email',
                'max:255'
            ],

            'opening_hours' => [
                'required',
                'array',
                'min:1'
            ],

            'opening_hours.*' => [
                'required',
                'array:opening_day,scheduled_time_start,scheduled_time_end'
            ],

            'opening_hours.*.opening_day' => [
                'required',
                Rule::enum(WeekDay::class),
                'distinct'
            ],

            'opening_hours.*.scheduled_time_start' => [
                'required',
                'date_format:H:i'
            ],

            'opening_hours.*.scheduled_time_end' => [
                'required',
                'date_format:H:i',
                'after:opening_hours.*.scheduled_time_start'
            ],
        ];
    }
}
