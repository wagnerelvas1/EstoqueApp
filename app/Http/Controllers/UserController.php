<?php

namespace App\Http\Controllers;

use App\Enums\PerfilUsuario;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\UserService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserService $userService,
    ) {}

    /**
     * Display the paginated administration panel of users and permissions.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filters = [
            'busca' => $request->string('busca')->trim()->toString(),
            'perfil' => $request->string('perfil')->trim()->toString(),
            'ativo' => $request->string('ativo')->trim()->toString(),
        ];

        $paginator = $this->userRepository->paginate($filters, 10);

        return Inertia::render('users/index', [
            'usuarios' => $paginator->through(static fn (User $usuario): array => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'perfil' => $usuario->perfil->value,
                'perfil_label' => $usuario->perfil->label(),
                'perfil_tone' => $usuario->perfil->badgeTone(),
                'ativo' => $usuario->ativo,
                'movimentacoes_estoque_count' => (int) ($usuario->movimentacoes_estoque_count ?? 0),
                'created_at' => $usuario->created_at?->toISOString(),
            ]),
            'filtros' => $filters,
            'perfisDisponiveis' => PerfilUsuario::options(),
            'resumo' => $this->userRepository->summaryCounts(),
        ]);
    }

    /**
     * Store a newly created operator/manager/admin account.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->createUser([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'perfil' => $request->string('perfil')->toString(),
            'ativo' => $request->boolean('ativo', true),
        ]);

        return back()->with('success', 'Usuário cadastrado com sucesso.');
    }

    /**
     * Update an existing user's profile, role, active state, or optional password.
     */
    public function update(UpdateUserRequest $request, User $usuario): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $rawPassword = $request->input('password');

        $this->userService->updateUser($actor, $usuario, [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => is_string($rawPassword) ? $rawPassword : null,
            'perfil' => $request->string('perfil')->toString(),
            'ativo' => $request->boolean('ativo'),
        ]);

        return back()->with('success', 'Cadastro do usuário atualizado com sucesso.');
    }

    /**
     * Delete a user account when referential audit rules permit physical removal.
     */
    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('delete', $usuario);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->userService->deleteUser($actor, $usuario);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Usuário removido com sucesso.');
    }
}
