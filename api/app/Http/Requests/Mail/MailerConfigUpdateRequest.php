<?php

namespace App\Http\Requests\Mail;

use App\Support\CollectionAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MailerConfigUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return CollectionAccess::provider($this->user());;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'sometimes',
                'email'
            ],
            
            'app_password' => [
                'sometimes',
                'string',
            ],

            'smpt' => [
                'sometimes',
                'string',
                'max:120'
            ],

            'port' => [
                'sometimes',
                'string',
                'max:14'
            ],
            
            'auto_tls' => [
                'sometimes',
                'boolean'
            ],

            'enable_ssl' => [
                'sometimes',
                'boolean'
            ],

            'custom_content' => [
                'sometimes',
                'string',
                'max:5000'
            ]
        ];
    }
}
