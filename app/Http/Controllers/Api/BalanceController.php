<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\BalanceService;

class BalanceController extends Controller
{
    public function __invoke(Group $group, BalanceService $balances)
    {
        return ['data' => $balances->summary($group)];
    }
}
