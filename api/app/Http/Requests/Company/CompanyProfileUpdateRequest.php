<?php

namespace App\Http\Requests\Company;

use App\Enum\ProfileTypes;
use App\Http\Requests\ApiFormRequest;
use App\Support\CollectionAccess;
use Illuminate\Validation\Rule;

class CompanyProfileUpdateRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile_type === ProfileTypes::COMPANY
            && CollectionAccess::provider($this->user());
    }

    public function rules(): array
    {
        return [
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'responsible' => ['sometimes', 'nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'cep' => ['nullable', 'digits:8'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],

            'cities' => [
                'sometimes',
                'nullable',
                'array',
                'min:1'
            ],

            'cities.*.city_id' => [
                'required',
                'distinct',
                'integer',
                Rule::exists('cities', 'id')
            ],

            'cities.*.delete' => [
                'required',
                'boolean',
            ],

            'waste_categories' => [
                'sometimes',
                'nullable',
                'array',
                'min:1'
            ],

            'waste_categories.*.delete' => [
                'required',
                'boolean',
            ],

            'waste_categories.*.waste_category_id' => [
                'integer',
                'distinct',
                Rule::exists('waste_categories', 'id')->where(fn ($query) => $query->where(fn ($scope) => $scope->where('is_system', true)
                    ->orWhere('company_id', $this->route('companyId')))
                ),
            ],

            'opening_hours' => [
                'sometimes',
                'nullable',
                'array',
                'min:1'
            ],

            'opening_hours.*' => [
                'required',
                'array:opening_day_id,opening_day,scheduled_time_start,scheduled_time_end,delete'
            ],

            'opening_hours.*.opening_day_id' => [
                'integer',
                'distinct',
                Rule::exists('company_opening_hours', 'id')
                    ->where('company_id', $this->route('companyId'))
            ],

            'opening_hours.*.delete' => [
                'sometimes',
                'boolean'
            ],

            'opening_hours.*.scheduled_time_start' => [
                'sometimes',
                'nullable',
                'date_format:H:i'
            ],

            'opening_hours.*.scheduled_time_end' => [
                'sometimes',
                'nullable',
                'date_format:H:i',
                'after:opening_hours.*.scheduled_time_start'
            ],
        ];
    }
}
