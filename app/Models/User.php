<?php

namespace App\Models;

use App\Enums\PerfilUsuario;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property PerfilUsuario $perfil
 * @property bool $ativo
 * @property string|null $remember_token
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read int|null $movimentacoes_estoque_count
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoesEstoque
 */
#[Fillable(['name', 'email', 'password', 'perfil', 'ativo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Default attribute values for newly instantiated models.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'perfil' => 'operador',
        'ativo' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'perfil' => PerfilUsuario::class,
            'ativo' => 'boolean',
        ];
    }

    /**
     * Stock movements authored by this user.
     *
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoesEstoque(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'usuario_id');
    }

    public function isAdmin(): bool
    {
        return $this->perfil === PerfilUsuario::Admin;
    }

    public function isGestor(): bool
    {
        return $this->perfil === PerfilUsuario::Gestor;
    }

    public function isOperador(): bool
    {
        return $this->perfil === PerfilUsuario::Operador;
    }
}
