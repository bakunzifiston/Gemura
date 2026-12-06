<?php

namespace App\Http\Controllers\Community;

use App\Enums\FeedPostStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FeedComment;
use App\Models\FeedPost;
use App\Models\UserBookmark;
use App\Services\Community\FeedService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['category' => ['nullable', 'uuid'], 'tag' => ['nullable', 'string', 'max:31', 'regex:/^#?[\p{L}\p{N}_]+$/u'], 'mine' => ['nullable', 'boolean']]);
        $user = $request->user();

        $posts = FeedPost::query()->with('user:id,first_name,last_name')->withExists(['userBookmarks as bookmarked' => fn ($q) => $q->where('user_id', $user->getKey())])
            ->withExists(['feedInteractions as liked' => fn ($q) => $q->where('user_id', $user->getKey())->where('interaction_type', 'like')])
            ->withCount(['feedComments as comments_count' => fn ($q) => $q->where('status', FeedPostStatus::Active->value)])
            ->where('status', FeedPostStatus::Active->value)
            ->when($f['category'] ?? null, fn ($q, $c) => $q->whereExists(fn ($s) => $s->selectRaw('1')->from('feed_post_categories as pc')->whereColumn('pc.post_id', 'feed_posts.id')->where('pc.category_id', $c)))
            ->when($f['tag'] ?? null, fn ($q, $t) => $q->where('hashtags', 'ilike', '%#'.addcslashes(ltrim(mb_strtolower($t), '#'), '%_\\').'%'))
            ->when($f['mine'] ?? false, fn ($q) => $q->where('user_id', $user->getKey()))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('community.feed', ['posts' => $posts, 'categories' => Category::query()->orderBy('name')->get(['id', 'name']), 'filters' => $f]);
    }

    public function store(Request $request, FeedService $feed): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:2000'], 'hashtags' => ['nullable', 'string', 'max:200'], 'location' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'], 'category_ids' => ['nullable', 'array', 'max:5'], 'category_ids.*' => ['uuid'],
        ]);

        $post = $feed->createPost($request->user(), $data['content'] ?? null, $request->file('image'), $data['hashtags'] ?? null, $data['location'] ?? null, $data['category_ids'] ?? []);

        return redirect()->route('feed.show', $post)->with('status', __('community.posted'));
    }

    public function show(Request $request, string $post): View
    {
        $record = $this->visible($request, $post);
        $comments = FeedComment::query()->with('user:id,first_name,last_name')->where('post_id', $record->getKey())->where('status', FeedPostStatus::Active->value)->orderBy('created_at')->get();

        return view('community.post', [
            'post' => $record->load('user:id,first_name,last_name'),
            'tops' => $comments->whereNull('parent_comment_id')->values(),
            'replies' => $comments->whereNotNull('parent_comment_id')->groupBy('parent_comment_id'),
            'bookmarked' => UserBookmark::query()->where('post_id', $record->getKey())->exists(),
            'liked' => $record->feedInteractions()->where('user_id', $request->user()->getKey())->where('interaction_type', 'like')->exists(),
        ]);
    }

    public function update(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $data = $request->validate(['content' => ['required', 'string', 'min:1', 'max:2000']]);
        $feed->updatePost($this->visible($request, $post), $request->user(), $data['content']);

        return redirect()->route('feed.show', $post)->with('status', __('crud.messages.updated'));
    }

    public function destroy(Request $request, string $post, FeedService $feed): RedirectResponse
    {
        $feed->deletePost($this->visible($request, $post), $request->user());

        return redirect()->route('feed.index')->with('status', __('crud.messages.deleted'));
    }

    public function media(Request $request, string $post): StreamedResponse
    {
        $record = $this->visible($request, $post);
        abort_unless(filled($record->media_url) && Storage::disk('local')->exists($record->media_url), 404);

        return Storage::disk('local')->response($record->media_url, null, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300', 'Content-Disposition' => 'inline',
        ]);
    }

    /** Active posts are visible to every signed-in user; the author also sees their own hidden (not deleted) posts. */
    private function visible(Request $request, string $id): FeedPost
    {
        $post = FeedPost::query()->find($id);
        abort_if($post === null || $post->status === FeedPostStatus::Deleted || ($post->status !== FeedPostStatus::Active && $post->user_id !== $request->user()->getKey()), 404);

        return $post;
    }
}
