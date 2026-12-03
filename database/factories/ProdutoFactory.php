<?php

namespace Database\Factories;

use App\Enums\TipoProduto;
use App\Models\Categoria;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\UnidadeMedida;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Produto>
 */
class ProdutoFactory extends Factory
{
    protected $model = Produto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = ucfirst(fake()->word().' '.fake()->word().' '.fake()->word());
        $suffix = Str::upper(Str::random(4)).fake()->unique()->numberBetween(100, 9999);

        return [
            'categoria_id' => null,
            'unidade_medida_id' => UnidadeMedida::factory(),
            'fornecedor_padrao_id' => null,
            'nome' => $nome,
            'slug' => Str::slug($nome).'-'.Str::lower($suffix),
            'sku' => 'SKU-'.$suffix,
            'codigo_barras' => fake()->unique()->ean13(),
            'tipo' => TipoProduto::Produto,
            'marca' => fake()->company(),
            'modelo' => 'MOD-'.fake()->bothify('##??'),
            'descricao' => fake()->sentence(),
            'preco_custo' => '25.5000',
            'preco_venda' => '49.90',
            'estoque_minimo' => '2.0000',
            'estoque_maximo' => '50.0000',
            'controla_estoque' => true,
            'exige_numero_serie' => false,
            'atributos' => null,
            'ativo' => true,
        ];
    }

    public function comCategoria(?Categoria $categoria = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'categoria_id' => $categoria !== null ? $categoria->id : Categoria::factory(),
        ]);
    }

    public function comFornecedor(?Fornecedor $fornecedor = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'fornecedor_padrao_id' => $fornecedor !== null ? $fornecedor->id : Fornecedor::factory(),
        ]);
    }

    public function comNumeroSerie(): static
    {
        return $this->state(fn (array $attributes): array => [
            'controla_estoque' => true,
            'exige_numero_serie' => true,
        ]);
    }

    public function insumoSemPrecoVenda(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => TipoProduto::Insumo,
            'preco_venda' => null,
        ]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }
}
