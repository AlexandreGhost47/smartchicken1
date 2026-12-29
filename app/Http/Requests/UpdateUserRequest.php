<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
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
        $id = $this->route('user')->id;
        return [
            'nom_user' => 'sometimes|string|max:255',
            'phone_user' => 'nullable|string|max:30',
            'email' => 'sometimes|email|unique:users,email,'.$id,
            'sexe_user' => 'nullable|in:M,F',
            'login_user' => 'sometimes|string|unique:users,login_user,'.$id,
            'password' => 'sometimes|string|min:8',
            'statut_user' => 'sometimes|in:actif,inactif',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'exists:roles,id',
        ];
    }
}
