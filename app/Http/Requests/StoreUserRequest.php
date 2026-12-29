<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
            'nom_user' => 'required|string|max:255',
            'phone_user' => 'nullable|string|max:30',
            'email' => 'required|email|unique:users,email',
            'sexe_user' => 'nullable|in:M,F',
            'login_user' => 'required|string|unique:users,login_user',
            'password' => 'required|string|min:8',
            'statut_user' => 'nullable|in:actif,inactif',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'exists:roles,id',
        ];
    }
}
