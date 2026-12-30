<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'nom_user' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'phone_user' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'sexe_user' => [
                'sometimes',
                'nullable',
                'in:M,F',
            ],

            'login_user' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'login_user')->ignore($user),
            ],

            'password' => [
                'sometimes',
                'required',
                'string',
                'min:8',
            ],

            'statut_user' => [
                'sometimes',
                'required',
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
