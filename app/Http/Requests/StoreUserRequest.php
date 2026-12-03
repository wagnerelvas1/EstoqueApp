<?php

namespace App\Http\Requests;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => mb_strtolower(trim($this->string('email')->toString())),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'perfil' => ['required', 'string', Rule::enum(PerfilUsuario::class)],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do operador.',
            'name.string' => 'O formato do nome informado é inválido.',
            'name.max' => 'O nome não pode ultrapassar 120 caracteres.',
            'email.required' => 'Informe o e-mail de acesso do operador.',
            'email.string' => 'O formato do e-mail informado é inválido.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.max' => 'O e-mail não pode ultrapassar 160 caracteres.',
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.required' => 'Defina uma senha inicial para o operador.',
            'password.string' => 'O formato da senha informada é inválido.',
            'password.min' => 'A senha deve conter no mínimo 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
            'perfil.required' => 'Selecione o perfil de acesso do usuário.',
            'perfil.enum' => 'O perfil de acesso selecionado é inválido.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
