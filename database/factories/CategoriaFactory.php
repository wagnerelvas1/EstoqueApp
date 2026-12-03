<?php

namespace Database\Factories;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Categoria>
 */
class CategoriaFactory extends Factory
{
    protected $model = Categoria::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = ucfirst(fake()->word().' '.fake()->word()).' '.fake()->unique()->numberBetween(10, 9999);

        return [
            'categoria_pai_id' => null,
            'nome' => $nome,
            'slug' => Str::slug($nome).'-'.Str::lower(Str::random(5)),
            'descricao' => fake()->sentence(),
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }

    public function subcategoria(?Categoria $pai = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'categoria_pai_id' => $pai !== null ? $pai->id : Categoria::factory(),
        ]);
    }
}
