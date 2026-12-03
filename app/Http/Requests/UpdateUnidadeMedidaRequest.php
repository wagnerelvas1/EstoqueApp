<?php

namespace App\Http\Requests;

use App\Models\UnidadeMedida;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnidadeMedidaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('unidadeMedida');

        return $target instanceof UnidadeMedida && ($this->user()?->can('update', $target) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nome'))) {
            $this->merge([
                'nome' => trim($this->string('nome')->toString()),
            ]);
        }

        if (is_string($this->input('sigla'))) {
            $this->merge([
                'sigla' => mb_strtoupper(trim($this->string('sigla')->toString())),
            ]);
        }

        if (in_array($this->input('permite_fracionamento'), [false, 0, '0'], true)) {
            $this->merge([
                'casas_decimais' => 0,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('unidadeMedida');
        $ignoreId = $target instanceof UnidadeMedida ? $target->id : null;
        $fracionavel = in_array($this->input('permite_fracionamento'), [true, 1, '1'], true);

        return [
            'nome' => ['required', 'string', 'max:80'],
            'sigla' => [
                'required',
                'string',
                'max:16',
                'not_regex:/\s/',
                Rule::unique('unidades_medida', 'sigla')->ignore($ignoreId),
            ],
            'permite_fracionamento' => ['required', 'boolean'],
            'casas_decimais' => $fracionavel
                ? ['required', 'integer', 'between:1,4']
                : ['required', 'integer', 'size:0'],
            'ativo' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome da unidade de medida.',
            'nome.string' => 'O formato do nome informado é inválido.',
            'nome.max' => 'O nome da unidade não pode ultrapassar 80 caracteres.',
            'sigla.required' => 'Informe a sigla da unidade de medida (ex.: UN, KG, M).',
            'sigla.string' => 'O formato da sigla informada é inválido.',
            'sigla.max' => 'A sigla não pode ultrapassar 16 caracteres.',
            'sigla.not_regex' => 'A sigla não pode conter espaços em branco.',
            'sigla.unique' => 'Já existe outra unidade de medida cadastrada com esta sigla.',
            'permite_fracionamento.required' => 'Informe se a unidade permite fracionamento.',
            'permite_fracionamento.boolean' => 'O indicador de fracionamento informado é inválido.',
            'casas_decimais.required' => 'Informe a quantidade de casas decimais para unidades fracionáveis.',
            'casas_decimais.integer' => 'A quantidade de casas decimais deve ser um número inteiro.',
            'casas_decimais.between' => 'Unidades fracionáveis exigem entre 1 e 4 casas decimais.',
            'casas_decimais.size' => 'Unidades sem fracionamento devem utilizar exatamente 0 casas decimais.',
            'ativo.required' => 'Informe se a unidade de medida deve permanecer ativa.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
