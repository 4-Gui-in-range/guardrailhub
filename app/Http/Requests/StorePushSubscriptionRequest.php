<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_approver ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endpoint.required' => 'O endpoint da inscrição WebPush é obrigatório.',
            'endpoint.url' => 'O endpoint da inscrição WebPush é inválido.',
            'keys.p256dh.required' => 'A chave pública da inscrição WebPush é obrigatória.',
            'keys.auth.required' => 'O token de autenticação da inscrição WebPush é obrigatório.',
        ];
    }
}
