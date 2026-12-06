# Community operations (Phase 5B)

Scope: `feed_posts`, `feed_stories`, `feed_comments`, `feed_interactions`, `feed_post_categories`, `user_bookmarks`, `notifications`, `user_points`, `user_rewards`, `user_referrals`. No schema change. (`categories` came with 5A.)

**There is no `followers` table in the ERD, so no follow feature exists. None was invented.**

## Isolation model
Community is user-based, not account-based, so it works without an active account (`account:optional`).
- Personal tables (`notifications`, `user_bookmarks`, `user_points`, `user_rewards`, `user_referrals`) carry `OwnedByUserScope`: only the signed-in user's rows, fail-closed without a user (referrals: either party). Code that legitimately reads across users (the reminder/low-stock jobs, `RewardsService`) opts out explicitly. This scope exposed a real bug during the gate: the health-reminder de-duplication silently saw nothing; fixed and tested.
- Posts, stories and comments are platform-wide by design: any signed-in user reads *active* content; authors also see their own hidden posts; deleted content is invisible. Authors are shown as "First L." only (never email, phone or full surname).

## Rules
- **Posts**: text ≤ 2,000 chars and/or an image (re-encoded JPEG, private disk, served only to signed-in users while the post is active); ≤ 10 normalised hashtags (`#tag`, lower-case, derived from the text/hashtag field); up to 5 existing categories. Authors edit/soft-delete only their own posts.
- **Likes / shares**: stored in `feed_interactions`; a like toggles; a share counts once per user; counters (`likes_count`, `shares_count`) are *recomputed from the rows* under a post lock, so they cannot drift or be inflated.
- **Bookmarks**: toggle, private, `bookmarks_count` recomputed.
- **Comments**: one reply level (a reply must target a top-level comment of the same post); authors delete only their own comment (soft); the post owner is notified.
- **Stories**: text ≤ 300 and/or image, live 24 h, visible while `active` and unexpired; `gemura:stories:expire` (hourly) marks them `expired`.
- **Notifications**: inbox/archived, mark read/all read, archive; strictly personal. Events: comment on your post, order placed/updated/cancelled (to the other party's members holding the order permissions), points changes, low stock (`gemura:inventory:low-stock`, daily, once per product while the previous notice is unread).
- **Moderation** (`platform.community.moderate`, platform admin accounts only): set a post `active|inactive|deleted` with a mandatory reason (audited), remove comments.
- **Points / rewards / referrals**: recorded **only by platform staff** (audited): signed points entries (balance never below zero, ≤ 100,000 per entry), rewards (type + amount and/or points), referrals (not self, a user can be referred once). Users read their own.

## Delegated decisions / open items
- **U30** No automatic earning rules for points, rewards or referral bonuses exist in the schema or brief, so none were invented; staff record them manually.
- **U31** `feed_stories.views_count` and `feed_comments.likes_count` stay 0: there is no per-viewer record or comment-like target to count them honestly.
- **U32** `feed_interactions` also allows `comment` and `bookmark` types; they are not written (comments and bookmarks have their own tables) to avoid double counting.
- **U33** A referred user can be referred once (assumption; the unique key is only on the pair).
- **U34** Posts cannot be reported by users and there is no automated content filtering; moderation is manual.
- Notification text is generated in the sender's language at creation time.

## Tests
`tests/Feature/Community/CommunityTest.php` (22 tests). Mutation-checked: removing the personal scope fails 6 tests, removing the author check fails the ownership test.
