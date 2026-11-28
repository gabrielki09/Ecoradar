<?php

namespace App\Http\Requests\Collector;

use App\Http\Requests\ApiFormRequest;
use App\Enum\ProfileTypes;
use App\Support\CollectionAccess;
use Illuminate\Validation\Rule;

class CollectorProfileUpdateRequest extends ApiFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->profile_type === ProfileTypes::COLLECTOR && CollectionAccess::provider($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'service_description' => [
                'sometimes',
                'nullable',
                'string',
                'max:500'
            ],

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
                'exists:cities,id'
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
                'required',
                'integer',
                'distinct',
                Rule::exists('waste_categories', 'id')
                    ->where('is_system', true)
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
                Rule::exists('collector_profile_opening_hours', 'id')
                    ->where('collector_profile_id', $this->user()->collectorProfile->id)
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
