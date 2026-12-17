<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'features_text' => ['nullable', 'string', 'max:4000'],
            'price_pkr' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'daily_profile_view_limit' => ['required', 'integer', 'min:0', 'max:100000'],
            'daily_request_limit' => ['required', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
