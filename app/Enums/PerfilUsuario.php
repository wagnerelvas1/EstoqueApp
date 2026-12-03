<?php

namespace App\Enums;

enum PerfilUsuario: string
{
    case Admin = 'admin';
    case Gestor = 'gestor';
    case Operador = 'operador';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Gestor => 'Gestor',
            self::Operador => 'Operador',
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Admin => 'Acesso irrestrito, incluindo gestão de usuários, configurações estruturais, estornos e inventários.',
            self::Gestor => 'Gestão de catálogo, locais, fornecedores, movimentações em lote, transferências, estornos, reservas e relatórios.',
            self::Operador => 'Consulta de catálogo e saldos com execução de entradas, saídas e reservas operacionais.',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Admin => 'accent',
            self::Gestor => 'success',
            self::Operador => 'neutral',
        };
    }

    /**
     * @return list<array{value: string, label: string, descricao: string, badge_tone: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'descricao' => $case->descricao(),
                'badge_tone' => $case->badgeTone(),
            ],
            self::cases(),
        );
    }
}
