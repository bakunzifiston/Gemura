<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\UserPoint;
use App\Models\UserReferral;
use App\Models\UserReward;
use App\Services\Community\RewardsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RewardsController extends Controller
{
    public function index(Request $request, RewardsService $rewards): View
    {
        return view('community.rewards', [
            'balance' => $rewards->balance($request->user()->getKey()),
            'points' => UserPoint::query()->orderByDesc('created_at')->limit(50)->get(),
            'rewards' => UserReward::query()->orderByDesc('created_at')->limit(50)->get(),
            'referrals' => UserReferral::query()->with(['referrer:id,first_name,last_name', 'referred:id,first_name,last_name'])->orderByDesc('created_at')->limit(50)->get(),
            'me' => $request->user()->getKey(),
        ]);
    }
}
