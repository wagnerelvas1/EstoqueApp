<?php

namespace App\Http\Requests;

use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocalEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('localEstoque');

        return $target instanceof LocalEstoque && ($this->user()?->can('update', $target) ?? false);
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
        $target = $this->route('localEstoque');
        $ignoreId = $target instanceof LocalEstoque ? $target->id : null;

        return [
            'nome' => ['required', 'string', 'max:120'],
            'codigo' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9][A-Z0-9\-_]*$/',
                Rule::unique('locais_estoque', 'codigo')->ignore($ignoreId),
            ],
            'tipo' => ['required', 'string', Rule::enum(TipoLocalEstoque::class)],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'padrao' => ['required', 'boolean'],
            'permite_saldo_negativo' => ['required', 'boolean'],
            'ativo' => ['required', 'boolean'],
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
            'codigo.unique' => 'Já existe outro local de estoque cadastrado com este código.',
            'tipo.required' => 'Selecione o tipo do local de estoque.',
            'tipo.enum' => 'O tipo de local de estoque selecionado é inválido.',
            'descricao.string' => 'O formato da descrição informada é inválido.',
            'descricao.max' => 'A descrição não pode ultrapassar 1000 caracteres.',
            'endereco.string' => 'O formato do endereço informado é inválido.',
            'endereco.max' => 'O endereço não pode ultrapassar 255 caracteres.',
            'padrao.required' => 'Informe se o local deve ser definido como padrão.',
            'padrao.boolean' => 'O indicador de local padrão informado é inválido.',
            'permite_saldo_negativo.required' => 'Informe a política de permissão de saldo negativo do local.',
            'permite_saldo_negativo.boolean' => 'A política de saldo negativo informada é inválida.',
            'ativo.required' => 'Informe se o local de estoque deve permanecer ativo.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
