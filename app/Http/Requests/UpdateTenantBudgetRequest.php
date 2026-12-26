<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_approver === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'monthly_budget_cents' => ['required', 'integer', 'min:0'],
            'rate_limit_rpm' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monthly_budget_cents.required' => 'O teto mensal é obrigatório.',
            'rate_limit_rpm.required' => 'O limite por minuto é obrigatório.',
        ];
    }
}
