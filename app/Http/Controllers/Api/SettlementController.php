<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSettlementRequest;
use App\Http\Resources\SettlementResource;
use App\Models\Group;
use App\Models\Settlement;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SettlementController extends Controller
{
    public function index(Group $group)
    {
        $settlements = $group->settlements()->with(['from', 'to'])
            ->orderByDesc('paid_at')->orderByDesc('id')->paginate(10);
        $settlements->getCollection()->each->setRelation('group', $group);

        return SettlementResource::collection($settlements);
    }

    public function store(StoreSettlementRequest $request, Group $group)
    {
        $settlement = $group->settlements()->create($request->validated() + ['created_by' => $request->user()->id]);

        return (new SettlementResource($settlement->setRelation('group', $group)->load(['from', 'to'])))
            ->response()->setStatusCode(201);
    }

    public function destroy(Group $group, Settlement $settlement): Response
    {
        Gate::authorize('delete', $settlement->setRelation('group', $group));
        abort_if($settlement->involvesRemovedMember(), 409, 'Pelunasan melibatkan anggota yang sudah dihapus.');
        $settlement->delete();

        return response()->noContent();
    }
}
