<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Support\UserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController
{
    public function __construct(private readonly UserManager $manager) {}

    public function index(): View
    {
        return view('users', [
            'users' => User::with('socialAccounts')->orderBy('name')->paginate(50),
            'roles' => Role::cases(),
        ]);
    }

    public function role(Request $request, User $user): RedirectResponse
    {
        $request->validate(['role' => ['required', Rule::enum(Role::class)]]);
        $this->manager->changeRole($user, Role::from($request->input('role')));

        return $this->saved();
    }

    public function activate(User $user): RedirectResponse
    {
        $this->manager->activate($user);

        return $this->saved();
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->manager->deactivate($user);

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        return redirect()->back(fallback: route('users.index'))->with('success', __('The user was updated.'));
    }
}
