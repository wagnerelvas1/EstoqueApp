<?php

namespace App\Enums;

enum TipoProduto: string
{
    case Produto = 'produto';
    case Peca = 'peca';
    case Insumo = 'insumo';
    case MateriaPrima = 'materia_prima';
    case Kit = 'kit';

    public function label(): string
    {
        return match ($this) {
            self::Produto => 'Produto Comercial',
            self::Peca => 'Peça / Componente',
            self::Insumo => 'Insumo / Consumo',
            self::MateriaPrima => 'Matéria-Prima',
            self::Kit => 'Kit / Conjunto',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            self::cases(),
        );
    }
}
