<?php

namespace App\Http\Controllers\Community;

use App\Enums\FeedStoryStatus;
use App\Http\Controllers\Controller;
use App\Models\FeedStory;
use App\Services\Community\FeedService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoryController extends Controller
{
    public function index(): View
    {
        return view('community.stories', ['stories' => $this->live()->with('user:id,first_name,last_name')->orderByDesc('created_at')->limit(50)->get()]);
    }

    public function store(Request $request, FeedService $feed): RedirectResponse
    {
        $data = $request->validate(['content' => ['nullable', 'string', 'max:300'], 'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $feed->createStory($request->user(), $data['content'] ?? null, $request->file('image'));

        return redirect()->route('stories.index')->with('status', __('community.story_posted'));
    }

    public function destroy(Request $request, string $story, FeedService $feed): RedirectResponse
    {
        $feed->deleteStory($this->live()->findOrFail($story), $request->user());

        return redirect()->route('stories.index')->with('status', __('crud.messages.deleted'));
    }

    public function media(string $story): StreamedResponse
    {
        $record = $this->live()->findOrFail($story);
        abort_unless(filled($record->media_url) && Storage::disk('local')->exists($record->media_url), 404);

        return Storage::disk('local')->response($record->media_url, null, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300', 'Content-Disposition' => 'inline',
        ]);
    }

    /** @return \Illuminate\Database\Eloquent\Builder<FeedStory> */
    private function live()
    {
        return FeedStory::query()->where('status', FeedStoryStatus::Active->value)->where('expires_at', '>', now());
    }
}
