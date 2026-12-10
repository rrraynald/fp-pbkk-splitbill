<?php

namespace App\Http\Controllers\Api;

use App\Enums\MemberRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\BalanceService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MemberController extends Controller
{
    public function __construct(private BalanceService $balances) {}

    public function index(Group $group)
    {
        return MemberResource::collection($this->withNet($group->members()->with('user:id,email')->orderBy('id')->get()));
    }

    public function store(StoreMemberRequest $request, Group $group)
    {
        if ($request->filled('email')) {
            $user = User::where('email', $request->validated('email'))->firstOrFail();
            // Email yang pernah dihapus dari grup me-restore anggota lama beserta riwayatnya.
            $member = $group->members()->onlyTrashed()->where('user_id', $user->id)->first();
            $member?->restore();
            $member ??= $group->members()->create(['user_id' => $user->id, 'name' => $user->name]);
        } else {
            $member = $group->members()->create(['name' => $request->validated('name')]);
        }

        return $this->respond($member)->response()->setStatusCode(201);
    }

    public function update(UpdateMemberRequest $request, Group $group, GroupMember $member): MemberResource
    {
        $member->update($request->validated());

        return $this->respond($member);
    }

    public function destroy(Group $group, GroupMember $member): Response
    {
        Gate::authorize('update', $group);
        abort_if($member->role === MemberRole::Owner, 409, 'Owner tidak bisa dihapus.');
        abort_if($this->balances->nets([$member->id])[$member->id]['net'] !== 0, 409, 'Saldo anggota belum lunas.');
        $member->delete();

        return response()->noContent();
    }

    private function respond(GroupMember $member): MemberResource
    {
        return new MemberResource($this->withNet(collect([$member->load('user:id,email')]))->first());
    }

    private function withNet($members)
    {
        $nets = $this->balances->nets($members->pluck('id'));

        return $members->each(fn (GroupMember $m) => $m->setAttribute('net', $nets[$m->id]['net']));
    }
}
