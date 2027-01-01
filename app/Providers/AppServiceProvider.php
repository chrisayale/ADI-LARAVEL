<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\LoanApplication;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // TrustProxies handles HTTPS detection from Render's proxy headers
        // URL::forceScheme('https'); // Disabled - let TrustProxies handle it

        \App\Services\WhatsApp\Notifier::listen();
        \App\Services\WhatsApp\Movements::listen();

        // View Composer for sidebar loan counts
        View::composer('partials.sidebar', function ($view) {
            if (Auth::check() && (Auth::user()->hasRole('admin') || Auth::user()->hasRole('treasurer'))) {
                $saccoId = Auth::user()->sacco_id;

                $loanCounts = [
                    'countDemandes' => LoanApplication::where('sacco_id', $saccoId)->whereIn('status', LoanApplication::GRANTED)->count(),
                    'countPending' => LoanApplication::where('sacco_id', $saccoId)->where('status', 'pending')->count(),
                    'countUnderReview' => LoanApplication::where('sacco_id', $saccoId)->where('status', 'under_verification')->count(),
                    'countVerified' => LoanApplication::where('sacco_id', $saccoId)->where('status', 'verified')->count(),
                    'countApproved' => LoanApplication::where('sacco_id', $saccoId)->where('status', 'approved')->count(),
                    'countDisbursed' => LoanApplication::where('sacco_id', $saccoId)->where('status', 'disbursed')->count(),
                    'countCompleted' => LoanApplication::where('sacco_id', $saccoId)->where('status', 'completed')->count(),
                    'countDefault' => LoanApplication::where('sacco_id', $saccoId)->late()->count(),
                ];

                $view->with($loanCounts);
            } else {
                $view->with([
                    'countDemandes' => 0,
                    'countPending' => 0,
                    'countUnderReview' => 0,
                    'countVerified' => 0,
                    'countApproved' => 0,
                    'countDisbursed' => 0,
                    'countCompleted' => 0,
                    'countDefault' => 0,
                ]);
            }
        });
    }
}
