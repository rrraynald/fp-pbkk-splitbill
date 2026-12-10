<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Expense;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', 'in:admin,user'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $users = User::withCount('memberships')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when(isset($filters['is_active']), fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->orderBy('name')->paginate(10)->withQueryString();

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request)
    {
        return (new UserResource(User::create($request->validated())))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = array_filter($request->validated(), fn ($value, $key) => $key !== 'password' || filled($value), ARRAY_FILTER_USE_BOTH);
        $self = $request->user()->is($user);
        abort_if($self && (! $data['is_active'] || $data['role'] !== UserRole::Admin->value), 409, 'Anda tidak bisa menonaktifkan atau menurunkan role akun sendiri.');
        DB::transaction(fn () => $user->update($data)); // nama ikut disalin ke group_members

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_if($request->user()->is($user), 409, 'Anda tidak bisa menghapus akun sendiri.');
        $hasHistory = GroupMember::withTrashed()->where('user_id', $user->id)->exists()
            || Group::where('created_by', $user->id)->exists()
            || Expense::where('created_by', $user->id)->exists()
            || Settlement::where('created_by', $user->id)->exists();
        abort_if($hasHistory, 409, 'User punya keanggotaan atau transaksi, nonaktifkan saja.');
        $user->delete();

        return response()->noContent();
    }
}
