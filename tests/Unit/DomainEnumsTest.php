<?php

use App\Enums\PerfilUsuario;
use App\Enums\TipoLocalEstoque;
use App\Enums\TipoMovimentacaoEstoque;
use App\Enums\TipoProduto;

it('exposes labels, descriptions, and badge tones for all user roles', function () {
    expect(PerfilUsuario::Admin->label())->toBe('Administrador')
        ->and(PerfilUsuario::Admin->badgeTone())->toBe('accent')
        ->and(PerfilUsuario::Gestor->label())->toBe('Gestor')
        ->and(PerfilUsuario::Gestor->badgeTone())->toBe('success')
        ->and(PerfilUsuario::Operador->label())->toBe('Operador')
        ->and(PerfilUsuario::Operador->badgeTone())->toBe('neutral')
        ->and(PerfilUsuario::options())->toHaveCount(3);
});

it('exposes labels and option lists for stock location and product types', function () {
    expect(TipoLocalEstoque::Deposito->label())->toBe('Depósito')
        ->and(TipoLocalEstoque::Assistencia->label())->toBe('Assistência Técnica')
        ->and(TipoLocalEstoque::options())->toHaveCount(6)
        ->and(TipoProduto::Produto->label())->toBe('Produto Comercial')
        ->and(TipoProduto::Produto->badgeTone())->toBe('accent')
        ->and(TipoProduto::Peca->label())->toBe('Peça / Componente')
        ->and(TipoProduto::Peca->badgeTone())->toBe('warning')
        ->and(TipoProduto::MateriaPrima->label())->toBe('Matéria-Prima')
        ->and(TipoProduto::options())->toHaveCount(5);
});

it('classifies physical balance and reservation effects accurately for movement types', function () {
    expect(TipoMovimentacaoEstoque::Entrada->afetaSaldoFisico())->toBeTrue()
        ->and(TipoMovimentacaoEstoque::Entrada->afetaReserva())->toBeFalse()
        ->and(TipoMovimentacaoEstoque::Reserva->afetaSaldoFisico())->toBeFalse()
        ->and(TipoMovimentacaoEstoque::Reserva->afetaReserva())->toBeTrue()
        ->and(TipoMovimentacaoEstoque::LiberacaoReserva->afetaSaldoFisico())->toBeFalse()
        ->and(TipoMovimentacaoEstoque::LiberacaoReserva->afetaReserva())->toBeTrue()
        ->and(TipoMovimentacaoEstoque::BaixaReserva->afetaSaldoFisico())->toBeTrue()
        ->and(TipoMovimentacaoEstoque::BaixaReserva->afetaReserva())->toBeTrue()
        ->and(TipoMovimentacaoEstoque::options())->toHaveCount(10);
});
