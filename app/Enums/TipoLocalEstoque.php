<?php

namespace App\Enums;

enum TipoLocalEstoque: string
{
    case Deposito = 'deposito';
    case Loja = 'loja';
    case Assistencia = 'assistencia';
    case Almoxarifado = 'almoxarifado';
    case Vitrine = 'vitrine';
    case Terceiros = 'terceiros';

    public function label(): string
    {
        return match ($this) {
            self::Deposito => 'Depósito',
            self::Loja => 'Loja',
            self::Assistencia => 'Assistência Técnica',
            self::Almoxarifado => 'Almoxarifado',
            self::Vitrine => 'Vitrine',
            self::Terceiros => 'Em Poder de Terceiros',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Deposito => 'accent',
            self::Loja => 'success',
            self::Assistencia => 'warning',
            self::Almoxarifado => 'neutral',
            self::Vitrine => 'accent',
            self::Terceiros => 'warning',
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
