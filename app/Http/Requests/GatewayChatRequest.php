<?php

namespace App\Http\Requests;

use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GatewayChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('tenant') instanceof Tenant;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'messages' => ['required', 'array', 'min:1'],
            'messages.*.role' => ['required', 'string', 'in:system,user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'messages.required' => 'As mensagens são obrigatórias.',
            'messages.*.role.in' => 'O papel da mensagem é inválido.',
            'messages.*.content.required' => 'O conteúdo da mensagem é obrigatório.',
        ];
    }
}
