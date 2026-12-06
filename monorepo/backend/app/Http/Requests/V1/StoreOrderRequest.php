<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação de pedido pela loja Angular.
 *
 * SEGURANÇA: o frontend envia APENAS identificadores e quantidades
 * (items: [{id, quantity}]), endereço, método de pagamento e cupom.
 * NENHUM valor monetário enviado pelo cliente é confiado — preços,
 * descontos e total são SEMPRE recalculados no servidor (OrderService).
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autenticação feita via Sanctum na rota
    }

    /**
     * @return array<string, array<int, string|Rule>>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],

            'paymentMethod' => ['required', Rule::in(['cartao', 'boleto', 'pix'])],
            'couponCode' => ['nullable', 'string', 'max:40'],

            'ship.cep' => ['required', 'string', 'regex:/^\d{5}-?\d{3}$/'],
            'ship.street' => ['required', 'string', 'max:150'],
            'ship.number' => ['required', 'string', 'max:20'],
            'ship.complement' => ['nullable', 'string', 'max:100'],
            'ship.district' => ['required', 'string', 'max:100'],
            'ship.city' => ['required', 'string', 'max:100'],
            'ship.uf' => ['required', 'string', 'size:2'],
            'customerNotes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'O carrinho está vazio.',
            'items.min' => 'O carrinho está vazio.',
            'items.*.id.exists' => 'Um dos produtos do carrinho não existe mais.',
            'items.*.quantity.min' => 'A quantidade mínima é 1.',
            'paymentMethod.in' => 'Forma de pagamento inválida.',
            'ship.cep.regex' => 'CEP inválido (use 00000-000).',
            'ship.uf.size' => 'UF deve ter 2 letras.',
        ];
    }
}
