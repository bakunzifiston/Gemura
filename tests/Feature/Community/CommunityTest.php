<?php

namespace Tests\Feature\Community;

use App\Models\AuditLog;
use App\Models\FeedComment;
use App\Models\FeedInteraction;
use App\Models\FeedPost;
use App\Models\FeedStory;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserBookmark;
use App\Models\UserPoint;
use App\Models\UserReferral;
use App\Models\UserReward;
use App\Services\Community\FeedService;
use App\Services\Community\RewardsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->alice = $this->makeUser(['first_name' => 'Alice', 'last_name' => 'Mukamana']);
        $this->bob = $this->makeUser(['first_name' => 'Bob', 'last_name' => 'Habimana']);
    }

    private function publish(User $user, array $data = ['content' => 'Milk prices are up #dairy #Milk'])
    {
        return $this->actingAs($user)->post('/community/posts', $data);
    }

    private function makePost(?User $author = null, string $status = 'active'): FeedPost
    {
        return $this->unscoped(fn () => FeedPost::create(['user_id' => ($author ?? $this->alice)->id, 'content' => 'Hello', 'status' => $status]));
    }

    private function png(): UploadedFile
    {
        $im = imagecreatetruecolor(30, 20);
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($im, $path);

        return new UploadedFile($path, 'a.png', 'image/png', null, true);
    }

    // ------------------------------------------------------------------ posts

    public function test_a_user_without_an_account_can_post_and_hashtags_are_normalised(): void
    {
        $this->publish($this->alice)->assertSessionHasNoErrors();
        $p = FeedPost::query()->sole();

        $this->assertSame([$this->alice->id, 'active', '#dairy #milk'], [$p->user_id, $p->status->value, $p->hashtags]);
        $this->actingAs($this->bob)->get('/community')->assertOk()->assertSee('Milk prices are up')->assertSee('Alice M.')->assertDontSee('Mukamana');
        $this->actingAs($this->bob)->get('/community?tag=dairy')->assertSee('Milk prices');
        $this->actingAs($this->bob)->get('/community?tag=other')->assertDontSee('Milk prices');
        $this->actingAs($this->bob)->get('/community?tag=%25')->assertSessionHasErrors('tag');
    }

    public function test_post_validation(): void
    {
        $this->publish($this->alice, [])->assertSessionHasErrors('content');
        $this->publish($this->alice, ['content' => str_repeat('a', 2001)])->assertSessionHasErrors('content');
        $this->publish($this->alice, ['content' => 'x', 'category_ids' => [(string) Str::uuid()]])->assertSessionHasErrors('category_ids');
        $this->publish($this->alice, ['content' => 'x', 'image' => UploadedFile::fake()->create('s.php', 3, 'text/x-php')])->assertSessionHasErrors('image');
        $this->assertSame(0, FeedPost::query()->count());
    }

    public function test_community_requires_sign_in(): void
    {
        $this->post('/community/posts', ['content' => 'x'])->assertRedirect('/login');
        $this->get('/community')->assertRedirect('/login');
        $this->get('/notifications')->assertRedirect('/login');
    }

    public function test_content_is_escaped(): void
    {
        $this->publish($this->alice, ['content' => '<script>alert(1)</script>'])->assertSessionHasNoErrors();
        $this->actingAs($this->bob)->get('/community')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_images_are_reencoded_and_served_to_signed_in_users_only_while_the_post_is_active(): void
    {
        $this->publish($this->alice, ['content' => 'pic', 'image' => $this->png()])->assertSessionHasNoErrors();
        $p = FeedPost::query()->sole();

        $this->assertStringStartsWith("feed/{$this->alice->id}/", $p->media_url);
        $this->assertStringStartsWith("\xFF\xD8\xFF", Storage::disk('local')->get($p->media_url));
        $this->actingAs($this->bob)->get("/community/posts/{$p->id}/media")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        auth()->logout();
        $this->get("/community/posts/{$p->id}/media")->assertRedirect('/login');

        $this->unscoped(fn () => $p->forceFill(['status' => 'inactive'])->save());
        $this->actingAs($this->bob)->get("/community/posts/{$p->id}/media")->assertNotFound();
    }

    public function test_only_the_author_edits_or_deletes_and_deletion_is_soft(): void
    {
        $p = $this->makePost();

        $this->actingAs($this->bob)->put("/community/posts/{$p->id}", ['content' => 'hacked'])->assertSessionHasErrors('post');
        $this->actingAs($this->bob)->delete("/community/posts/{$p->id}")->assertSessionHasErrors('post');
        $this->assertSame('Hello', $p->fresh()->content);

        $this->actingAs($this->alice)->put("/community/posts/{$p->id}", ['content' => 'Edited #x'])->assertSessionHasNoErrors();
        $this->assertSame(['Edited #x', '#x'], [$p->fresh()->content, $p->fresh()->hashtags]);
        $this->actingAs($this->alice)->delete("/community/posts/{$p->id}")->assertSessionHasNoErrors();
        $this->assertSame('deleted', $p->fresh()->status->value);
        $this->actingAs($this->alice)->get("/community/posts/{$p->id}")->assertNotFound();
    }

    public function test_hidden_posts_are_visible_to_their_author_only(): void
    {
        $p = $this->makePost(null, 'inactive');

        $this->actingAs($this->bob)->get("/community/posts/{$p->id}")->assertNotFound();
        $this->actingAs($this->bob)->get('/community')->assertDontSee('Hello');
        $this->actingAs($this->alice)->get("/community/posts/{$p->id}")->assertOk();
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/like")->assertNotFound();
    }

    // ------------------------------------------------------------------ interactions

    public function test_likes_toggle_once_per_user_and_counters_follow_the_rows(): void
    {
        $p = $this->makePost();

        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/like");
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/like");
        $this->assertSame(0, $p->fresh()->likes_count, 'second click unlikes');
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/like");
        $this->actingAs($this->alice)->post("/community/posts/{$p->id}/like");
        $this->assertSame([2, 2], [$p->fresh()->likes_count, FeedInteraction::query()->where('post_id', $p->id)->where('interaction_type', 'like')->count()]);
    }

    public function test_a_share_counts_once_per_user(): void
    {
        $p = $this->makePost();
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/share");
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/share");
        $this->assertSame(1, $p->fresh()->shares_count);
    }

    public function test_bookmarks_toggle_are_private_and_counted(): void
    {
        $p = $this->makePost();
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/bookmark");
        $this->actingAs($this->alice)->post("/community/posts/{$p->id}/bookmark");
        $this->assertSame(2, $p->fresh()->bookmarks_count);
        $this->actingAs($this->alice)->post("/community/posts/{$p->id}/bookmark");
        $this->assertSame(1, $p->fresh()->bookmarks_count);

        $this->actingAs($this->bob)->get('/community/bookmarks')->assertSee('Hello');
        $this->actingAs($this->alice)->get('/community/bookmarks')->assertDontSee('Hello');
        $this->assertSame(0, UserBookmark::query()->count(), 'no authenticated context here = no personal rows');
    }

    public function test_comments_replies_and_notifications(): void
    {
        $p = $this->makePost();
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/comments", ['content' => 'Nice'])->assertSessionHasNoErrors();
        $top = FeedComment::query()->sole();

        $this->actingAs($this->alice)->post("/community/posts/{$p->id}/comments", ['content' => 'Thanks', 'parent_comment_id' => $top->id])->assertSessionHasNoErrors();
        $reply = FeedComment::query()->whereNotNull('parent_comment_id')->sole();
        $this->actingAs($this->alice)->post("/community/posts/{$p->id}/comments", ['content' => 'Deep', 'parent_comment_id' => $reply->id])->assertSessionHasErrors('parent_comment_id');
        $other = $this->makePost($this->bob);
        $this->actingAs($this->alice)->post("/community/posts/{$other->id}/comments", ['content' => 'x', 'parent_comment_id' => $top->id])->assertSessionHasErrors('parent_comment_id');
        $this->actingAs($this->alice)->post("/community/posts/{$p->id}/comments", ['content' => '   '])->assertSessionHasErrors('content');

        $this->actingAs($this->bob)->get("/community/posts/{$p->id}")->assertOk()->assertSee('Nice')->assertSee('Thanks');
        $this->actingAs($this->alice)->get('/notifications')->assertSee('New comment');
        $this->actingAs($this->bob)->get('/notifications')->assertDontSee('New comment'); // own comment, and Alice's reply notified nobody
    }

    public function test_comment_deletion_rules(): void
    {
        $p = $this->makePost();
        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/comments", ['content' => 'Mine']);
        $c = FeedComment::query()->sole();

        $this->actingAs($this->alice)->delete("/community/comments/{$c->id}")->assertSessionHasErrors('comment'); // even the post owner cannot
        $this->actingAs($this->bob)->delete("/community/comments/{$c->id}")->assertSessionHasNoErrors();
        $this->assertSame('deleted', $c->fresh()->status->value);
        $this->actingAs($this->alice)->get("/community/posts/{$p->id}")->assertDontSee('Mine');
    }

    // ------------------------------------------------------------------ stories

    public function test_stories_expire_and_only_their_author_removes_them(): void
    {
        $this->actingAs($this->alice)->post('/community/stories', ['content' => 'Morning milking'])->assertSessionHasNoErrors();
        $story = FeedStory::query()->sole();
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $story->expires_at->timestamp, 5);

        $this->actingAs($this->bob)->get('/community/stories')->assertSee('Morning milking');
        $this->actingAs($this->bob)->delete("/community/stories/{$story->id}")->assertSessionHasErrors('story');

        $this->unscoped(fn () => $story->forceFill(['expires_at' => now()->subMinute()])->save());
        $this->actingAs($this->bob)->get('/community/stories')->assertDontSee('Morning milking');
        Artisan::call('gemura:stories:expire');
        $this->assertSame('expired', $story->fresh()->status->value);
        $this->actingAs($this->alice)->post('/community/stories', [])->assertSessionHasErrors('content');
    }

    // ------------------------------------------------------------------ notifications

    private function notify(User $user, string $title = 'Hi'): Notification
    {
        return $this->unscoped(fn () => Notification::create(['user_id' => $user->id, 'title' => $title, 'message' => 'msg', 'type' => 'info', 'status' => 'unread']));
    }

    public function test_notifications_are_strictly_personal(): void
    {
        $mine = $this->notify($this->alice, 'For Alice');
        $theirs = $this->notify($this->bob, 'For Bob');

        $this->actingAs($this->alice)->get('/notifications')->assertSee('For Alice')->assertDontSee('For Bob');
        $this->actingAs($this->alice)->post("/notifications/{$theirs->id}/read")->assertNotFound();
        $this->actingAs($this->alice)->post("/notifications/{$theirs->id}/archive")->assertNotFound();
        $this->assertSame('unread', $this->unscoped(fn () => $theirs->fresh()->status->value));

        $this->actingAs($this->alice)->post("/notifications/{$mine->id}/read")->assertSessionHasNoErrors();
        $this->assertSame('read', $this->unscoped(fn () => $mine->fresh()->status->value));
        $this->assertNotNull($this->unscoped(fn () => $mine->fresh()->read_at));
        $this->actingAs($this->alice)->post("/notifications/{$mine->id}/archive");
        $this->actingAs($this->alice)->get('/notifications')->assertDontSee('For Alice');
        $this->actingAs($this->alice)->get('/notifications?show=archived')->assertSee('For Alice');
    }

    public function test_mark_all_read_touches_only_my_notifications(): void
    {
        $this->notify($this->alice);
        $this->notify($this->alice);
        $theirs = $this->notify($this->bob);

        $this->actingAs($this->alice)->post('/notifications/read-all');
        $this->assertSame(0, $this->unscoped(fn () => Notification::query()->where('user_id', $this->alice->id)->where('status', 'unread')->count()));
        $this->assertSame('unread', $this->unscoped(fn () => $theirs->fresh()->status->value));
    }

    public function test_the_low_stock_command_notifies_inventory_members_once(): void
    {
        [$shop, $owner] = $this->dairyParty('Agro Shop', ['view_inventory', 'manage_inventory']);
        [$other, $otherUser] = $this->dairyParty('Rival', ['view_inventory']);
        $this->unscoped(fn () => Product::create(['account_id' => $shop->id, 'name' => 'Feed', 'price' => '10', 'stock_quantity' => 2, 'min_stock_level' => 5, 'status' => 'active']));
        $this->unscoped(fn () => Product::create(['account_id' => $shop->id, 'name' => 'Plenty', 'price' => '10', 'stock_quantity' => 50, 'min_stock_level' => 5, 'status' => 'active']));

        Artisan::call('gemura:inventory:low-stock');
        Artisan::call('gemura:inventory:low-stock');

        $this->assertSame(1, $this->unscoped(fn () => Notification::query()->where('user_id', $owner->id)->count()), 'once, while unread');
        $this->assertSame(0, $this->unscoped(fn () => Notification::query()->where('user_id', $otherUser->id)->count()));
        $this->actingAs($owner)->get('/notifications')->assertSee('Feed')->assertDontSee('Plenty');
    }

    public function test_order_events_notify_the_other_party(): void
    {
        [$shop, $seller] = $this->dairyParty('Agro Shop', ['view_inventory', 'manage_inventory', 'orders.view', 'orders.edit', 'orders.create']);
        [$farm, $buyer] = $this->dairyParty('Farmer', ['orders.view', 'orders.create']);
        $p = $this->unscoped(fn () => Product::create(['account_id' => $shop->id, 'name' => 'Feed', 'price' => '10', 'stock_quantity' => 9, 'status' => 'active', 'is_listed_in_marketplace' => true]));

        $this->inAccount($buyer, $farm)->post('/marketplace/orders', ['product_id' => $p->id, 'quantity' => 1, 'shipping_address' => 'KG 11 Ave']);
        $this->assertSame(1, $this->unscoped(fn () => Notification::query()->where('user_id', $seller->id)->count()));
        $this->assertSame(0, $this->unscoped(fn () => Notification::query()->where('user_id', $buyer->id)->count()));

        $order = $this->unscoped(fn () => Order::query()->sole());
        $this->inAccount($seller, $shop)->post("/orders/{$order->id}/transition", ['to' => 'accept']);
        $this->assertSame(1, $this->unscoped(fn () => Notification::query()->where('user_id', $buyer->id)->count()));
    }

    // ------------------------------------------------------------------ rewards & moderation

    private function moderator(): User
    {
        return $this->platformUser(['platform.community.moderate']);
    }

    public function test_moderation_requires_the_platform_permission(): void
    {
        $p = $this->makePost();
        $this->actingAs($this->bob)->get('/platform/community')->assertForbidden();
        $this->actingAs($this->bob)->post("/platform/community/posts/{$p->id}/moderate", ['status' => 'deleted', 'reason' => 'spam'])->assertForbidden();
        $this->actingAs($this->bob)->post('/platform/community/points', ['email' => $this->alice->email, 'points' => 5, 'reason' => 'x'])->assertForbidden();
        $this->actingAs($this->platformUser(['platform.reference_data.manage']))->get('/platform/community')->assertForbidden();
        $this->assertSame('active', $p->fresh()->status->value);
    }

    public function test_a_moderator_hides_content_with_a_reason_and_it_disappears_for_everyone(): void
    {
        $p = $this->makePost();
        $mod = $this->moderator();

        $this->actingAs($mod)->get('/platform/community')->assertOk()->assertSee('Hello');
        $this->actingAs($mod)->post("/platform/community/posts/{$p->id}/moderate", ['status' => 'inactive', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($mod)->post("/platform/community/posts/{$p->id}/moderate", ['status' => 'inactive', 'reason' => 'Misleading prices'])->assertSessionHasNoErrors();

        $this->assertSame('inactive', $p->fresh()->status->value);
        $log = AuditLog::query()->where('action', 'feed.post_moderated')->sole();
        $this->assertSame('Misleading prices', $log->changes['reason'] ?? null);
        $this->actingAs($this->bob)->get('/community')->assertDontSee('Hello');

        $this->actingAs($this->bob)->post("/community/posts/{$p->id}/comments", ['content' => 'x'])->assertNotFound();
    }

    public function test_points_are_signed_never_negative_and_visible_only_to_their_owner(): void
    {
        $mod = $this->moderator();
        $award = fn (int $n, string $reason = 'Quality milk') => $this->actingAs($mod)->post('/platform/community/points', ['email' => $this->alice->email, 'points' => $n, 'reason' => $reason]);

        $award(50)->assertSessionHasNoErrors();
        $award(-20)->assertSessionHasNoErrors();
        $award(-31)->assertSessionHasErrors('points');
        $award(0)->assertSessionHasErrors('points');
        $award(5, '')->assertSessionHasErrors('reason');
        $this->actingAs($mod)->post('/platform/community/points', ['email' => 'nobody@example.test', 'points' => 5, 'reason' => 'x'])->assertSessionHasErrors('email');

        $this->assertSame(30, (int) $this->unscoped(fn () => UserPoint::query()->where('user_id', $this->alice->id)->sum('points')));
        $this->actingAs($this->alice)->get('/rewards')->assertOk()->assertSee('Quality milk')->assertSee('30');
        $this->actingAs($this->bob)->get('/rewards')->assertDontSee('Quality milk');
        $this->assertSame(2, AuditLog::query()->where('action', 'rewards.points_recorded')->count());
        $this->actingAs($this->alice)->get('/notifications')->assertSee('Points update');
    }

    public function test_rewards_and_referrals(): void
    {
        $mod = $this->moderator();

        $this->actingAs($mod)->post('/platform/community/rewards', ['email' => $this->alice->email, 'reward_type' => 'bonus', 'amount' => '1500.50'])->assertSessionHasNoErrors();
        $this->actingAs($mod)->post('/platform/community/rewards', ['email' => $this->alice->email, 'reward_type' => 'bonus'])->assertSessionHasErrors('reward_type');
        $this->assertSame('1500.50', $this->unscoped(fn () => UserReward::query()->sole()->amount));

        $this->actingAs($mod)->post('/platform/community/referrals', ['referrer_email' => $this->alice->email, 'referred_email' => $this->alice->email])->assertSessionHasErrors('referred_id');
        $this->actingAs($mod)->post('/platform/community/referrals', ['referrer_email' => $this->alice->email, 'referred_email' => $this->bob->email])->assertSessionHasNoErrors();
        $this->actingAs($mod)->post('/platform/community/referrals', ['referrer_email' => $mod->email, 'referred_email' => $this->bob->email])->assertSessionHasErrors('referred_id');
        $this->assertSame(1, $this->unscoped(fn () => UserReferral::query()->count()));

        $this->actingAs($this->alice)->get('/rewards')->assertSee('bonus')->assertSee('You referred');
        $this->actingAs($this->bob)->get('/rewards')->assertSee('You were referred by')->assertDontSee('bonus');
    }

    public function test_pages_render_in_kinyarwanda_for_a_user_without_an_account(): void
    {
        $this->makePost();
        foreach (['/community', '/community/stories', '/community/bookmarks', '/notifications', '/rewards'] as $url) {
            $this->actingAs($this->alice)->withSession(['locale' => 'rw'])->get($url)->assertOk();
        }
    }

    public function test_editing_a_post_keeps_the_tags_typed_in_the_hashtag_box_and_drops_tags_removed_from_the_text(): void
    {
        $author = $this->makeUser();
        $feed = app(FeedService::class);
        $post = $feed->createPost($author, 'Fresh milk #price today', null, '#maize #dairy', null, []);
        $this->assertSame('#maize #dairy #price', $post->hashtags);

        $feed->updatePost($post->fresh(), $author, 'Fresh milk #market today');
        $this->assertSame('#maize #dairy #market', $post->fresh()->hashtags, 'box tags stay, the removed text tag goes, the new one is added');

        $feed->updatePost($post->fresh(), $author, 'No tags in the text now');
        $this->assertSame('#maize #dairy', $post->fresh()->hashtags);
    }

    public function test_a_referral_cannot_loop_back_and_a_reward_must_be_worth_something(): void
    {
        $staff = $this->platformUser(['platform.community.moderate']);
        $rewards = app(RewardsService::class);
        [$a, $b, $c] = [$this->makeUser(), $this->makeUser(), $this->makeUser()];

        $rewards->recordReferral($a, $b, $staff);
        $rewards->recordReferral($b, $c, $staff);

        foreach ([[$b, $a], [$c, $a], [$c, $b]] as [$referrer, $referred]) {
            try {
                $rewards->recordReferral($referrer, $referred, $staff);
                $this->fail('a referral loop must be refused');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('referred_id', $e->errors());
            }
        }

        $this->assertSame(2, UserReferral::withoutGlobalScopes()->count());

        foreach ([[null, null], ['0', null], ['0.00', 0], [null, 0]] as [$amount, $points]) {
            try {
                $rewards->grantReward($a, 'gift', $amount, $points, null, $staff);
                $this->fail('an empty reward must be refused');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('reward_type', $e->errors());
            }
        }

        $rewards->grantReward($a, 'gift', '10.00', null, null, $staff);
        $rewards->grantReward($a, 'bonus', null, 50, null, $staff);
        $this->assertSame(2, UserReward::withoutGlobalScopes()->count());
    }
}
