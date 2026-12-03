<?php

namespace App\Repositories;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])
            ->first();
    }

    /**
     * @param  array{busca?: string, perfil?: string, ativo?: string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $busca = trim($filters['busca'] ?? '');
        $perfil = trim($filters['perfil'] ?? '');
        $ativo = trim($filters['ativo'] ?? '');

        return User::query()
            ->withCount('movimentacoesEstoque')
            ->when($busca !== '', function (Builder $query) use ($busca): void {
                $termo = '%'.$busca.'%';
                $query->where(function (Builder $subQuery) use ($termo): void {
                    $subQuery
                        ->where('name', 'like', $termo)
                        ->orWhere('email', 'like', $termo);
                });
            })
            ->when(
                $perfil !== '' && PerfilUsuario::tryFrom($perfil) !== null,
                fn (Builder $query): Builder => $query->where('perfil', $perfil),
            )
            ->when(
                $ativo === '1' || $ativo === '0',
                fn (Builder $query): Builder => $query->where('ativo', $ativo === '1'),
            )
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{total: int, ativos: int, inativos: int, admins: int}
     */
    public function summaryCounts(): array
    {
        $total = User::query()->count();
        $ativos = User::query()->where('ativo', true)->count();
        $admins = User::query()->where('perfil', PerfilUsuario::Admin)->where('ativo', true)->count();

        return [
            'total' => $total,
            'ativos' => $ativos,
            'inativos' => max(0, $total - $ativos),
            'admins' => $admins,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        $user->update($attributes);

        return $user->refresh();
    }

    public function hasMovimentacoes(User $user): bool
    {
        return $user->movimentacoesEstoque()->exists();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function revokeSessions(User $user): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}
