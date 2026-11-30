<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null || (bool) config('app.is_checkout_without_login', false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'quantity' => 'required|integer|min:1',
            'is_checked' => 'nullable|boolean',
            'note' => 'nullable|string|max:1000',
            'selected_modifiers' => 'nullable|array',
            'redirect_to_cart' => 'nullable|boolean',
            'redirect_to' => 'nullable|string',
        ];
    }
}
