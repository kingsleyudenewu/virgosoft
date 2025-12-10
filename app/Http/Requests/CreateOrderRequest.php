<?php

namespace App\Http\Requests;

use App\DTOs\CreateOrderDTO;
use App\Enums\OrderSide;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'symbol' => ['required', 'string', 'max:10'],
            'side' => ['required', 'string', Rule::enum(OrderSide::class)],
            'price' => ['required', 'numeric', 'gt:0', 'decimal:0,8'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,8'],
        ];
    }

    public function toDTO(): CreateOrderDTO
    {
        return CreateOrderDTO::fromArray([
            'user_id' => $this->user()->id,
            'symbol' => $this->input('symbol'),
            'side' => $this->input('side'),
            'price' => $this->input('price'),
            'amount' => $this->input('amount'),
        ]);
    }
}
