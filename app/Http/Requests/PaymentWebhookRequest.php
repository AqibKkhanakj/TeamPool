<?php

namespace App\Http\Requests;

use App\Enums\PaymentEventType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::enum(PaymentEventType::class)],
            'created' => ['required', 'integer', 'min:0'],
            'data' => ['required', 'array'],
            'data.contribution_id' => ['required', 'string', 'max:64'],
            'data.amount_cents' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array{id: string, type: string, created: int, data: array{contribution_id: string, amount_cents: int}}
     */
    public function eventPayload(): array
    {
        return [
            'id' => $this->string('id')->toString(),
            'type' => $this->string('type')->toString(),
            'created' => $this->integer('created'),
            'data' => [
                'contribution_id' => $this->string('data.contribution_id')->toString(),
                'amount_cents' => $this->integer('data.amount_cents'),
            ],
        ];
    }
}
