<?php

namespace App\Http\Requests;

use App\Models\Categoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Categoria::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nome'))) {
            $this->merge([
                'nome' => trim($this->string('nome')->toString()),
            ]);
        }

        if (in_array($this->input('categoria_pai_id'), ['', 0, '0'], true)) {
            $this->merge([
                'categoria_pai_id' => null,
            ]);
        }

        if (is_string($this->input('slug'))) {
            $trimmedSlug = trim($this->string('slug')->toString());

            if ($trimmedSlug === '') {
                $this->merge(['slug' => null]);
            } else {
                $slugified = Str::slug($trimmedSlug);
                $this->merge([
                    'slug' => $slugified !== '' ? $slugified : $trimmedSlug,
                ]);
            }
        }

        if (is_string($this->input('descricao')) && trim($this->string('descricao')->toString()) === '') {
            $this->merge(['descricao' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:140',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categorias', 'slug'),
            ],
            'categoria_pai_id' => [
                'nullable',
                'integer',
                Rule::exists('categorias', 'id'),
            ],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome da categoria.',
            'nome.string' => 'O formato do nome informado é inválido.',
            'nome.max' => 'O nome da categoria não pode ultrapassar 120 caracteres.',
            'slug.string' => 'O formato do slug informado é inválido.',
            'slug.max' => 'O slug não pode ultrapassar 140 caracteres.',
            'slug.regex' => 'Informe um slug válido contendo apenas letras minúsculas, números e hífens.',
            'slug.unique' => 'Já existe uma categoria cadastrada com este slug.',
            'categoria_pai_id.integer' => 'A categoria pai selecionada é inválida.',
            'categoria_pai_id.exists' => 'A categoria pai selecionada não existe.',
            'descricao.string' => 'O formato da descrição informada é inválido.',
            'descricao.max' => 'A descrição não pode ultrapassar 1000 caracteres.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }
}
