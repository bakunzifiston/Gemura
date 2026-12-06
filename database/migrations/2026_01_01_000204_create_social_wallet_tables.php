<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: social_wallet. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('account_id');
            $table->text('code')->nullable();
            $table->rawColumn('type', 'public."WalletType"')->default(DB::raw('\'regular\'::public."WalletType"'));
            $table->boolean('is_joint')->default(false);
            $table->decimal('balance', 15, 2)->default(DB::raw('0'));
            $table->text('currency')->default(DB::raw('\'RWF\'::text'));
            $table->rawColumn('status', 'public."WalletStatus"')->default(DB::raw('\'active\'::public."WalletStatus"'));
            $table->boolean('is_default')->default(false);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->primary('id');
            $table->index('account_id', 'wallets_account_id_idx');
            $table->index('code', 'wallets_code_idx');
            $table->index('is_default', 'wallets_is_default_idx');
            $table->index('status', 'wallets_status_idx');
        });
        DB::statement('CREATE UNIQUE INDEX wallets_code_key ON public.wallets USING btree (code)');
        DB::statement('CREATE UNIQUE INDEX wallets_legacy_id_key ON public.wallets USING btree (legacy_id)');

        Schema::create('feed_posts', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->text('content')->nullable();
            $table->text('media_url')->nullable();
            $table->text('hashtags')->nullable();
            $table->text('location')->nullable();
            $table->integer('likes_count')->default(0);
            $table->integer('shares_count')->default(0);
            $table->integer('bookmarks_count')->default(0);
            $table->rawColumn('status', 'public."FeedPostStatus"')->default(DB::raw('\'active\'::public."FeedPostStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->primary('id');
            $table->index('created_at', 'feed_posts_created_at_idx');
            $table->index('status', 'feed_posts_status_idx');
            $table->index('user_id', 'feed_posts_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX feed_posts_legacy_id_key ON public.feed_posts USING btree (legacy_id)');

        Schema::create('feed_stories', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->text('media_url')->nullable();
            $table->text('content')->nullable();
            $table->timestamp('expires_at', 3);
            $table->integer('views_count')->default(0);
            $table->rawColumn('status', 'public."FeedStoryStatus"')->default(DB::raw('\'active\'::public."FeedStoryStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->primary('id');
            $table->index('created_at', 'feed_stories_created_at_idx');
            $table->index('expires_at', 'feed_stories_expires_at_idx');
            $table->index('status', 'feed_stories_status_idx');
            $table->index('user_id', 'feed_stories_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX feed_stories_legacy_id_key ON public.feed_stories USING btree (legacy_id)');

        Schema::create('feed_comments', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('post_id');
            $table->uuid('user_id');
            $table->text('content');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->integer('likes_count')->default(0);
            $table->uuid('parent_comment_id')->nullable();
            $table->rawColumn('status', 'public."FeedPostStatus"')->default(DB::raw('\'active\'::public."FeedPostStatus"'));
            $table->primary('id');
            $table->index('created_at', 'feed_comments_created_at_idx');
            $table->index('parent_comment_id', 'feed_comments_parent_comment_id_idx');
            $table->index('post_id', 'feed_comments_post_id_idx');
            $table->index('user_id', 'feed_comments_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX feed_comments_legacy_id_key ON public.feed_comments USING btree (legacy_id)');

        Schema::create('feed_interactions', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->uuid('post_id')->nullable();
            $table->uuid('story_id')->nullable();
            $table->rawColumn('interaction_type', 'public."InteractionType"');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('created_at', 'feed_interactions_created_at_idx');
            $table->index('interaction_type', 'feed_interactions_interaction_type_idx');
            $table->index('post_id', 'feed_interactions_post_id_idx');
            $table->index('story_id', 'feed_interactions_story_id_idx');
            $table->index('user_id', 'feed_interactions_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX feed_interactions_legacy_id_key ON public.feed_interactions USING btree (legacy_id)');

        Schema::create('feed_post_categories', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('post_id');
            $table->uuid('category_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('category_id', 'feed_post_categories_category_id_idx');
            $table->index('post_id', 'feed_post_categories_post_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX feed_post_categories_post_id_category_id_key ON public.feed_post_categories USING btree (post_id, category_id)');

        Schema::create('user_bookmarks', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->uuid('post_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('post_id', 'user_bookmarks_post_id_idx');
            $table->index('user_id', 'user_bookmarks_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_bookmarks_legacy_id_key ON public.user_bookmarks USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX user_bookmarks_user_id_post_id_key ON public.user_bookmarks USING btree (user_id, post_id)');

        Schema::create('user_relationships', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('follower_id');
            $table->uuid('following_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('follower_id', 'user_relationships_follower_id_idx');
            $table->index('following_id', 'user_relationships_following_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_relationships_follower_id_following_id_key ON public.user_relationships USING btree (follower_id, following_id)');
        DB::statement('CREATE UNIQUE INDEX user_relationships_legacy_id_key ON public.user_relationships USING btree (legacy_id)');

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->text('title');
            $table->text('message');
            $table->rawColumn('type', 'public."NotificationType"')->default(DB::raw('\'info\'::public."NotificationType"'));
            $table->rawColumn('status', 'public."NotificationStatus"')->default(DB::raw('\'unread\'::public."NotificationStatus"'));
            $table->timestamp('read_at', 3)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('created_at', 'notifications_created_at_idx');
            $table->index('status', 'notifications_status_idx');
            $table->index('type', 'notifications_type_idx');
            $table->index('user_id', 'notifications_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX notifications_legacy_id_key ON public.notifications USING btree (legacy_id)');

        Schema::create('api_keys', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->text('key');
            $table->text('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at', 3)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('account_id')->nullable();
            $table->uuid('created_by_user_id')->nullable();
            $table->text('description')->nullable();
            $table->text('key_hash')->nullable();
            $table->timestamp('last_used_at', 3)->nullable();
            $table->integer('rate_limit')->default(1000);
            $table->integer('request_count')->default(0);
            $table->rawColumn('scopes', 'text[]')->nullable()->default(DB::raw('ARRAY[]::text[]'));
            $table->primary('id');
            $table->index('account_id', 'api_keys_account_id_idx');
            $table->index('created_by_user_id', 'api_keys_created_by_user_id_idx');
            $table->index('is_active', 'api_keys_is_active_idx');
            $table->index('key_hash', 'api_keys_key_hash_idx');
            $table->index('key', 'api_keys_key_idx');
        });
        DB::statement('CREATE UNIQUE INDEX api_keys_key_key ON public.api_keys USING btree (key)');
        DB::statement('CREATE UNIQUE INDEX api_keys_legacy_id_key ON public.api_keys USING btree (legacy_id)');

        Schema::create('password_resets', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->text('token');
            $table->timestamp('expires_at', 3);
            $table->timestamp('used_at', 3)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('expires_at', 'password_resets_expires_at_idx');
            $table->index('token', 'password_resets_token_idx');
            $table->index('user_id', 'password_resets_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX password_resets_legacy_id_key ON public.password_resets USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX password_resets_token_key ON public.password_resets USING btree (token)');

        Schema::create('user_onboardings', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->text('step');
            $table->boolean('completed')->default(false);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('step', 'user_onboardings_step_idx');
            $table->index('user_id', 'user_onboardings_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_onboardings_legacy_id_key ON public.user_onboardings USING btree (legacy_id)');

        Schema::create('user_points', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->integer('points');
            $table->text('reason')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('created_at', 'user_points_created_at_idx');
            $table->index('user_id', 'user_points_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_points_legacy_id_key ON public.user_points USING btree (legacy_id)');

        Schema::create('user_referrals', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('referrer_id');
            $table->uuid('referred_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('referred_id', 'user_referrals_referred_id_idx');
            $table->index('referrer_id', 'user_referrals_referrer_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_referrals_legacy_id_key ON public.user_referrals USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX user_referrals_referrer_id_referred_id_key ON public.user_referrals USING btree (referrer_id, referred_id)');

        Schema::create('user_rewards', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->text('reward_type');
            $table->decimal('amount', 10, 2)->nullable();
            $table->integer('points')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('created_at', 'user_rewards_created_at_idx');
            $table->index('reward_type', 'user_rewards_reward_type_idx');
            $table->index('user_id', 'user_rewards_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_rewards_legacy_id_key ON public.user_rewards USING btree (legacy_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('user_rewards');
        Schema::dropIfExists('user_referrals');
        Schema::dropIfExists('user_points');
        Schema::dropIfExists('user_onboardings');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_relationships');
        Schema::dropIfExists('user_bookmarks');
        Schema::dropIfExists('feed_post_categories');
        Schema::dropIfExists('feed_interactions');
        Schema::dropIfExists('feed_comments');
        Schema::dropIfExists('feed_stories');
        Schema::dropIfExists('feed_posts');
        Schema::dropIfExists('wallets');
    }
};
