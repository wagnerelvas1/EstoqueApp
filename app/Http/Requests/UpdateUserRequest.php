<?php

namespace App\Http\Requests;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('usuario');

        return $target instanceof User && ($this->user()?->can('update', $target) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => mb_strtolower(trim($this->string('email')->toString())),
            ]);
        }

        if ($this->input('password') === '') {
            $this->merge([
                'password' => null,
                'password_confirmation' => null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('usuario');
        $ignoreId = $target instanceof User ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:160',
                Rule::unique('users', 'email')->ignore($ignoreId),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'perfil' => ['required', 'string', Rule::enum(PerfilUsuario::class)],
            'ativo' => ['required', 'boolean'],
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
            'email.unique' => 'Já existe outro usuário cadastrado com este e-mail.',
            'password.string' => 'O formato da senha informada é inválido.',
            'password.min' => 'A nova senha deve conter no mínimo 8 caracteres.',
            'password.confirmed' => 'A confirmação da nova senha não confere.',
            'perfil.required' => 'Selecione o perfil de acesso do usuário.',
            'perfil.enum' => 'O perfil de acesso selecionado é inválido.',
            'ativo.required' => 'Informe se a conta do usuário deve permanecer ativa.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
