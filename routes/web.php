<?php

use App\Crud\CrudRoutes;
use App\Http\Controllers\Account\AccountSwitchController;
use App\Http\Controllers\Account\MemberController;
use App\Http\Controllers\Account\MemberRoleController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\RoleRequestController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Community\FeedController;
use App\Http\Controllers\Community\FeedInteractionController;
use App\Http\Controllers\Community\ModerationController;
use App\Http\Controllers\Community\NotificationController;
use App\Http\Controllers\Community\RewardsController;
use App\Http\Controllers\Community\StoryController;
use App\Http\Controllers\Dairy\MccWorkflowController;
use App\Http\Controllers\Dairy\MilkSaleActionController;
use App\Http\Controllers\Dairy\MilkSaleCreateController;
use App\Http\Controllers\Dairy\MilkSaleImportController;
use App\Http\Controllers\Dairy\RelationshipController;
use App\Http\Controllers\Dairy\RelationshipImportController;
use App\Http\Controllers\Farm\AnimalPhotoController;
use App\Http\Controllers\Farm\FarmFocusController;
use App\Http\Controllers\Farm\PigBatchAdjustmentController;
use App\Http\Controllers\Finance\JournalController;
use App\Http\Controllers\Finance\LedgerController;
use App\Http\Controllers\Finance\PayrollRunController;
use App\Http\Controllers\Finance\PayslipActionController;
use App\Http\Controllers\Finance\WalletAdjustmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Market\InventorySaleActionController;
use App\Http\Controllers\Market\InventorySummaryController;
use App\Http\Controllers\Market\MarketplaceController;
use App\Http\Controllers\Market\OrderActionController;
use App\Http\Controllers\Market\ProductActionController;
use App\Http\Controllers\Platform\AccountDirectoryController;
use App\Http\Controllers\Platform\AuditLogController;
use App\Http\Controllers\Platform\DataHealthController;
use App\Http\Controllers\Platform\OnboardingReviewController;
use App\Http\Controllers\Platform\OnboardingWizardController;
use App\Http\Controllers\Platform\PayrollSwitchController;
use App\Http\Controllers\Platform\RegionalSupervisionController;
use App\Http\Controllers\Platform\RoleRequestController as PlatformRoleRequestController;
use App\Http\Controllers\Platform\SupportAccessController;
use App\Http\Controllers\Platform\UserDirectoryController;
use App\Http\Controllers\Reports\DashboardController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    session()->put('locale', $locale);

    return redirect()->back(fallback: '/');
})->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->middleware('account:optional')->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/account/select', [AccountSwitchController::class, 'index'])->name('account.select');
    Route::post('/account/switch', [AccountSwitchController::class, 'store'])->name('account.switch');

    // My profile: a person's own details and password (no id in the route: it is always the signed-in person).
    Route::get('/profile', [ProfileController::class, 'edit'])->middleware('account:optional')->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1,profile')->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:10,1,profile-password')->name('profile.password');

    // Community: personal and platform-wide, so it works without an active account.
    Route::middleware(['account:optional', 'throttle:240,1'])->group(function () {
        Route::get('/community', [FeedController::class, 'index'])->name('feed.index');
        Route::post('/community/posts', [FeedController::class, 'store'])->name('feed.store');
        Route::get('/community/posts/{post}', [FeedController::class, 'show'])->whereUuid('post')->name('feed.show');
        Route::put('/community/posts/{post}', [FeedController::class, 'update'])->whereUuid('post')->name('feed.update');
        Route::delete('/community/posts/{post}', [FeedController::class, 'destroy'])->whereUuid('post')->name('feed.destroy');
        Route::get('/community/posts/{post}/media', [FeedController::class, 'media'])->whereUuid('post')->name('feed.media');
        Route::post('/community/posts/{post}/like', [FeedInteractionController::class, 'like'])->whereUuid('post')->name('feed.like');
        Route::post('/community/posts/{post}/share', [FeedInteractionController::class, 'share'])->whereUuid('post')->name('feed.share');
        Route::post('/community/posts/{post}/bookmark', [FeedInteractionController::class, 'bookmark'])->whereUuid('post')->name('feed.bookmark');
        Route::post('/community/posts/{post}/comments', [FeedInteractionController::class, 'comment'])->whereUuid('post')->name('feed.comment');
        Route::delete('/community/comments/{comment}', [FeedInteractionController::class, 'destroyComment'])->whereUuid('comment')->name('feed.comment.destroy');
        Route::get('/community/bookmarks', [FeedInteractionController::class, 'bookmarks'])->name('bookmarks.index');
        Route::get('/community/stories', [StoryController::class, 'index'])->name('stories.index');
        Route::post('/community/stories', [StoryController::class, 'store'])->name('stories.store');
        Route::delete('/community/stories/{story}', [StoryController::class, 'destroy'])->whereUuid('story')->name('stories.destroy');
        Route::get('/community/stories/{story}/media', [StoryController::class, 'media'])->whereUuid('story')->name('stories.media');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');
        Route::post('/notifications/{notification}/archive', [NotificationController::class, 'archive'])->whereUuid('notification')->name('notifications.archive');
        Route::get('/rewards', [RewardsController::class, 'index'])->name('rewards.index');
    });

    // Account-scoped area: requires a valid active account (EnsureActiveAccount).
    Route::middleware(['account', 'throttle:240,1'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'account'])->name('dashboard');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->where('report', '[a-z-]+')->name('reports.show');
        Route::get('/reports/{report}/export/{format}', [ReportController::class, 'export'])->where('report', '[a-z-]+')->where('format', 'csv|xlsx')->name('reports.export');
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::post('/members/{link}/status', [MemberController::class, 'status'])->whereUuid('link')->name('members.status');
        Route::post('/account/members/{member}/role', [MemberRoleController::class, 'update'])->name('account.members.role');
        Route::get('/account/role-request', [RoleRequestController::class, 'create'])->name('account.role-request');
        Route::post('/account/role-request', [RoleRequestController::class, 'store'])->middleware('throttle:10,1,role-request')->name('account.role-request.store');

        foreach (config('crud.resources') as $class) {
            $resource = app($class);

            if ($resource->scope() === 'account') {
                CrudRoutes::register($resource, $class);
            }
        }

        Route::get('/supplier-relationships/import', [RelationshipImportController::class, 'create'])->name('supplier-relationships.import');
        Route::get('/supplier-relationships/import/template/{kind}/{format}', [RelationshipImportController::class, 'template'])->name('supplier-relationships.import.template');
        Route::post('/supplier-relationships/import/preview', [RelationshipImportController::class, 'preview'])->middleware('throttle:10,1,relationship-import')->name('supplier-relationships.import.preview');
        Route::post('/supplier-relationships/import/confirm', [RelationshipImportController::class, 'confirm'])->middleware('throttle:10,1,relationship-import-confirm')->name('supplier-relationships.import.confirm');
        Route::get('/supplier-relationships/import/report/{token}', [RelationshipImportController::class, 'report'])->name('supplier-relationships.import.report');
        Route::get('/supplier-relationships/{relationship}/details', [RelationshipController::class, 'details'])->whereUuid('relationship')->name('supplier-relationships.details');
        Route::put('/supplier-relationships/{relationship}/details', [RelationshipController::class, 'updateDetails'])->whereUuid('relationship')->name('supplier-relationships.details.update');
        Route::get('/supplier-relationships/start', [RelationshipController::class, 'start'])->name('supplier-relationships.start');
        Route::get('/supplier-relationships/new-customer', [RelationshipController::class, 'newCustomer'])->name('supplier-relationships.new-customer');
        Route::post('/supplier-relationships/new-customer', [RelationshipController::class, 'storeCustomer'])->name('supplier-relationships.new-customer.store');
        Route::get('/supplier-relationships/new', [RelationshipController::class, 'newSupplier'])->name('supplier-relationships.new');
        Route::post('/supplier-relationships/new', [RelationshipController::class, 'storeSupplier'])->name('supplier-relationships.new.store');
        Route::get('/supplier-relationships/add', [RelationshipController::class, 'add'])->name('supplier-relationships.add');
        Route::post('/supplier-relationships/find', [RelationshipController::class, 'find'])->middleware('throttle:20,1,relationship-find')->name('supplier-relationships.find');
        Route::post('/supplier-relationships/add', [RelationshipController::class, 'store'])->name('supplier-relationships.add.store');
        Route::get('/milk-sales/new', [MilkSaleCreateController::class, 'create'])->name('milk-sales.new');
        Route::post('/milk-sales/new', [MilkSaleCreateController::class, 'store'])->name('milk-sales.new.store');
        Route::get('/milk-sales/import', [MilkSaleImportController::class, 'create'])->name('milk-sales.import');
        Route::get('/milk-sales/import/template/{format}', [MilkSaleImportController::class, 'template'])->name('milk-sales.import.template');
        Route::post('/milk-sales/import/preview', [MilkSaleImportController::class, 'preview'])->middleware('throttle:10,1,sales-import')->name('milk-sales.import.preview');
        Route::post('/milk-sales/import/confirm', [MilkSaleImportController::class, 'confirm'])->middleware('throttle:10,1,sales-import-confirm')->name('milk-sales.import.confirm');
        Route::get('/milk-sales/import/report/{token}', [MilkSaleImportController::class, 'report'])->name('milk-sales.import.report');
        Route::post('/milk-sales/{sale}/transition', [MilkSaleActionController::class, 'transition'])->whereUuid('sale')->name('milk-sales.transition');
        Route::post('/milk-sales/{sale}/payments', [MilkSaleActionController::class, 'pay'])->whereUuid('sale')->name('milk-sales.pay');
        Route::get('/payroll-runs/generate', [PayrollRunController::class, 'create'])->name('payroll-runs.generate');
        Route::post('/payroll-runs/generate', [PayrollRunController::class, 'store'])->name('payroll-runs.generate.store');
        Route::post('/payslips/{payslip}/pay', [PayslipActionController::class, 'pay'])->whereUuid('payslip')->name('payslips.pay');
        Route::post('/payslips/{payslip}/deductions', [PayslipActionController::class, 'deduct'])->whereUuid('payslip')->name('payslips.deduct');
        Route::post('/wallets/{wallet}/adjust', [WalletAdjustmentController::class, 'store'])->whereUuid('wallet')->name('wallets.adjust');
        Route::get('/journal/create', [JournalController::class, 'create'])->name('journal.create');
        Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
        Route::post('/journal/{transaction}/reverse', [JournalController::class, 'reverse'])->whereUuid('transaction')->name('journal.reverse');
        Route::get('/ledger/trial-balance', [LedgerController::class, 'trialBalance'])->name('ledger.trial-balance');
        Route::get('/ledger/trial-balance/export', [LedgerController::class, 'export'])->name('ledger.export');
        Route::get('/ledger/accounts/{chart}', [LedgerController::class, 'account'])->whereUuid('chart')->name('ledger.account');
        Route::post('/gate-deliveries/{delivery}/credit', [MccWorkflowController::class, 'credit'])->whereUuid('delivery')->name('gate-deliveries.credit');
        Route::post('/manifests/{manifest}/submit', [MccWorkflowController::class, 'submitManifest'])->whereUuid('manifest')->name('manifests.submit');
        Route::post('/manifests/{manifest}/accept', [MccWorkflowController::class, 'acceptManifest'])->whereUuid('manifest')->name('manifests.accept');
        Route::post('/manifests/{manifest}/reject', [MccWorkflowController::class, 'rejectManifest'])->whereUuid('manifest')->name('manifests.reject');
        Route::post('/manifests/{manifest}/reopen', [MccWorkflowController::class, 'reopenManifest'])->whereUuid('manifest')->name('manifests.reopen');
        Route::post('/test-results/{test}/decide', [MccWorkflowController::class, 'decideTest'])->whereUuid('test')->name('test-results.decide');
        Route::post('/staff-shifts/{shift}/end', [MccWorkflowController::class, 'endShift'])->whereUuid('shift')->name('staff-shifts.end');
        Route::post('/farms/{farm}/focus', [FarmFocusController::class, 'store'])->whereUuid('farm')->name('farms.focus.store');
        Route::delete('/farms/{farm}/focus/{species}', [FarmFocusController::class, 'destroy'])->whereUuid(['farm', 'species'])->name('farms.focus.destroy');
        Route::get('/animals/{animal}/photo', [AnimalPhotoController::class, 'show'])->whereUuid('animal')->name('animals.photo.show');
        Route::post('/animals/{animal}/photo', [AnimalPhotoController::class, 'store'])->whereUuid('animal')->name('animals.photo.store');
        Route::delete('/animals/{animal}/photo', [AnimalPhotoController::class, 'destroy'])->whereUuid('animal')->name('animals.photo.destroy');
        Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
        Route::get('/marketplace/images/{image}', [MarketplaceController::class, 'image'])->whereUuid('image')->name('marketplace.image');
        Route::get('/marketplace/{product}', [MarketplaceController::class, 'show'])->whereUuid('product')->name('marketplace.show');
        Route::post('/marketplace/orders', [MarketplaceController::class, 'order'])->name('marketplace.order');
        Route::post('/orders/{order}/transition', OrderActionController::class)->whereUuid('order')->name('orders.transition');
        Route::get('/inventory', InventorySummaryController::class)->name('inventory.summary');
        Route::post('/inventory-sales/{sale}/payments', [InventorySaleActionController::class, 'pay'])->whereUuid('sale')->name('inventory-sales.pay');
        Route::post('/products/{product}/stock', [ProductActionController::class, 'adjust'])->whereUuid('product')->name('products.stock');
        Route::post('/products/{product}/categories', [ProductActionController::class, 'categories'])->whereUuid('product')->name('products.categories');
        Route::get('/products/{product}/images/{image}', [ProductActionController::class, 'showImage'])->whereUuid(['product', 'image'])->name('products.images.show');
        Route::post('/products/{product}/images', [ProductActionController::class, 'storeImage'])->whereUuid('product')->name('products.images.store');
        Route::delete('/products/{product}/images/{image}', [ProductActionController::class, 'destroyImage'])->whereUuid(['product', 'image'])->name('products.images.destroy');
        Route::post('/pigs/{batch}/adjust', [PigBatchAdjustmentController::class, 'store'])->whereUuid('batch')->name('pigs.adjust');
    });

    // Platform administration: explicit platform permissions, never account data.
    Route::prefix('platform')->name('platform.')->group(function () {
        Route::get('/accounts', [AccountDirectoryController::class, 'index'])->middleware('can:platform.accounts.view')->name('accounts.index');
        Route::get('/dashboard', [DashboardController::class, 'platform'])->middleware('can:platform.accounts.view')->name('dashboard');
        Route::get('/accounts/{account}/edit', [AccountDirectoryController::class, 'edit'])->whereUuid('account')->middleware('can:platform.accounts.manage')->name('accounts.edit');
        Route::put('/accounts/{account}', [AccountDirectoryController::class, 'update'])->whereUuid('account')->middleware('can:platform.accounts.manage')->name('accounts.update');
        Route::get('/accounts/{account}', [AccountDirectoryController::class, 'show'])->whereUuid('account')->middleware('can:platform.accounts.view')->name('accounts.show');
        Route::post('/accounts/{account}/status', [AccountDirectoryController::class, 'status'])->whereUuid('account')->middleware('can:platform.accounts.manage')->name('accounts.status');
        Route::get('/users', [UserDirectoryController::class, 'index'])->middleware('can:platform.users.view')->name('users.index');
        Route::post('/users/{user}/status', [UserDirectoryController::class, 'status'])->whereUuid('user')->middleware('can:platform.users.manage')->name('users.status');
        Route::post('/users/{user}/kyc', [UserDirectoryController::class, 'kyc'])->whereUuid('user')->middleware('can:platform.users.manage')->name('users.kyc');
        Route::post('/users/{user}/memberships', [UserDirectoryController::class, 'addMembership'])->whereUuid('user')->middleware('can:platform.users.manage')->name('users.memberships.add');
        Route::post('/memberships/{link}/role', [UserDirectoryController::class, 'changeMembershipRole'])->whereUuid('link')->middleware('can:platform.users.manage')->name('memberships.role');
        Route::post('/memberships/{link}/status', [UserDirectoryController::class, 'membershipStatus'])->whereUuid('link')->middleware('can:platform.users.manage')->name('memberships.status');
        Route::get('/payroll-payments', [PayrollSwitchController::class, 'show'])->middleware('can:platform.payroll.switch')->name('payroll-switch.show');
        Route::post('/payroll-payments', [PayrollSwitchController::class, 'update'])->middleware('can:platform.payroll.switch')->name('payroll-switch.update');
        Route::get('/role-requests', [PlatformRoleRequestController::class, 'index'])->middleware('can:platform.users.manage')->name('role-requests.index');
        Route::post('/role-requests/{id}', [PlatformRoleRequestController::class, 'decide'])->whereUuid('id')->middleware('can:platform.users.manage')->name('role-requests.decide');
        Route::get('/audit', [AuditLogController::class, 'index'])->middleware('can:platform.audit.view')->name('audit.index');
        Route::get('/data-health', [DataHealthController::class, 'index'])->middleware('can:platform.accounts.view')->name('data-health');
        Route::get('/supervisors', [RegionalSupervisionController::class, 'index'])->middleware('can:platform.accounts.view')->name('supervisors.index');
        Route::post('/supervisors', [RegionalSupervisionController::class, 'store'])->middleware('can:platform.accounts.manage')->name('supervisors.store');
        Route::delete('/supervisors/{link}', [RegionalSupervisionController::class, 'destroy'])->whereUuid('link')->middleware('can:platform.accounts.manage')->name('supervisors.destroy');
        Route::middleware('can:platform.onboarding.review')->prefix('onboarding')->name('onboarding.')->group(function () {
            Route::get('/', [OnboardingReviewController::class, 'index'])->name('index');
            Route::get('/new/{step?}', [OnboardingWizardController::class, 'show'])->whereNumber('step')->name('create');
            Route::post('/new/{step}', [OnboardingWizardController::class, 'save'])->whereNumber('step')->name('save');
            Route::delete('/new', [OnboardingWizardController::class, 'clear'])->name('clear');
            Route::get('/locations', [OnboardingWizardController::class, 'locations'])->name('locations');
            Route::get('/{submission}', [OnboardingReviewController::class, 'show'])->whereUuid('submission')->name('show');
            Route::get('/{submission}/edit', [OnboardingReviewController::class, 'edit'])->whereUuid('submission')->name('edit');
            Route::put('/{submission}', [OnboardingReviewController::class, 'update'])->whereUuid('submission')->name('update');
            Route::post('/{submission}/review', [OnboardingReviewController::class, 'review'])->whereUuid('submission')->name('review');
        });
        Route::post('/support', [SupportAccessController::class, 'store'])->middleware('can:platform.account_data.view')->name('support.start');
        Route::delete('/support', [SupportAccessController::class, 'destroy'])->middleware('can:platform.account_data.view')->name('support.end');

        Route::middleware(['account:optional', 'can:platform.community.moderate'])->prefix('community')->name('community.')->group(function () {
            Route::get('/', [ModerationController::class, 'index'])->name('index');
            Route::post('/posts/{post}/moderate', [ModerationController::class, 'post'])->whereUuid('post')->name('post');
            Route::delete('/comments/{comment}', [ModerationController::class, 'comment'])->whereUuid('comment')->name('comment');
            Route::post('/points', [ModerationController::class, 'points'])->name('points');
            Route::post('/rewards', [ModerationController::class, 'reward'])->name('reward');
            Route::post('/referrals', [ModerationController::class, 'referral'])->name('referral');
        });

        // Each platform resource carries its own can:<permission> middleware (see CrudRoutes).
        foreach (config('crud.resources') as $class) {
            $resource = app($class);

            if ($resource->scope() === 'platform') {
                CrudRoutes::register($resource, $class);
            }
        }
    });
});
