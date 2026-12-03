<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;

class ProfileSettingsController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    /**
     * Update the authenticated user's name and email address.
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->userService->updateProfile($user, [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
        ]);

        return back()->with('success', 'Dados do perfil atualizados com sucesso.');
    }

    /**
     * Update the authenticated user's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->userService->updatePassword(
            $user,
            $request->string('password')->toString(),
        );

        return back()->with('success', 'Senha atualizada com sucesso.');
    }
}
