<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_commande' => ['nullable', 'date'],

            'lignes' => ['required', 'array', 'min:1'],

            'lignes.*.produit_id' => [
                'required',
                'integer',
                'distinct',
                'exists:produits,id',
            ],

            'lignes.*.quantite' => [
                'required',
                'integer',
                'min:1',
                'max:4294967295',
            ],
        ];
    }
}
