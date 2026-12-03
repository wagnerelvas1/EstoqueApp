<?php

namespace Database\Seeders;

use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use App\Models\UnidadeMedida;
use Illuminate\Database\Seeder;

class EstoqueBaseSeeder extends Seeder
{
    /**
     * Seed foundational stock units and default warehouse idempotently.
     */
    public function run(): void
    {
        $unidades = [
            [
                'sigla' => 'UN',
                'nome' => 'Unidade',
                'permite_fracionamento' => false,
                'casas_decimais' => 0,
            ],
            [
                'sigla' => 'CX',
                'nome' => 'Caixa',
                'permite_fracionamento' => false,
                'casas_decimais' => 0,
            ],
            [
                'sigla' => 'KG',
                'nome' => 'Quilograma',
                'permite_fracionamento' => true,
                'casas_decimais' => 3,
            ],
            [
                'sigla' => 'M',
                'nome' => 'Metro',
                'permite_fracionamento' => true,
                'casas_decimais' => 2,
            ],
            [
                'sigla' => 'L',
                'nome' => 'Litro',
                'permite_fracionamento' => true,
                'casas_decimais' => 3,
            ],
        ];

        foreach ($unidades as $unidade) {
            UnidadeMedida::query()->firstOrCreate(
                ['sigla' => $unidade['sigla']],
                [
                    'nome' => $unidade['nome'],
                    'permite_fracionamento' => $unidade['permite_fracionamento'],
                    'casas_decimais' => $unidade['casas_decimais'],
                    'ativo' => true,
                ],
            );
        }

        $jaPossuiPadrao = LocalEstoque::query()->where('padrao', true)->exists();

        LocalEstoque::query()->firstOrCreate(
            ['codigo' => 'DEP-PRINCIPAL'],
            [
                'nome' => 'Depósito Principal',
                'tipo' => TipoLocalEstoque::Deposito,
                'descricao' => 'Local padrão para recebimento, armazenagem e expedição.',
                'padrao' => ! $jaPossuiPadrao,
                'permite_saldo_negativo' => false,
                'ativo' => true,
            ],
        );
    }
}
