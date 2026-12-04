<?php

namespace App\Http\Requests;

use App\Enums\TipoProduto;
use App\Models\Produto;
use App\Services\ProdutoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProdutoRequest extends FormRequest
{
    private ?string $atributosPreValidationError = null;

    public function authorize(): bool
    {
        $target = $this->route('produto');

        return $target instanceof Produto && ($this->user()?->can('update', $target) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->atributosPreValidationError = null;

        if (is_string($this->input('nome'))) {
            $this->merge(['nome' => trim($this->string('nome')->toString())]);
        }

        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => ProdutoService::normalizeSku($this->string('sku')->toString())]);
        }

        if (is_string($this->input('slug'))) {
            $trimmedSlug = trim($this->string('slug')->toString());
            if ($trimmedSlug === '') {
                $this->merge(['slug' => null]);
            } else {
                $slugified = Str::slug($trimmedSlug);
                $this->merge(['slug' => $slugified !== '' ? $slugified : $trimmedSlug]);
            }
        }

        if ($this->has('codigo_barras')) {
            $rawBarcode = $this->input('codigo_barras');
            $this->merge([
                'codigo_barras' => is_string($rawBarcode)
                    ? ProdutoService::normalizeCodigoBarras($rawBarcode)
                    : $rawBarcode,
            ]);
        }

        foreach (['categoria_id', 'fornecedor_padrao_id'] as $nullableFk) {
            if (in_array($this->input($nullableFk), ['', 0, '0'], true)) {
                $this->merge([$nullableFk => null]);
            }
        }

        foreach (['marca', 'modelo', 'descricao'] as $textField) {
            $val = $this->input($textField);
            if (is_string($val) && trim($val) === '') {
                $this->merge([$textField => null]);
            }
        }

        foreach (['preco_custo', 'preco_venda', 'estoque_minimo', 'estoque_maximo'] as $decimalField) {
            $rawDecimal = $this->input($decimalField);
            if (is_string($rawDecimal)) {
                $trimmed = trim($rawDecimal);
                if ($trimmed === '' && in_array($decimalField, ['preco_venda', 'estoque_maximo'], true)) {
                    $this->merge([$decimalField => null]);
                } elseif (preg_match('/^-?\d+,\d+$/', $trimmed) === 1) {
                    $this->merge([$decimalField => str_replace(',', '.', $trimmed)]);
                } else {
                    $this->merge([$decimalField => $trimmed]);
                }
            }
        }

        $this->normalizeAtributosInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('produto');
        $ignoreId = $target instanceof Produto ? $target->id : null;

        return [
            'nome' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('produtos', 'slug')->ignore($ignoreId),
            ],
            'sku' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Z0-9][A-Z0-9\-._\/]*$/',
                Rule::unique('produtos', 'sku')->ignore($ignoreId),
            ],
            'codigo_barras' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('produtos', 'codigo_barras')->ignore($ignoreId),
            ],
            'tipo' => ['required', 'string', Rule::enum(TipoProduto::class)],
            'categoria_id' => ['nullable', 'integer', Rule::exists('categorias', 'id')],
            'unidade_medida_id' => ['required', 'integer', Rule::exists('unidades_medida', 'id')],
            'fornecedor_padrao_id' => [
                'nullable',
                'integer',
                Rule::exists('fornecedores', 'id')->whereNull('deleted_at'),
            ],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'preco_custo' => ['required', 'numeric', 'min:0', 'max:99999999999.9999', 'decimal:0,4'],
            'preco_venda' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'estoque_minimo' => ['required', 'numeric', 'min:0', 'max:99999999999.9999', 'decimal:0,4'],
            'estoque_maximo' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999999.9999',
                'decimal:0,4',
                'gte:estoque_minimo',
            ],
            'controla_estoque' => ['required', 'boolean'],
            'exige_numero_serie' => ['required', 'boolean'],
            'atributos' => ['nullable', 'array', 'max:50'],
            'ativo' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->atributosPreValidationError !== null) {
                    $validator->errors()->add('atributos', $this->atributosPreValidationError);

                    return;
                }

                $atributos = $this->input('atributos');
                if (! is_array($atributos)) {
                    return;
                }

                $seenLowerKeys = [];
                foreach ($atributos as $key => $value) {
                    $cleanKey = trim((string) $key);
                    if ($cleanKey === '' || is_int($key)) {
                        $validator->errors()->add(
                            'atributos',
                            'Informe o nome (chave) para todos os atributos personalizados.',
                        );

                        return;
                    }

                    if (mb_strlen($cleanKey) > 80) {
                        $validator->errors()->add(
                            'atributos',
                            'O nome de cada atributo personalizado não pode ultrapassar 80 caracteres.',
                        );

                        return;
                    }

                    $lower = mb_strtolower($cleanKey);
                    if (isset($seenLowerKeys[$lower])) {
                        $validator->errors()->add(
                            'atributos',
                            sprintf('O atributo personalizado "%s" foi informado em duplicidade.', $cleanKey),
                        );

                        return;
                    }
                    $seenLowerKeys[$lower] = true;

                    if (! is_string($value) && ! is_int($value) && ! is_float($value) && ! is_bool($value)) {
                        $validator->errors()->add(
                            'atributos',
                            'Os valores dos atributos personalizados devem ser textos, números ou indicadores simples.',
                        );

                        return;
                    }

                    if (is_string($value) && trim($value) === '') {
                        $validator->errors()->add(
                            'atributos',
                            sprintf('Informe o valor correspondente ao atributo "%s".', $cleanKey),
                        );

                        return;
                    }

                    if (mb_strlen((string) $value) > 255) {
                        $validator->errors()->add(
                            'atributos',
                            sprintf('O valor do atributo "%s" não pode ultrapassar 255 caracteres.', $cleanKey),
                        );

                        return;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do produto.',
            'nome.max' => 'O nome do produto não pode ultrapassar 180 caracteres.',
            'slug.max' => 'O slug não pode ultrapassar 200 caracteres.',
            'slug.regex' => 'Informe um slug válido contendo apenas letras minúsculas, números e hífens.',
            'slug.unique' => 'Já existe outro produto cadastrado com este slug.',
            'sku.required' => 'Informe o código SKU do produto.',
            'sku.max' => 'O SKU não pode ultrapassar 80 caracteres.',
            'sku.regex' => 'O SKU deve conter apenas letras, números, hífens, pontos, barras ou sublinhados.',
            'sku.unique' => 'Já existe outro produto cadastrado com este SKU.',
            'codigo_barras.max' => 'O código de barras não pode ultrapassar 80 caracteres.',
            'codigo_barras.unique' => 'Já existe outro produto cadastrado com este código de barras.',
            'tipo.required' => 'Selecione a classificação (tipo) do item.',
            'tipo.enum' => 'A classificação do item selecionada é inválida.',
            'categoria_id.exists' => 'A categoria selecionada não existe.',
            'unidade_medida_id.required' => 'Selecione a unidade de medida do produto.',
            'unidade_medida_id.exists' => 'A unidade de medida selecionada não existe.',
            'fornecedor_padrao_id.exists' => 'O fornecedor padrão selecionado não existe ou está arquivado.',
            'marca.max' => 'A marca não pode ultrapassar 100 caracteres.',
            'modelo.max' => 'O modelo não pode ultrapassar 100 caracteres.',
            'descricao.max' => 'A descrição não pode ultrapassar 5000 caracteres.',
            'preco_custo.required' => 'Informe o preço de custo do item (pode ser 0).',
            'preco_custo.numeric' => 'Informe um preço de custo numérico válido.',
            'preco_custo.min' => 'O preço de custo não pode ser negativo.',
            'preco_custo.decimal' => 'O preço de custo aceita no máximo 4 casas decimais.',
            'preco_venda.numeric' => 'Informe um preço de venda numérico válido.',
            'preco_venda.min' => 'O preço de venda não pode ser negativo.',
            'preco_venda.decimal' => 'O preço de venda aceita no máximo 2 casas decimais.',
            'estoque_minimo.required' => 'Informe o limite de estoque mínimo (pode ser 0).',
            'estoque_minimo.numeric' => 'Informe um estoque mínimo numérico válido.',
            'estoque_minimo.min' => 'O estoque mínimo não pode ser negativo.',
            'estoque_minimo.decimal' => 'O estoque mínimo aceita no máximo 4 casas decimais.',
            'estoque_maximo.numeric' => 'Informe um estoque máximo numérico válido.',
            'estoque_maximo.min' => 'O estoque máximo não pode ser negativo.',
            'estoque_maximo.decimal' => 'O estoque máximo aceita no máximo 4 casas decimais.',
            'estoque_maximo.gte' => 'O estoque máximo deve ser maior ou igual ao estoque mínimo.',
            'controla_estoque.required' => 'Informe se o item controla saldo em estoque.',
            'controla_estoque.boolean' => 'O parâmetro de controle de estoque é inválido.',
            'exige_numero_serie.required' => 'Informe se o item exige rastreabilidade por número de série.',
            'exige_numero_serie.boolean' => 'O parâmetro de exigência de número de série é inválido.',
            'atributos.array' => 'O formato dos atributos personalizados é inválido.',
            'atributos.max' => 'É permitido cadastrar no máximo 50 atributos personalizados por produto.',
            'ativo.required' => 'Informe se o produto deve permanecer ativo.',
            'ativo.boolean' => 'O status de ativação informado é inválido.',
        ];
    }

    private function normalizeAtributosInput(): void
    {
        if (! $this->has('atributos')) {
            return;
        }

        $raw = $this->input('atributos');

        if ($raw === null || $raw === '') {
            $this->merge(['atributos' => null]);

            return;
        }

        if (! is_array($raw)) {
            return;
        }

        if ($raw === []) {
            $this->merge(['atributos' => null]);

            return;
        }

        if (! array_is_list($raw)) {
            return;
        }

        $converted = [];
        $seenLower = [];

        foreach ($raw as $item) {
            if (! is_array($item) || (! array_key_exists('chave', $item) && ! array_key_exists('valor', $item))) {
                $this->atributosPreValidationError = 'O formato dos atributos personalizados enviados é inválido.';

                return;
            }

            $rawKey = $item['chave'] ?? null;
            $rawVal = $item['valor'] ?? null;

            if ($rawKey !== null && ! is_scalar($rawKey)) {
                $this->atributosPreValidationError = 'O nome do atributo personalizado informado é inválido.';

                return;
            }

            if ($rawVal !== null && ! is_scalar($rawVal)) {
                $this->atributosPreValidationError = 'Os valores dos atributos personalizados devem ser textos, números ou indicadores simples.';

                return;
            }

            $key = $rawKey !== null ? trim((string) $rawKey) : '';
            $valNormalized = is_string($rawVal) ? trim($rawVal) : $rawVal;
            $isEmptyVal = $valNormalized === null || $valNormalized === '';

            if ($key === '' && $isEmptyVal) {
                continue;
            }

            if ($key === '') {
                $this->atributosPreValidationError = 'Informe o nome (chave) para todos os atributos personalizados.';

                return;
            }

            if ($isEmptyVal) {
                $this->atributosPreValidationError = sprintf('Informe o valor correspondente ao atributo "%s".', $key);

                return;
            }

            $lower = mb_strtolower($key);
            if (isset($seenLower[$lower])) {
                $this->atributosPreValidationError = sprintf(
                    'O atributo personalizado "%s" foi informado em duplicidade.',
                    $key,
                );

                return;
            }

            $seenLower[$lower] = true;
            $converted[$key] = $valNormalized;
        }

        $this->merge(['atributos' => $converted === [] ? null : $converted]);
    }
}
