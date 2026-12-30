<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProduitRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bloc_id' => 'sometimes|required|exists:blocs,id',
            'label_produit' => 'sometimes|required|string|max:255',
            'description_produit' => 'sometimes|nullable|string',
            'type_produit' => 'sometimes|required|string|max:100',
            'quantite_produit' => 'sometimes|required|integer|min:0|max:4294967295',
            'prix_produit' => 'sometimes|required|numeric|decimal:0,2|min:0|max:999999.99',
        ];
    }
}
