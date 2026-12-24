<?php

namespace App\Http\Controllers;

use App\Actions\Users\SaveUser;
use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Support\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Show the list of users.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->select(['id', 'name', 'username', 'email', 'role', 'is_active', 'branch_id'])
            ->with('branch:id,name')
            ->withCount('ownedBranches');

        $table = TableQuery::for($users, $request)
            ->searchable('name', 'username', 'email')
            ->sortable(['name', 'username', 'is_active'], default: 'name')
            ->filterable([
                'role' => array_column(UserRole::cases(), 'value'),
                'is_active' => ['0', '1'],
            ]);

        return Inertia::render('users/index', [
            'users' => $table->paginate()->through(fn (User $user): array => $user->only([
                'id', 'name', 'username', 'email', 'role', 'is_active', 'branch_id', 'branch', 'owned_branches_count',
            ])),
            'table' => $table->state(),
            'options' => [
                'branches' => Branch::query()->orderBy('code')->get(['id', 'code', 'name', 'is_active'])
                    ->map(fn (Branch $branch): array => [
                        'id' => $branch->id,
                        'name' => "{$branch->code} - {$branch->name}",
                        'is_active' => $branch->is_active,
                    ]),
            ],
        ]);
    }

    /**
     * Create a user and show the temporary password once.
     */
    public function store(UserRequest $request, SaveUser $saveUser): RedirectResponse
    {
        $user = new User;

        Inertia::flash('temporaryPassword', [
            'password' => $saveUser->handle($user, $request->validated()),
            'username' => $user->username,
        ]);

        return back();
    }

    /**
     * Update a user.
     */
    public function update(UserRequest $request, User $user, SaveUser $saveUser): RedirectResponse
    {
        $saveUser->handle($user, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return back();
    }
}
