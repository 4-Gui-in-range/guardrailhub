<?php

namespace App\Http\Requests;

use App\Models\Agent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('agent') instanceof Agent;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action_type' => ['required', 'string', 'max:100'],
            'payload' => ['required', 'array'],
            'payload.amount' => ['nullable', 'numeric', 'min:0'],
            'ai_reasoning' => ['required', 'string', 'max:5000'],
            'callback_url' => ['required', 'url', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action_type.required' => 'O tipo da ação é obrigatório.',
            'payload.required' => 'O payload da ação é obrigatório.',
            'ai_reasoning.required' => 'O motivo da IA é obrigatório.',
            'callback_url.required' => 'A URL de callback é obrigatória.',
            'callback_url.url' => 'A URL de callback é inválida.',
        ];
    }

    public function idempotencyKey(): string
    {
        return (string) $this->header('Idempotency-Key');
    }

    protected function prepareForValidation(): void
    {
        if (! $this->headers->has('Idempotency-Key') || trim((string) $this->header('Idempotency-Key')) === '') {
            abort(response()->json([
                'message' => 'O header Idempotency-Key é obrigatório.',
                'errors' => ['Idempotency-Key' => ['O header Idempotency-Key é obrigatório.']],
            ], 422));
        }
    }
}
