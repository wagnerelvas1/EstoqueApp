<?php

namespace App\Services;

use App\Models\UnidadeMedida;
use App\Repositories\UnidadeMedidaRepository;
use DomainException;
use Illuminate\Validation\ValidationException;

class UnidadeMedidaService
{
    public function __construct(
        private readonly UnidadeMedidaRepository $unidadeMedidaRepository,
    ) {}

    public function normalizeSigla(string $sigla): string
    {
        return mb_strtoupper(trim($sigla));
    }

    /**
     * @param  array{nome: string, sigla: string, permite_fracionamento: bool, casas_decimais: int, ativo: bool}  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): UnidadeMedida
    {
        $casasDecimais = $this->resolveCasasDecimais(
            $data['permite_fracionamento'],
            $data['casas_decimais'],
        );

        return $this->unidadeMedidaRepository->create([
            'nome' => trim($data['nome']),
            'sigla' => $this->normalizeSigla($data['sigla']),
            'permite_fracionamento' => $data['permite_fracionamento'],
            'casas_decimais' => $casasDecimais,
            'ativo' => $data['ativo'],
        ]);
    }

    /**
     * @param  array{nome: string, sigla: string, permite_fracionamento: bool, casas_decimais: int, ativo: bool}  $data
     *
     * @throws ValidationException
     */
    public function update(UnidadeMedida $unidadeMedida, array $data): UnidadeMedida
    {
        if (
            $data['permite_fracionamento']
            && $this->unidadeMedidaRepository->hasProdutosComNumeroSerie($unidadeMedida)
        ) {
            throw ValidationException::withMessages([
                'permite_fracionamento' => 'Não é possível habilitar fracionamento em uma unidade vinculada a produtos controlados por número de série.',
            ]);
        }

        $casasDecimais = $this->resolveCasasDecimais(
            $data['permite_fracionamento'],
            $data['casas_decimais'],
        );

        return $this->unidadeMedidaRepository->update($unidadeMedida, [
            'nome' => trim($data['nome']),
            'sigla' => $this->normalizeSigla($data['sigla']),
            'permite_fracionamento' => $data['permite_fracionamento'],
            'casas_decimais' => $casasDecimais,
            'ativo' => $data['ativo'],
        ]);
    }

    /**
     * @throws DomainException
     */
    public function delete(UnidadeMedida $unidadeMedida): void
    {
        if ($this->unidadeMedidaRepository->hasProdutos($unidadeMedida)) {
            throw new DomainException(
                'Não é possível excluir uma unidade de medida vinculada a produtos cadastrados. Inative a unidade para preservar o histórico do catálogo.',
            );
        }

        $this->unidadeMedidaRepository->delete($unidadeMedida);
    }

    /**
     * Enforce RN-008 decimal precision rules against fractional configuration.
     *
     * @throws ValidationException
     */
    private function resolveCasasDecimais(bool $permiteFracionamento, int $casasDecimais): int
    {
        if (! $permiteFracionamento) {
            return 0;
        }

        if ($casasDecimais < 1 || $casasDecimais > 4) {
            throw ValidationException::withMessages([
                'casas_decimais' => 'Unidades fracionáveis exigem entre 1 e 4 casas decimais.',
            ]);
        }

        return $casasDecimais;
    }
}
