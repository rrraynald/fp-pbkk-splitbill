<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSettlementRequest;
use App\Http\Requests\UpdateSettlementRequest;
use App\Http\Resources\SettlementResource;
use App\Models\Group;
use App\Models\Settlement;
use App\Services\BalanceService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SettlementController extends Controller
{
    public function __construct(private BalanceService $balances) {}

    public function index(Group $group)
    {
        $settlements = $group->settlements()->with(['from', 'to'])
            ->orderByDesc('paid_at')->orderByDesc('id')->paginate(10);
        $settlements->getCollection()->each->setRelation('group', $group);

        return SettlementResource::collection($settlements);
    }

    public function store(StoreSettlementRequest $request, Group $group)
    {
        $data = $request->validated();

        $settlement = DB::transaction(function () use ($request, $group, $data) {
            $this->lockGroup($group);
            // Validasi di Form Request terjadi sebelum kunci; cek ulang agar dua request bersamaan tidak sama-sama lolos.
            $this->ensureWithinDebt($data['from_member_id'], $data['to_member_id'], $data['amount']);

            return $group->settlements()->create($data + ['created_by' => $request->user()->id]);
        });

        return (new SettlementResource($settlement->setRelation('group', $group)->load(['from', 'to'])))
            ->response()->setStatusCode(201);
    }

    public function update(UpdateSettlementRequest $request, Group $group, Settlement $settlement): SettlementResource
    {
        abort_if($settlement->involvesRemovedMember(), 409, 'Pelunasan melibatkan anggota yang sudah dihapus.');
        $data = $request->validated();

        DB::transaction(function () use ($group, $settlement, $data) {
            $this->lockGroup($group);
            $this->ensureWithinDebt($settlement->from_member_id, $settlement->to_member_id, $data['amount'], $settlement->refresh());
            $settlement->update($data);
        });

        return new SettlementResource($settlement->setRelation('group', $group)->load(['from', 'to']));
    }

    public function destroy(Group $group, Settlement $settlement): Response
    {
        Gate::authorize('delete', $settlement->setRelation('group', $group));
        abort_if($settlement->involvesRemovedMember(), 409, 'Pelunasan melibatkan anggota yang sudah dihapus.');
        $settlement->delete();

        return response()->noContent();
    }

    /** Serialisasi semua perubahan pelunasan satu grup (kunci baris di dalam transaksi). */
    private function lockGroup(Group $group): void
    {
        Group::whereKey($group->id)->lockForUpdate()->first();
    }

    private function ensureWithinDebt(int $from, int $to, int $amount, ?Settlement $ignore = null): void
    {
        if ($problem = $this->balances->settlementProblem($from, $to, $amount, $ignore)) {
            throw ValidationException::withMessages([$problem[0] => $problem[1]]);
        }
    }
}
