<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom_user' => [
                'required',
                'string',
                'max:255',
            ],

            'phone_user' => [
                'nullable',
                'string',
                'max:30',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'sexe_user' => [
                'nullable',
                'in:M,F',
            ],

            'login_user' => [
                'required',
                'string',
                'max:255',
                'unique:users,login_user',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
            ],

            'statut_user' => [
                'sometimes',
                'in:actif,inactif',
            ],

            'role_ids' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'role_ids.*' => [
                'integer',
                'distinct',
                'exists:roles,id',
            ],
        ];
    }
}
