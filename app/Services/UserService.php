<?php

namespace App\Services;

use App\Enums\PerfilUsuario;
use App\Models\User;
use App\Repositories\UserRepository;
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @param  array{name: string, email: string}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        return $this->userRepository->update($user, [
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
        ]);
    }

    public function updatePassword(User $user, string $newPassword): User
    {
        return $this->userRepository->update($user, [
            'password' => $newPassword,
        ]);
    }

    /**
     * @param  array{name: string, email: string, password: string, perfil: string, ativo: bool}  $data
     */
    public function createUser(array $data): User
    {
        return $this->userRepository->create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'password' => $data['password'],
            'perfil' => PerfilUsuario::from($data['perfil']),
            'ativo' => $data['ativo'],
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  array{name: string, email: string, password?: string|null, perfil: string, ativo: bool}  $data
     *
     * @throws ValidationException
     */
    public function updateUser(User $actor, User $target, array $data): User
    {
        if ($actor->id === $target->id && ! $data['ativo']) {
            throw ValidationException::withMessages([
                'ativo' => 'Você não pode inativar a sua própria conta.',
            ]);
        }

        if ($actor->id === $target->id && $data['perfil'] !== PerfilUsuario::Admin->value) {
            throw ValidationException::withMessages([
                'perfil' => 'Você não pode remover seu próprio perfil de administrador.',
            ]);
        }

        $attributes = [
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'perfil' => PerfilUsuario::from($data['perfil']),
            'ativo' => $data['ativo'],
        ];

        $newPassword = $data['password'] ?? null;
        if (is_string($newPassword) && $newPassword !== '') {
            $attributes['password'] = $newPassword;
        }

        $updated = $this->userRepository->update($target, $attributes);

        if (! $updated->ativo) {
            $this->userRepository->revokeSessions($updated);
        }

        return $updated;
    }

    /**
     * @throws DomainException
     */
    public function deleteUser(User $actor, User $target): void
    {
        if ($actor->id === $target->id) {
            throw new DomainException('Você não pode excluir a sua própria conta.');
        }

        if ($this->userRepository->hasMovimentacoes($target)) {
            throw new DomainException(
                'Não é possível excluir um usuário que possui movimentações de estoque registradas. Inative o cadastro para preservar a auditoria.',
            );
        }

        $this->userRepository->revokeSessions($target);
        $this->userRepository->delete($target);
    }
}
