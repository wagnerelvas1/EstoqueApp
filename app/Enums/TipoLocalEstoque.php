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
