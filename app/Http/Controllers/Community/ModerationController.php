<?php

namespace App\Http\Controllers\Community;

use App\Enums\FeedPostStatus;
use App\Http\Controllers\Controller;
use App\Models\FeedComment;
use App\Models\FeedPost;
use App\Models\User;
use App\Services\Community\FeedService;
use App\Services\Community\RewardsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Platform staff only (route middleware can:platform.community.moderate). */
class ModerationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::enum(FeedPostStatus::class)]])['status'] ?? null;

        return view('community.moderation', [
            'posts' => FeedPost::query()->with('user:id,first_name,last_name')->when($status, fn ($q, $s) => $q->where('status', $s))->orderByDesc('created_at')->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function post(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(FeedPostStatus::class)], 'reason' => ['required', 'string', 'min:3', 'max:255']]);
        $feed->moderatePost(FeedPost::query()->findOrFail($post), FeedPostStatus::from($data['status']), $data['reason'], $request->user());

        return back()->with('status', __('crud.messages.updated'));
    }

    public function comment(Request $request, string $comment, FeedService $feed): RedirectResponse
    {
        $feed->deleteComment(FeedComment::query()->findOrFail($comment), $request->user(), true);

        return back()->with('status', __('crud.messages.deleted'));
    }

    public function points(Request $request, RewardsService $rewards): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'points' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:255']]);
        $rewards->award($this->user($data['email']), (int) $data['points'], $data['reason'], $request->user());

        return back()->with('status', __('crud.messages.created'));
    }

    public function reward(Request $request, RewardsService $rewards): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'reward_type' => ['required', 'string', 'max:50'], 'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'], 'points' => ['nullable', 'integer', 'min:0', 'max:100000'], 'description' => ['nullable', 'string', 'max:255']]);
        $rewards->grantReward($this->user($data['email']), $data['reward_type'], isset($data['amount']) ? (string) $data['amount'] : null, isset($data['points']) ? (int) $data['points'] : null, $data['description'] ?? null, $request->user());

        return back()->with('status', __('crud.messages.created'));
    }

    public function referral(Request $request, RewardsService $rewards): RedirectResponse
    {
        $data = $request->validate(['referrer_email' => ['required', 'email'], 'referred_email' => ['required', 'email']]);
        $rewards->recordReferral($this->user($data['referrer_email'], 'referrer_email'), $this->user($data['referred_email'], 'referred_email'), $request->user());

        return back()->with('status', __('crud.messages.created'));
    }

    private function user(string $email, string $field = 'email'): User
    {
        return User::query()->where('email', $email)->first() ?? throw ValidationException::withMessages([$field => __('community.user_not_found')]);
    }
}
