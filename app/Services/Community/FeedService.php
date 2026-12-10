<?php

namespace App\Services\Community;

use App\Enums\FeedPostStatus;
use App\Enums\FeedStoryStatus;
use App\Enums\InteractionType;
use App\Models\Category;
use App\Models\FeedComment;
use App\Models\FeedInteraction;
use App\Models\FeedPost;
use App\Models\FeedStory;
use App\Models\User;
use App\Models\UserBookmark;
use App\Services\Audit\AuditLogger;
use App\Services\Media\ImageSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The social feed. Every rule lives here: authorship, visibility, de-duplicated interactions and
 * counters that are recomputed from their source rows (so they cannot drift).
 */
class FeedService
{
    public const MAX_HASHTAGS = 10;

    public const STORY_HOURS = 24;

    public function __construct(private readonly AuditLogger $audit, private readonly ImageSanitizer $images, private readonly Notifier $notifier) {}

    /**
     * @param  list<string>  $categoryIds
     */
    public function createPost(User $user, ?string $content, ?UploadedFile $image, ?string $hashtags, ?string $location, array $categoryIds): FeedPost
    {
        $content = filled($content) ? trim($content) : null;

        if ($content === null && $image === null) {
            $this->fail('content', 'post_empty');
        }

        $ids = array_values(array_unique($categoryIds));

        if ($ids !== [] && Category::query()->whereIn('id', $ids)->count() !== count($ids)) {
            $this->fail('category_ids', 'category_invalid');
        }

        $path = $image ? $this->store($image, "feed/{$user->getKey()}") : null;

        return DB::transaction(function () use ($user, $content, $path, $hashtags, $location, $ids) {
            $post = (new FeedPost)->forceFill([
                'user_id' => $user->getKey(), 'content' => $content, 'media_url' => $path, 'hashtags' => $this->hashtags($hashtags.' '.$content),
                'location' => filled($location) ? trim($location) : null, 'status' => FeedPostStatus::Active, 'created_by' => $user->getKey(), 'updated_by' => $user->getKey(),
            ]);
            $post->save();

            foreach ($ids as $id) {
                DB::table('feed_post_categories')->insert(['id' => (string) Str::uuid(), 'post_id' => $post->getKey(), 'category_id' => $id, 'created_at' => now()]);
            }

            $this->audit->record('feed.post_created', 'feed_posts', (string) $post->getKey(), $user);

            return $post;
        });
    }

    public function updatePost(FeedPost $post, User $user, string $content): FeedPost
    {
        $this->ownActivePost($post, $user);

        // Tags typed in the separate hashtag box are kept; tags that were written in the text go away when the author removes them.
        $boxTags = array_diff(explode(' ', (string) $post->hashtags), explode(' ', (string) $this->hashtags($post->content)));
        $tags = $this->hashtags(implode(' ', $boxTags).' '.trim($content));

        $post->forceFill(['content' => trim($content), 'hashtags' => $tags, 'updated_by' => $user->getKey()])->save();
        $this->audit->record('feed.post_edited', 'feed_posts', (string) $post->getKey(), $user);

        return $post;
    }

    /** Authors delete their own posts (soft: status deleted). */
    public function deletePost(FeedPost $post, User $user): void
    {
        if ($post->user_id !== $user->getKey()) {
            $this->fail('post', 'not_author');
        }

        $this->setStatus($post, FeedPostStatus::Deleted, $user, 'feed.post_deleted');
    }

    /** Moderation: any status, with a written reason in the audit trail. */
    public function moderatePost(FeedPost $post, FeedPostStatus $status, string $reason, User $moderator): void
    {
        if (mb_strlen(trim($reason)) < 3) {
            $this->fail('reason', 'reason_required');
        }

        $this->setStatus($post, $status, $moderator, 'feed.post_moderated', ['reason' => trim($reason), 'to' => $status->value]);
    }

    public function toggleLike(FeedPost $post, User $user): bool
    {
        return DB::transaction(function () use ($post, $user) {
            $locked = $this->lockVisiblePost($post);
            $existing = FeedInteraction::query()->where('post_id', $locked->getKey())->where('user_id', $user->getKey())->where('interaction_type', InteractionType::Like->value);
            $liked = ! $existing->exists();

            $liked ? $this->interact($locked, $user, InteractionType::Like) : $existing->delete();
            $locked->forceFill(['likes_count' => $this->countInteractions($locked, InteractionType::Like)])->save();

            return $liked;
        });
    }

    /** A share is recorded once per user and post. */
    public function share(FeedPost $post, User $user): void
    {
        DB::transaction(function () use ($post, $user) {
            $locked = $this->lockVisiblePost($post);

            if (! FeedInteraction::query()->where('post_id', $locked->getKey())->where('user_id', $user->getKey())->where('interaction_type', InteractionType::Share->value)->exists()) {
                $this->interact($locked, $user, InteractionType::Share);
                $locked->forceFill(['shares_count' => $this->countInteractions($locked, InteractionType::Share)])->save();
            }
        });
    }

    public function toggleBookmark(FeedPost $post, User $user): bool
    {
        return DB::transaction(function () use ($post, $user) {
            $locked = $this->lockVisiblePost($post);
            $existing = UserBookmark::query()->where('post_id', $locked->getKey())->where('user_id', $user->getKey());
            $added = ! $existing->exists();

            if ($added) {
                (new UserBookmark)->forceFill(['user_id' => $user->getKey(), 'post_id' => $locked->getKey()])->save();
            } else {
                $existing->delete();
            }

            $locked->forceFill(['bookmarks_count' => UserBookmark::withoutGlobalScopes()->where('post_id', $locked->getKey())->count()])->save();

            return $added;
        });
    }

    /** One level of replies: a reply targets a top-level comment of the same post. */
    public function comment(FeedPost $post, User $user, string $content, ?string $parentId): FeedComment
    {
        return DB::transaction(function () use ($post, $user, $content, $parentId) {
            $locked = $this->lockVisiblePost($post);
            $content = trim($content);

            if ($content === '') {
                $this->fail('content', 'post_empty');
            }

            if ($parentId !== null) {
                $parent = FeedComment::query()->where('post_id', $locked->getKey())->where('status', FeedPostStatus::Active->value)->find($parentId);

                if ($parent === null || $parent->parent_comment_id !== null) {
                    $this->fail('parent_comment_id', 'reply_target_invalid');
                }
            }

            $comment = (new FeedComment)->forceFill(['post_id' => $locked->getKey(), 'user_id' => $user->getKey(), 'content' => $content, 'parent_comment_id' => $parentId, 'status' => FeedPostStatus::Active]);
            $comment->save();

            if ($locked->user_id !== $user->getKey()) {
                $this->notifier->send($locked->user_id, __('community.notify.comment_title'), __('community.notify.comment_body'));
            }

            return $comment;
        });
    }

    public function deleteComment(FeedComment $comment, User $actor, bool $moderator = false): void
    {
        if (! $moderator && $comment->user_id !== $actor->getKey()) {
            $this->fail('comment', 'not_author');
        }

        $comment->forceFill(['status' => FeedPostStatus::Deleted])->save();
        $this->audit->record($moderator ? 'feed.comment_moderated' : 'feed.comment_deleted', 'feed_comments', (string) $comment->getKey(), $actor);
    }

    public function createStory(User $user, ?string $content, ?UploadedFile $image): FeedStory
    {
        $content = filled($content) ? trim($content) : null;

        if ($content === null && $image === null) {
            $this->fail('content', 'post_empty');
        }

        $path = $image ? $this->store($image, "stories/{$user->getKey()}") : null;
        $story = (new FeedStory)->forceFill([
            'user_id' => $user->getKey(), 'content' => $content, 'media_url' => $path, 'expires_at' => now()->addHours(self::STORY_HOURS),
            'status' => FeedStoryStatus::Active, 'created_by' => $user->getKey(), 'updated_by' => $user->getKey(),
        ]);
        $story->save();
        $this->audit->record('feed.story_created', 'feed_stories', (string) $story->getKey(), $user);

        return $story;
    }

    public function deleteStory(FeedStory $story, User $user): void
    {
        if ($story->user_id !== $user->getKey()) {
            $this->fail('story', 'not_author');
        }

        if ($story->media_url) {
            Storage::disk('local')->delete($story->media_url);
        }

        $story->forceFill(['status' => FeedStoryStatus::Inactive, 'media_url' => null, 'updated_by' => $user->getKey()])->save();
        $this->audit->record('feed.story_deleted', 'feed_stories', (string) $story->getKey(), $user);
    }

    /** Marks stories past their expiry; returns how many. */
    public function expireStories(): int
    {
        return FeedStory::query()->where('status', FeedStoryStatus::Active->value)->where('expires_at', '<=', now())->update(['status' => FeedStoryStatus::Expired->value]);
    }

    /** "#a #b" of the distinct tags found in the text, lower-cased, at most MAX_HASHTAGS. */
    public function hashtags(?string $text): ?string
    {
        preg_match_all('/#([\p{L}\p{N}_]{1,30})/u', (string) $text, $m);
        $tags = array_slice(array_values(array_unique(array_map(fn ($t) => '#'.mb_strtolower($t), $m[1]))), 0, self::MAX_HASHTAGS);

        return $tags === [] ? null : implode(' ', $tags);
    }

    // ------------------------------------------------------------------ internals

    private function setStatus(FeedPost $post, FeedPostStatus $status, User $actor, string $audit, array $context = []): void
    {
        $post->forceFill(['status' => $status, 'updated_by' => $actor->getKey()])->save();
        $this->audit->record($audit, 'feed_posts', (string) $post->getKey(), $actor, $context);
    }

    private function ownActivePost(FeedPost $post, User $user): void
    {
        if ($post->user_id !== $user->getKey()) {
            $this->fail('post', 'not_author');
        }

        if ($post->status !== FeedPostStatus::Active) {
            $this->fail('post', 'post_unavailable');
        }
    }

    private function lockVisiblePost(FeedPost $post): FeedPost
    {
        DB::table('feed_posts')->where('id', $post->getKey())->lockForUpdate()->first();
        $locked = FeedPost::query()->find($post->getKey());

        if ($locked === null || $locked->status !== FeedPostStatus::Active) {
            $this->fail('post', 'post_unavailable');
        }

        return $locked;
    }

    private function interact(FeedPost $post, User $user, InteractionType $type): void
    {
        (new FeedInteraction)->forceFill(['user_id' => $user->getKey(), 'post_id' => $post->getKey(), 'interaction_type' => $type])->save();
    }

    private function countInteractions(FeedPost $post, InteractionType $type): int
    {
        return FeedInteraction::query()->where('post_id', $post->getKey())->where('interaction_type', $type->value)->count();
    }

    private function store(UploadedFile $file, string $dir): string
    {
        $path = $dir.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $this->images->toJpeg((string) $file->getRealPath(), 'image'));

        return $path;
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
