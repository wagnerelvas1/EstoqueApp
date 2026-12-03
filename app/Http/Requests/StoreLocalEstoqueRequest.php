<?php

namespace App\Http\Requests;

use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLocalEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LocalEstoque::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nome'))) {
            $this->merge([
                'nome' => trim($this->string('nome')->toString()),
            ]);
        }

        if (is_string($this->input('codigo'))) {
            $rawCodigo = mb_strtoupper(trim($this->string('codigo')->toString()));
            $normalizedCodigo = preg_replace('/\s+/', '-', $rawCodigo);

            $this->merge([
                'codigo' => is_string($normalizedCodigo) ? $normalizedCodigo : $rawCodigo,
            ]);
        }

        if (is_string($this->input('descricao')) && trim($this->string('descricao')->toString()) === '') {
            $this->merge(['descricao' => null]);
        }

        if (is_string($this->input('endereco')) && trim($this->string('endereco')->toString()) === '') {
            $this->merge(['endereco' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'codigo' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9][A-Z0-9\-_]*$/',
                Rule::unique('locais_estoque', 'codigo'),
            ],
            'tipo' => ['required', 'string', Rule::enum(TipoLocalEstoque::class)],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'padrao' => ['sometimes', 'boolean'],
            'permite_saldo_negativo' => ['sometimes', 'boolean'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do local de estoque.',
            'nome.string' => 'O formato do nome informado é inválido.',
            'nome.max' => 'O nome do local não pode ultrapassar 120 caracteres.',
            'codigo.required' => 'Informe o código identificador do local (ex.: DEP-01).',
            'codigo.string' => 'O formato do código informado é inválido.',
            'codigo.max' => 'O código não pode ultrapassar 40 caracteres.',
            'codigo.regex' => 'O código deve conter apenas letras, números, hífens ou sublinhados.',
            'codigo.unique' => 'Já existe um local de estoque cadastrado com este código.',
            'tipo.required' => 'Selecione o tipo do local de estoque.',
            'tipo.enum' => 'O tipo de local de estoque selecionado é inválido.',
            'descricao.string' => 'O formato da descrição informada é inválido.',
            'descricao.max' => 'A descrição não pode ultrapassar 1000 caracteres.',
            'endereco.string' => 'O formato do endereço informado é inválido.',
            'endereco.max' => 'O endereço não pode ultrapassar 255 caracteres.',
            'padrao.boolean' => 'O indicador de local padrão informado é inválido.',
            'permite_saldo_negativo.boolean' => 'A política de saldo negativo informada é inválida.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
