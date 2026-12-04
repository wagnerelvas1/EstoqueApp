<?php

namespace App\Http\Requests;

use App\Models\Fornecedor;
use App\Services\FornecedorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFornecedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('fornecedor');

        return $target instanceof Fornecedor && ($this->user()?->can('update', $target) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nome'))) {
            $this->merge([
                'nome' => trim($this->string('nome')->toString()),
            ]);
        }

        if ($this->has('documento')) {
            $rawDoc = $this->input('documento');
            $this->merge([
                'documento' => is_string($rawDoc) ? FornecedorService::sanitizeDocumento($rawDoc) : $rawDoc,
            ]);
        }

        if (is_string($this->input('email'))) {
            $trimmedEmail = mb_strtolower(trim($this->string('email')->toString()));
            $this->merge([
                'email' => $trimmedEmail === '' ? null : $trimmedEmail,
            ]);
        }

        foreach ([
            'nome_fantasia',
            'inscricao_estadual',
            'telefone',
            'contato_nome',
            'cep',
            'endereco',
            'cidade',
            'estado',
            'observacoes',
        ] as $optionalField) {
            $value = $this->input($optionalField);
            if (is_string($value)) {
                $trimmed = trim($value);
                $this->merge([
                    $optionalField => $trimmed === '' ? null : $trimmed,
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('fornecedor');
        $ignoreId = $target instanceof Fornecedor ? $target->id : null;

        return [
            'nome' => ['required', 'string', 'max:160'],
            'nome_fantasia' => ['nullable', 'string', 'max:160'],
            'documento' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('fornecedores', 'documento')->ignore($ignoreId),
            ],
            'inscricao_estadual' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'email', 'max:160'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'contato_nome' => ['nullable', 'string', 'max:120'],
            'cep' => ['nullable', 'string', 'max:20'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'string', 'max:50'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'ativo' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Informe a razão social ou nome completo do fornecedor.',
            'nome.string' => 'O formato do nome informado é inválido.',
            'nome.max' => 'O nome do fornecedor não pode ultrapassar 160 caracteres.',
            'nome_fantasia.string' => 'O formato do nome fantasia é inválido.',
            'nome_fantasia.max' => 'O nome fantasia não pode ultrapassar 160 caracteres.',
            'documento.string' => 'O formato do documento informado é inválido.',
            'documento.max' => 'O documento higienizado não pode ultrapassar 30 caracteres.',
            'documento.regex' => 'Informe um documento válido contendo apenas letras e números.',
            'documento.unique' => 'Já existe outro fornecedor cadastrado com este documento.',
            'inscricao_estadual.string' => 'O formato da inscrição estadual é inválido.',
            'inscricao_estadual.max' => 'A inscrição estadual não pode ultrapassar 40 caracteres.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.max' => 'O e-mail não pode ultrapassar 160 caracteres.',
            'telefone.max' => 'O telefone não pode ultrapassar 30 caracteres.',
            'contato_nome.max' => 'O nome do contato não pode ultrapassar 120 caracteres.',
            'cep.max' => 'O CEP/código postal não pode ultrapassar 20 caracteres.',
            'endereco.max' => 'O endereço não pode ultrapassar 255 caracteres.',
            'cidade.max' => 'A cidade não pode ultrapassar 100 caracteres.',
            'estado.max' => 'O estado/UF não pode ultrapassar 50 caracteres.',
            'observacoes.max' => 'As observações não podem ultrapassar 2000 caracteres.',
            'ativo.required' => 'Informe se o fornecedor deve permanecer ativo.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
