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
            'bloc_id' => 'required|exists:blocs,id',
            'label_produit' => 'required|string|max:255',
            'description_produit' => 'nullable|string',
            'type_produit' => 'required|string|max:100',
            'quantite_produit' => 'required|integer|min:0',
            'prix_produit' => 'required|numeric|min:0',
        ];
    }
}
