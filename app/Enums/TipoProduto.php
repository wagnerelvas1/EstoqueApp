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

    public function badgeTone(): string
    {
        return match ($this) {
            self::Produto => 'accent',
            self::Peca => 'warning',
            self::Insumo => 'neutral',
            self::MateriaPrima => 'success',
            self::Kit => 'accent',
        };
    }

    /**
     * @return list<array{value: string, label: string, badge_tone: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'badge_tone' => $case->badgeTone(),
            ],
            self::cases(),
        );
    }
}
