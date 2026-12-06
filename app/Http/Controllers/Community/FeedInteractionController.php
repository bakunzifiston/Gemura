<?php

namespace App\Http\Controllers\Community;

use App\Enums\FeedPostStatus;
use App\Http\Controllers\Controller;
use App\Models\FeedComment;
use App\Models\FeedPost;
use App\Models\UserBookmark;
use App\Services\Community\FeedService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FeedInteractionController extends Controller
{
    public function like(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $feed->toggleLike($this->post($post), $request->user());

        return back();
    }

    public function share(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $feed->share($this->post($post), $request->user());

        return back()->with('status', __('community.shared'));
    }

    public function bookmark(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $feed->toggleBookmark($this->post($post), $request->user());

        return back();
    }

    public function bookmarks(Request $request): View
    {
        $posts = FeedPost::query()->with('user:id,first_name,last_name')->where('status', FeedPostStatus::Active->value)
            ->whereIn('id', UserBookmark::query()->select('post_id'))->orderByDesc('created_at')->paginate(15);

        return view('community.bookmarks', ['posts' => $posts]);
    }

    public function comment(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $data = $request->validate(['content' => ['required', 'string', 'max:1000'], 'parent_comment_id' => ['nullable', 'uuid']]);
        $feed->comment($this->post($post), $request->user(), $data['content'], $data['parent_comment_id'] ?? null);

        return redirect()->route('feed.show', $post)->with('status', __('community.commented'));
    }

    public function destroyComment(Request $request, string $comment, FeedService $feed): RedirectResponse
    {
        $record = FeedComment::query()->findOrFail($comment);
        $feed->deleteComment($record, $request->user());

        return redirect()->route('feed.show', $record->post_id)->with('status', __('crud.messages.deleted'));
    }

    private function post(string $id): FeedPost
    {
        return FeedPost::query()->where('status', FeedPostStatus::Active->value)->findOrFail($id);
    }
}
