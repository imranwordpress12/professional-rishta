<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isActiveMember();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $bands = collect(config('matrimonial.salary_bands', []))->keyBy('key');
        $bandKeys = $bands->keys()->all();

        return [
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'caste_id' => ['nullable', 'integer', Rule::exists('castes', 'id')->where('is_active', true)],
            'min_age' => ['nullable', 'integer', 'min:18', 'max:90'],
            'max_age' => ['nullable', 'integer', 'min:18', 'max:90', 'gte:min_age'],
            'min_salary_band' => ['nullable', 'string', Rule::in($bandKeys)],
            'max_salary_band' => [
                'nullable',
                'string',
                Rule::in($bandKeys),
                function (string $attribute, mixed $value, \Closure $fail) use ($bands): void {
                    $minKey = $this->input('min_salary_band');
                    if (filled($minKey) && filled($value) && $bands->has($minKey) && $bands->has($value)) {
                        $minBand = $bands->get($minKey);
                        $maxBand = $bands->get($value);
                        if ((int) $maxBand['min'] <= (int) $minBand['min']) {
                            $fail('Maximum salary band must be greater than minimum salary band.');
                        }
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_age.gte' => 'Maximum age must be greater than or equal to minimum age.',
        ];
    }
}
