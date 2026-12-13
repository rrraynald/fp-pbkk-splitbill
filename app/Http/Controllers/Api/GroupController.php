<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\BalanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GroupController extends Controller
{
    public function __construct(private BalanceService $balances) {}

    public function index(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $userId = $request->user()->id;

        $groups = Group::whereHas('members', fn ($q) => $q->where('user_id', $userId))
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->withCount('members')->withSum('expenses', 'amount')
            ->orderByDesc('id')->paginate(10)->withQueryString();

        $mine = GroupMember::where('user_id', $userId)->whereIn('group_id', $groups->pluck('id'))->get()->keyBy('group_id');
        $nets = $this->balances->nets($mine->pluck('id'));
        foreach ($groups as $group) {
            $me = $mine[$group->id];
            $group->setRelation('me', $me)->setAttribute('my_net', $nets[$me->id]['net']);
        }

        return GroupResource::collection($groups);
    }

    public function store(StoreGroupRequest $request)
    {
        $group = DB::transaction(function () use ($request) {
            $group = Group::create($request->validated() + ['created_by' => $request->user()->id]);
            $group->members()->create(['user_id' => $request->user()->id, 'name' => $request->user()->name, 'role' => 'owner']);

            return $group;
        });

        return $this->present($group, $request->user())->response()->setStatusCode(201);
    }

    public function show(Request $request, Group $group): GroupResource
    {
        Gate::authorize('view', $group);
        $group->load(['members' => fn ($q) => $q->orderBy('id')]);

        return $this->present($group, $request->user());
    }

    public function update(UpdateGroupRequest $request, Group $group): GroupResource
    {
        $group->update($request->validated());

        return $this->present($group, $request->user());
    }

    public function destroy(Group $group): Response
    {
        Gate::authorize('delete', $group);

        // Cek saldo dan hapus dalam satu transaksi dengan kunci baris agar transaksi baru tidak menyelinap di antaranya.
        // Urutan hapus menghindari bentrok FK RESTRICT ke group_members.
        DB::transaction(function () use ($group) {
            Group::whereKey($group->id)->lockForUpdate()->first();
            $nets = $this->balances->nets($group->members()->pluck('id'));
            abort_if(collect($nets)->contains(fn ($row) => $row['net'] !== 0), 409, 'Grup hanya bisa dihapus jika semua saldo 0.');

            $group->settlements()->delete();
            $group->expenses()->delete();
            $group->members()->withTrashed()->forceDelete();
            $group->delete();
        });

        return response()->noContent();
    }

    private function present(Group $group, User $user): GroupResource
    {
        $group->loadCount('members')->loadSum('expenses', 'amount');
        $me = $group->memberFor($user);
        $group->setRelation('me', $me)->setAttribute('my_net', $this->balances->nets([$me->id])[$me->id]['net']);

        return new GroupResource($group);
    }
}
