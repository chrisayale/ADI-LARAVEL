<?php
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\LoanController as AdminLoanController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SavingsController;
use App\Http\Controllers\Admin\SaccoController as AdminSaccoController;
use App\Http\Controllers\Admin\RequestSaccoController as AdminRequestSaccoController;
use App\Http\Controllers\Admin\CollectorController as AdminCollectorController;
use App\Http\Controllers\Admin\ZoneController as AdminZoneController;
use App\Http\Controllers\Treasurer\DashboardController as TreasurerDashboardController;
use App\Http\Controllers\Treasurer\SavingsController as TreasurerSavingsController;
use App\Http\Controllers\Treasurer\LoanVerificationController as TreasurerLoanVerificationController;
use App\Http\Controllers\Treasurer\RepaymentController as TreasurerRepaymentController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\LoanApplicationController as MemberLoanApplicationController;
use App\Http\Controllers\Member\SavingsController as MemberSavingsController;
use App\Http\Controllers\Member\ProfileController as MemberProfileController;
use App\Http\Controllers\Collector\CollectorDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\SaccoController as SuperAdminSaccoController;
use App\Http\Controllers\RequestSaccoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// An id is a number: anything else is an unknown page, not a database error
foreach (['loan', 'document', 'defaulter', 'transaction', 'member', 'collector', 'zone', 'user', 'saving', 'sacco', 'requestSacco', 'repayment', 'guarantor', 'id', 'userId', 'cycle', 'meeting', 'entry', 'tontine'] as $parameter) {
    Route::pattern($parameter, '[0-9]{1,18}');
}

// Public routes
Route::get('/', function () {
    return view('welcome');
});

// Public pages
Route::view('/services', 'services')->name('services');
// Closed until the team and the member reviews are confirmed (the views are kept)
Route::redirect('/testimonials', '/')->name('testimonials');
Route::redirect('/team', '/')->name('team');

// Language switching route
Route::get('/lang/{locale}', function ($locale) {
    $supportedLocales = ['fr', 'en'];

    if (in_array($locale, $supportedLocales)) {
        session(['locale' => $locale]);
        app()->setLocale($locale);
    }

    return redirect()->back();
})->name('lang.switch');

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // New staff choose their PIN or password with the link received on WhatsApp
    Route::controller(\App\Http\Controllers\Auth\StaffAccessController::class)->middleware('throttle:20,1')->name('access.')->group(function () {
        Route::get('/access', 'show')->name('show');
        Route::post('/access', 'store')->name('store');
    });

    // Forgotten PIN, with a code sent on WhatsApp
    Route::controller(\App\Http\Controllers\Auth\ForgotPasswordController::class)->prefix('forgot')->name('forgot.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'send')->name('send')->middleware('throttle:20,1');
        Route::post('/code', 'verify')->name('verify')->middleware('throttle:20,1');
        Route::post('/secret', 'change')->name('change')->middleware('throttle:20,1');
        Route::post('/restart', 'restart')->name('restart');
    });
});

// Someone in several SACCOs goes from one to another
Route::middleware('auth')->controller(\App\Http\Controllers\Auth\MyAccountsController::class)->prefix('my-accounts')->name('accounts.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{id}', 'open')->name('open');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ==================== PROFILE ROUTES (Common for all authenticated users) ====================
// Loan documents: the admin, the assigned treasurer and the member (checked in the controller)
Route::middleware('auth')->get('/loans/documents/{document}/download', [AdminLoanController::class, 'downloadDocument'])->name('loans.download-document');

Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::post('/whatsapp', [\App\Http\Controllers\WhatsAppWorkController::class, 'store'])->name('whatsapp.open');
    Route::delete('/whatsapp', [\App\Http\Controllers\WhatsAppWorkController::class, 'destroy'])->name('whatsapp.close');
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::post('/photo', [ProfileController::class, 'updatePhoto'])->name('update-photo');
});

// Dashboard redirect based on role
Route::middleware('auth')->get('/dashboard', function () {
    session()->reflash(); // a message for the next page is still there after this redirect
    $user = Auth::user();

    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->hasRole('treasurer')) {
        return redirect()->route('treasurer.dashboard');
    } elseif ($user->hasRole('collector')) {
        return redirect()->route('collector.dashboard');
    } elseif ($user->hasRole('boss')) {
        return redirect()->route('boss.dashboard');
    } elseif ($user->hasRole('member')) {
        return redirect()->route('member.dashboard');
    } elseif ($user->hasRole('super_admin')) {
        return app()->call(\App\Http\Controllers\SuperAdmin\DashboardController::class);
    }

    return view('dashboard');
})->name('dashboard');

// ==================== NOTIFICATION ROUTES (COMPLETE) ====================
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/create', [NotificationController::class, 'create'])->name('create')->middleware('role:admin');
    Route::post('/send', [NotificationController::class, 'send'])->name('send')->middleware('role:admin');
    Route::get('/unread-count', [NotificationController::class, 'getUnreadCount'])->name('unread-count');
    Route::get('/recent', [NotificationController::class, 'getRecent'])->name('recent');
    Route::get('/{id}', [NotificationController::class, 'show'])->name('show');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('mark-read');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
    Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
    Route::delete('/delete-all/read', [NotificationController::class, 'deleteAllRead'])->name('delete-all-read');

    // Admin only - get user notifications
    Route::get('/user/{userId}', [NotificationController::class, 'getUserNotifications'])->name('user-notifications')->middleware('role:admin');
});

// ==================== ADMIN ROUTES ====================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // User Management
    Route::get('/users/phones', [\App\Http\Controllers\Admin\MissingPhoneController::class, 'index'])->name('users.phones');
    Route::post('/users/phones', [\App\Http\Controllers\Admin\MissingPhoneController::class, 'store'])->name('users.phones.store');
    Route::resource('users', AdminUserController::class);
    Route::post('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::get('/users/{user}/pvc-card', [AdminUserController::class, 'showPvcCard'])->name('users.pvc-card');
    Route::get('/users/{user}/pvc-card/download', [AdminUserController::class, 'downloadPvcCard'])->name('users.pvc-card.download');
    Route::post('/users/{user}/pvc-card/download', [AdminUserController::class, 'downloadPvcCard'])->name('users.download-pvc-card');

    // Membership cards: paid, printed, renewed
    Route::prefix('cards')->name('cards.')->controller(\App\Http\Controllers\Admin\CardController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/pay', 'create')->name('create');
        Route::post('/pay', 'store')->name('store');
        Route::put('/settings', 'settings')->name('settings');
        Route::post('/{card}/printed', 'printed')->name('printed');
        Route::delete('/{card}', 'cancel')->name('cancel');
    });

    // Repayment booklets of the loans: paid with the cards, printed here
    Route::get('/booklets/{booklet}/pdf', [\App\Http\Controllers\Admin\BookletController::class, 'pdf'])->name('booklets.pdf');
    Route::delete('/booklets/{booklet}', [\App\Http\Controllers\Admin\BookletController::class, 'cancel'])->name('booklets.cancel');

    // Business activities proposed for a new member
    Route::get('/activities', [\App\Http\Controllers\Admin\ActivityController::class, 'edit'])->name('activities.edit');
    Route::put('/activities', [\App\Http\Controllers\Admin\ActivityController::class, 'update'])->name('activities.update');

    // Collector Management
    Route::resource('collectors', AdminCollectorController::class);
    Route::post('/collectors/{collector}/toggle-status', [AdminCollectorController::class, 'toggleStatus'])->name('collectors.toggle-status');
    Route::post('/collectors/{collector}/assign-zones', [AdminCollectorController::class, 'assignZones'])->name('collectors.assign-zones');

    // Zone Management
    Route::resource('zones', AdminZoneController::class);
    Route::post('/zones/{zone}/toggle-status', [AdminZoneController::class, 'toggleStatus'])->name('zones.toggle-status');


    // ========== ADMIN PAYMENT MANAGEMENT ==========
    Route::prefix('payments')->name('payments.')->group(function () {
        // Payment collection
        Route::get('/collect', [App\Http\Controllers\Admin\PaymentController::class, 'collect'])->middleware('service:credit')->name('collect');
        Route::post('/process', [App\Http\Controllers\Admin\PaymentController::class, 'process'])->middleware('service:credit')->name('process');

        // AJAX endpoints
        Route::get('/loan-repayments', [App\Http\Controllers\Admin\PaymentController::class, 'getLoanRepayments'])->name('get-loan-repayments');
        Route::get('/member-summary/{member}', [App\Http\Controllers\Admin\PaymentController::class, 'getMemberSummary'])->name('member-summary');

        // Payment history and receipts
        Route::get('/history', [App\Http\Controllers\Admin\PaymentController::class, 'history'])->name('history');
        Route::get('/receipt/{transaction}', [App\Http\Controllers\Admin\PaymentController::class, 'printReceipt'])->name('receipt');
    });

    // ========== ADMIN LOAN MANAGEMENT ==========
    Route::prefix('loans')->middleware('service:credit')->name('loans.')->group(function () {
        // Dashboard and Statistics
        Route::get('/dashboard', [AdminLoanController::class, 'dashboard'])->name('dashboard');
        Route::get('/statistics', [AdminLoanController::class, 'getStatistics'])->name('statistics');

        // Main listing
        Route::get('/', [AdminLoanController::class, 'index'])->name('index');

        // Applications overview
        Route::get('/applications', [AdminLoanController::class, 'applications'])->name('applications');

        // Status-based views
        Route::get('/pending', [AdminLoanController::class, 'pending'])->name('pending');
        Route::get('/under-verification', [AdminLoanController::class, 'underVerification'])->name('under-verification');
        Route::get('/verified', [AdminLoanController::class, 'verified'])->name('verified');
        Route::get('/approved', [AdminLoanController::class, 'approved'])->name('approved');
        Route::get('/disbursed', [AdminLoanController::class, 'disbursed'])->name('disbursed');
        Route::get('/completed', [AdminLoanController::class, 'completed'])->name('completed');
        Route::get('/defaulters', [AdminLoanController::class, 'defaulters'])->name('defaulters');

        // CRUD operations
        Route::get('/create', [AdminLoanController::class, 'create'])->name('create');
        Route::post('/find-member-qr', [AdminLoanController::class, 'findMemberByQrCode'])->name('find-member-qr');
        Route::post('/', [AdminLoanController::class, 'store'])->name('store');
        Route::get('/{loan}', [AdminLoanController::class, 'show'])->name('show');

        // Loan processing actions
        Route::post('/{loan}/assign-treasurer', [AdminLoanController::class, 'assignTreasurer'])->name('assign-treasurer');
        Route::get('/{loan}/complete', [AdminLoanController::class, 'complete'])->name('complete');
        Route::post('/{loan}/verify', [AdminLoanController::class, 'verify'])->name('verify');
        Route::get('/{loan}/approve', function ($loan) {
            return redirect()->route('admin.loans.verified')
                ->with('error', 'Accès direct non autorisé. Utilisez le formulaire d\'approbation.');
        })->name('approve-get');
        Route::post('/{loan}/approve', [AdminLoanController::class, 'approve'])->name('approve');
        Route::post('/{loan}/reject', [AdminLoanController::class, 'reject'])->name('reject');
        Route::post('/{loan}/disburse', [AdminLoanController::class, 'disburse'])->name('disburse');
        Route::post('/{loan}/mark-completed', [AdminLoanController::class, 'markCompleted'])->name('mark-completed');
        Route::post('/{loan}/settle-surplus', [AdminLoanController::class, 'settleSurplus'])->name('settle-surplus');


        // Defaulter management
        Route::post('/{loan}/follow-up', [AdminLoanController::class, 'followUp'])->name('follow-up');
        Route::post('/{loan}/follow-up/assign', [AdminLoanController::class, 'assignFollowUp'])->name('follow-up.assign');

        // Bulk operations
        Route::post('/bulk-assign-treasurer', [AdminLoanController::class, 'bulkAssignTreasurer'])->name('bulk-assign-treasurer');

        // Reports
        Route::get('/export-report', [AdminLoanController::class, 'exportReport'])->name('export-report');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/savings', [AdminReportController::class, 'savings'])->middleware('service:savings')->name('savings');
        Route::get('/loans', [AdminReportController::class, 'loans'])->middleware('service:credit')->name('loans');
        Route::get('/financial-summary', [AdminReportController::class, 'financialSummary'])->middleware('service:savings,credit')->name('financial-summary');
    });


    // ========== ADMIN SAVINGS MANAGEMENT ==========
    Route::prefix('savings')->middleware('service:savings')->name('savings.')->group(function () {
        // ===== STATIC ROUTES (NO PARAMETERS) - These must come first =====

        // Main listing and create forms
        Route::get('/', [SavingsController::class, 'index'])->name('index');
        Route::get('/create', [SavingsController::class, 'create'])->name('create');
        Route::post('/', [SavingsController::class, 'store'])->name('store');

        // Type-based views
        Route::get('/deposits/list', [SavingsController::class, 'deposits'])->name('deposits');
        Route::get('/withdrawals/list', [SavingsController::class, 'withdrawals'])->name('withdrawals');

        // AJAX endpoints
        Route::get('/get-member-details', [SavingsController::class, 'getMemberDetails'])->name('get-member-details');
        Route::get('/member-summary', [SavingsController::class, 'memberSummary'])->name('member-summary');

        // ===== PARAMETER ROUTES ({saving}) - These must come LAST =====

        // Single transaction view
        Route::get('/{saving}', [SavingsController::class, 'show'])->name('show');

        // Transaction actions
        Route::post('/{saving}/approve', [SavingsController::class, 'approve'])->name('approve');
        Route::post('/{saving}/reject', [SavingsController::class, 'reject'])->name('reject');
        Route::get('/{saving}/print-receipt', [SavingsController::class, 'printReceipt'])->name('print-receipt');
    });

});

// ========== ADMIN SACCO MANAGEMENT (Super Admin only) ==========
Route::middleware(['auth', 'role:super_admin'])->prefix('admin/sacos')->name('admin.sacos.')->group(function () {
    Route::get('/', [AdminSaccoController::class, 'index'])->name('index');
    Route::get('/create', [AdminSaccoController::class, 'create'])->name('create');
    Route::post('/', [AdminSaccoController::class, 'store'])->name('store');
    Route::get('/{sacco}', [AdminSaccoController::class, 'show'])->name('show');
    Route::get('/{sacco}/edit', [AdminSaccoController::class, 'edit'])->name('edit');
    Route::put('/{sacco}', [AdminSaccoController::class, 'update'])->name('update');
    Route::delete('/{sacco}', [AdminSaccoController::class, 'destroy'])->name('destroy');
    Route::post('/{sacco}/toggle-official-account', [AdminSaccoController::class, 'toggleOfficialAccount'])->name('toggle-official-account');
    Route::post('/{sacco}/toggle-status', [AdminSaccoController::class, 'toggleStatus'])->name('toggle-status');
    Route::get('/{sacco}/official-account', [AdminSaccoController::class, 'editOfficialAccount'])->name('official-account');
    Route::post('/{sacco}/official-account', [AdminSaccoController::class, 'updateOfficialAccount'])->name('official-account.update');
});

// ==================== TREASURER ROUTES ====================
Route::middleware(['auth', 'role:treasurer'])->prefix('treasurer')->name('treasurer.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [TreasurerDashboardController::class, 'index'])->name('dashboard');

      // Loan Repayments - ADD THE MISSING COLLECT ROUTE HERE
    Route::prefix('repayments')->middleware('service:credit')->name('repayments.')->group(function () {
        // Add this route for collecting payments
        Route::get('/collect', [TreasurerRepaymentController::class, 'collect'])->name('collect');

        Route::get('/', [TreasurerRepaymentController::class, 'index'])->name('index');

        // AJAX endpoints
        Route::get('/get-loan-repayments', [TreasurerRepaymentController::class, 'getLoanRepayments'])->name('get-loan-repayments');
        Route::get('/member-summary/{member}', [TreasurerRepaymentController::class, 'getMemberSummary'])->name('member-summary');

        // Receipt
        Route::get('/receipt/{transaction}', [TreasurerRepaymentController::class, 'printReceipt'])->name('receipt');
        Route::get('/assigned', [TreasurerRepaymentController::class, 'assignedLoans'])->name('assigned');

          Route::post('/process', [TreasurerRepaymentController::class, 'process'])
            ->name('process');
               Route::get('/{loan}/repayments', [TreasurerRepaymentController::class, 'loanRepayments'])->name('loan-repayments');
    });

    // Alternative loans prefix routes
    Route::prefix('loans')->middleware('service:credit')->name('loans.')->group(function () {
        Route::get('/repayments', [TreasurerRepaymentController::class, 'index'])->name('repayments');
        Route::get('/assigned', [TreasurerRepaymentController::class, 'assignedLoans'])->name('assigned');
        Route::get('/{loan}/repayments', [TreasurerRepaymentController::class, 'loanRepayments'])->name('loan-repayments');
        Route::get('/receipt/{transaction}', [TreasurerRepaymentController::class, 'printReceipt'])->name('print-receipt');
    });

    Route::prefix('savings')->middleware('service:savings')->name('savings.')->group(function () {
    // ===== STATIC ROUTES (NO PARAMETERS) - These must come first =====
    Route::get('/transactions', [TreasurerSavingsController::class, 'index'])->name('transactions');
    Route::get('/deposits', [TreasurerSavingsController::class, 'deposits'])->name('deposits');
    Route::get('/withdrawals', [TreasurerSavingsController::class, 'withdrawals'])->name('withdrawals');
    Route::get('/create', [TreasurerSavingsController::class, 'create'])->name('create');
    Route::post('/store', [TreasurerSavingsController::class, 'store'])->name('store');

    // ⚠️ IMPORTANT: Static AJAX routes must come BEFORE parameter routes
    Route::get('/get-member-details', [TreasurerSavingsController::class, 'getMemberDetails'])->name('get-member-details');

    // ===== PARAMETER ROUTES - These must come LAST =====
    Route::get('/{saving}', [TreasurerSavingsController::class, 'show'])->name('show');
    Route::get('/{saving}/print-receipt', [TreasurerSavingsController::class, 'printReceipt'])->name('print-receipt');
});

    // Loan Verification
    Route::prefix('verifications')->middleware('service:credit')->name('verifications.')->group(function () {
        Route::get('/pending', [TreasurerLoanVerificationController::class, 'pending'])->name('pending');
        Route::get('/verified', [TreasurerLoanVerificationController::class, 'verified'])->name('verified');
        Route::get('/{loan}', [TreasurerLoanVerificationController::class, 'show'])->name('show');
        Route::post('/{loan}/verify', [TreasurerLoanVerificationController::class, 'verify'])->name('verify');
        Route::post('/{loan}/reject', [TreasurerLoanVerificationController::class, 'reject'])->name('reject');

        // AJAX endpoints for individual verification
        Route::post('/guarantor/{guarantor}/verify', [TreasurerLoanVerificationController::class, 'verifyGuarantor'])->name('verify-guarantor');
        Route::post('/document/{document}/verify', [TreasurerLoanVerificationController::class, 'verifyDocument'])->name('verify-document');
    });


});

// ==================== AVEC AND TONTINES ====================
// The administrator decides (rules, committee, share-out); the treasurer may also hold the meetings
Route::middleware(['auth', 'role:admin|treasurer', 'service:avec'])->prefix('avec')->name('avec.')->scopeBindings()->group(function () {
    Route::controller(\App\Http\Controllers\AvecController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::middleware('role:admin')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/{cycle}/members', 'addMember')->name('members');
            Route::put('/{cycle}/roles', 'roles')->name('roles');
            Route::get('/{cycle}/closing', 'closing')->name('closing');
            Route::post('/{cycle}/closing', 'close')->name('close');
        });
        Route::get('/{cycle}', 'show')->name('show');
        Route::get('/{cycle}/rules', 'rules')->name('rules');
        Route::post('/{cycle}/meetings', 'startMeeting')->name('meetings.store');
    });
    Route::controller(\App\Http\Controllers\AvecMeetingController::class)->prefix('{cycle}/meetings/{meeting}')->name('meetings.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/sheet', 'sheet')->name('sheet');
        Route::post('/fine', 'fine')->name('fine');
        Route::post('/grant', 'grant')->name('grant');
        Route::post('/withdraw', 'withdraw')->name('withdraw');
        Route::post('/lend', 'lend')->name('lend');
        Route::post('/repay', 'repay')->name('repay');
        Route::post('/leave', 'leave')->name('leave');
        Route::post('/close', 'close')->name('close');
        Route::delete('/entries/{entry}', 'undo')->name('undo');
    });
});

Route::middleware(['auth', 'role:admin|treasurer', 'service:tontine'])->prefix('tontines')->name('tontines.')->scopeBindings()->controller(\App\Http\Controllers\TontineController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::put('/{tontine}', 'prepare')->name('prepare');
        Route::put('/{tontine}/members', 'members')->name('members');
        Route::post('/{tontine}/renew', 'renew')->name('renew');
        Route::delete('/{tontine}', 'destroy')->name('destroy');
    });
    Route::get('/{tontine}', 'show')->name('show');
    Route::put('/{tontine}/projects', 'projects')->name('projects');
    Route::post('/{tontine}/pay', 'pay')->name('pay');
    Route::post('/{tontine}/payout', 'payOut')->name('payout');
    Route::delete('/{tontine}/entries/{entry}', 'cancelPayment')->name('cancel');
});

// ==================== SUPER ADMIN ROUTES ====================
Route::middleware(['auth', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    // WhatsApp number of the platform
    Route::controller(\App\Http\Controllers\SuperAdmin\WhatsAppController::class)->prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/status', 'status')->name('status');
        Route::post('/link', 'link')->name('link');
        Route::post('/unlink', 'unlink')->name('unlink');
        Route::post('/bot', 'bot')->name('bot');
        Route::post('/resume', 'resume')->name('resume');
        Route::post('/test', 'test')->name('test')->middleware('throttle:5,1');
    });

    // SACCO Management
    Route::prefix('sacos')->name('sacos.')->group(function () {
        Route::get('/', [SuperAdminSaccoController::class, 'index'])->name('index');
        Route::get('/create', [SuperAdminSaccoController::class, 'create'])->name('create');
        Route::post('/', [SuperAdminSaccoController::class, 'store'])->name('store');
        Route::get('/{sacco}', [SuperAdminSaccoController::class, 'show'])->name('show');
        Route::get('/{sacco}/edit', [SuperAdminSaccoController::class, 'edit'])->name('edit');
        Route::put('/{sacco}', [SuperAdminSaccoController::class, 'update'])->name('update');
        Route::delete('/{sacco}', [SuperAdminSaccoController::class, 'destroy'])->name('destroy');
        Route::post('/{sacco}/toggle-status', [SuperAdminSaccoController::class, 'toggleStatus'])->name('toggle-status');
        Route::get('/{sacco}/official-account', [SuperAdminSaccoController::class, 'editOfficialAccount'])->name('official-account');
        Route::post('/{sacco}/official-account', [SuperAdminSaccoController::class, 'updateOfficialAccount'])->name('official-account.update');

        // SACCO Context Management
        Route::post('/context/set', [SuperAdminSaccoController::class, 'setContext'])->name('context.set');
        Route::post('/context/clear', [SuperAdminSaccoController::class, 'clearContext'])->name('context.clear');
    });

    // SACCO Request Management
    Route::prefix('request-sacco')->name('request-sacco.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\RequestSaccoController::class, 'index'])->name('index');
        Route::get('/{requestSacco}', [App\Http\Controllers\Admin\RequestSaccoController::class, 'show'])->name('show');
        Route::get('/{requestSacco}/approve', [App\Http\Controllers\Admin\RequestSaccoController::class, 'approve'])->name('approve');
        Route::post('/{requestSacco}/approve', [App\Http\Controllers\Admin\RequestSaccoController::class, 'storeApproval'])->name('storeApproval');
        Route::get('/{requestSacco}/reject', [App\Http\Controllers\Admin\RequestSaccoController::class, 'reject'])->name('reject');
        Route::post('/{requestSacco}/reject', [App\Http\Controllers\Admin\RequestSaccoController::class, 'storeRejection'])->name('storeRejection');
    });
});

// ==================== MEMBER ROUTES ====================
Route::middleware(['auth', 'role:member'])->prefix('member')->name('member.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');

    // Savings
    Route::prefix('savings')->middleware('service:savings')->name('savings.')->group(function () {
        Route::get('/', [MemberSavingsController::class, 'index'])->name('my-savings');
        Route::get('/transactions', [MemberSavingsController::class, 'transactions'])->name('transactions');
    });

    // Member Loan Management
    Route::prefix('loans')->middleware('service:credit')->name('loans.')->group(function () {
        // Member loan applications
        Route::get('/apply', [MemberLoanApplicationController::class, 'create'])->name('apply');
        Route::post('/store', [MemberLoanApplicationController::class, 'store'])->name('store');
        Route::get('/applications', [MemberLoanApplicationController::class, 'index'])->name('applications');
        Route::get('/my-loans', [MemberLoanApplicationController::class, 'myLoans'])->name('my-loans');
        Route::get('/{loan}/schedule', [MemberLoanApplicationController::class, 'repaymentSchedule'])->name('repayment-schedule');
        Route::get('/{loan}', [MemberLoanApplicationController::class, 'show'])->name('show');
    });

    // AVEC and tontines: the member only reads their own passbook
    Route::get('/avec', [\App\Http\Controllers\Member\GroupController::class, 'avec'])->middleware('service:avec')->name('avec');
    Route::get('/tontines', [\App\Http\Controllers\Member\GroupController::class, 'tontines'])->middleware('service:tontine')->name('tontines');

    // Profile
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::post('/photo', [ProfileController::class, 'updatePhoto'])->name('update-photo');
    });
});
// ==================== COLLECTOR ROUTES ====================
// ==================== BOSS: read only ====================
Route::middleware(['auth', 'role:boss'])->get('/boss/dashboard', \App\Http\Controllers\Boss\DashboardController::class)->name('boss.dashboard');

Route::middleware(['auth', 'role:collector'])->prefix('collector')->name('collector.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [CollectorDashboardController::class, 'index'])->name('dashboard');

    // Member Management
    Route::prefix('members')->name('members.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Collector\CollectorMemberController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Collector\CollectorMemberController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Collector\CollectorMemberController::class, 'store'])->name('store');
        Route::get('/{member}', [\App\Http\Controllers\Collector\CollectorMemberController::class, 'show'])->name('show');
    });

    // Payment Collection
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/collect', [\App\Http\Controllers\Collector\CollectorController::class, 'collect'])->middleware('service:credit')->name('collect');
        Route::post('/process', [\App\Http\Controllers\Collector\CollectorController::class, 'processCollection'])->middleware('service:credit')->name('process');

        // QR Code / Member Search
        Route::post('/find-member-qr', [\App\Http\Controllers\Collector\CollectorController::class, 'findMemberByQrCode'])->name('find-member-qr');

        // Member details AJAX (for refresh button)
        Route::get('/get-member-details', [\App\Http\Controllers\Collector\CollectorController::class, 'getMemberDetails'])->name('get-member-details');

        // Note about a late penalty (a collector can never cancel one)
        Route::post('/installments/{repayment}/penalty-note', [\App\Http\Controllers\Collector\CollectorController::class, 'storePenaltyNote'])->name('penalty-note');

        // Receipt
        Route::get('/receipt/{transaction}', [\App\Http\Controllers\Collector\CollectorController::class, 'printReceipt'])->name('receipt');
    });

    // Savings Management
    Route::prefix('savings')->middleware('service:savings')->name('savings.')->group(function () {
        Route::get('/create', [\App\Http\Controllers\Collector\CollectorController::class, 'savingsCreate'])->name('create');
        Route::post('/store', [\App\Http\Controllers\Collector\CollectorController::class, 'storeSavings'])->name('store');

        // AJAX endpoint for getting member details
        Route::get('/get-member-details', [\App\Http\Controllers\Collector\CollectorController::class, 'getMemberDetails'])->name('get-member-details');
    });

    // Transactions History
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Collector\CollectorController::class, 'transactionsIndex'])->name('index');
    });
});

// Request SACCO routes (public for creating and storing)
Route::prefix('request-sacco')->name('request-sacco.')->group(function () {
    Route::get('/create', [RequestSaccoController::class, 'create'])->name('create');
    Route::post('/', [RequestSaccoController::class, 'store'])->middleware('throttle:10,1')->name('store');
});

// Request SACCO routes (protected for authenticated users)
Route::middleware(['auth'])->prefix('request-sacco')->name('request-sacco.')->group(function () {
    Route::get('/', [RequestSaccoController::class, 'index'])->name('index');
});

// Admin routes for managing SACCO requests (Super Admin only)
Route::middleware(['auth', 'role:super_admin'])->prefix('admin/request-sacco')->name('admin.request-sacco.')->group(function () {
    Route::get('/', [AdminRequestSaccoController::class, 'index'])->name('index');
    Route::get('/{requestSacco}', [AdminRequestSaccoController::class, 'show'])->name('show');
    Route::get('/{requestSacco}/approve', [AdminRequestSaccoController::class, 'approve'])->name('approve');
    Route::post('/{requestSacco}/approve', [AdminRequestSaccoController::class, 'storeApproval'])->name('storeApproval');
    Route::get('/{requestSacco}/reject', [AdminRequestSaccoController::class, 'reject'])->name('reject');
    Route::post('/{requestSacco}/reject', [AdminRequestSaccoController::class, 'storeRejection'])->name('storeRejection');
});

