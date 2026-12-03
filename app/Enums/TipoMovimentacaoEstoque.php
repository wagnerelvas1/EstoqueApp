<?php

namespace App\Enums;

enum TipoMovimentacaoEstoque: string
{
    case Entrada = 'entrada';
    case Saida = 'saida';
    case AjusteEntrada = 'ajuste_entrada';
    case AjusteSaida = 'ajuste_saida';
    case TransferenciaSaida = 'transferencia_saida';
    case TransferenciaEntrada = 'transferencia_entrada';
    case Reserva = 'reserva';
    case LiberacaoReserva = 'liberacao_reserva';
    case BaixaReserva = 'baixa_reserva';
    case Estorno = 'estorno';

    public function label(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Saida => 'Saída',
            self::AjusteEntrada => 'Ajuste de Entrada',
            self::AjusteSaida => 'Ajuste de Saída',
            self::TransferenciaSaida => 'Transferência (Saída)',
            self::TransferenciaEntrada => 'Transferência (Entrada)',
            self::Reserva => 'Reserva de Estoque',
            self::LiberacaoReserva => 'Liberação de Reserva',
            self::BaixaReserva => 'Baixa de Reserva',
            self::Estorno => 'Estorno',
        };
    }

    public function afetaSaldoFisico(): bool
    {
        return match ($this) {
            self::Reserva, self::LiberacaoReserva => false,
            default => true,
        };
    }

    public function afetaReserva(): bool
    {
        return match ($this) {
            self::Reserva, self::LiberacaoReserva, self::BaixaReserva => true,
            default => false,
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
