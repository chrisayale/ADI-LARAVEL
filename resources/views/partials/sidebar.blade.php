<nav class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header text-center py-3 px-3 border-bottom border-white-10">
        <div class="d-flex align-items-center justify-content-center mb-2">
            <img src="{{ asset('logo-small.png?v=2') }}" alt="ADI-digital" class="d-block" style="width: 48px; height: 48px;">
        </div>
        <h6 class="mb-0 fw-bold text-white" style="font-size: 14px;">{{ auth()->check() ? auth()->user()->name : 'Guest' }}</h6>
        @if(auth()->check() && auth()->user()->membership_number)
            <small class="text-white-50 d-block mt-1" style="font-size: 11px;">{{ auth()->user()->membership_number }}</small>
        @endif
        <small class="text-white-50 d-block mt-1" style="font-size: 11px;">
            @if(auth()->check())
                @if(auth()->user()->hasRole('admin'))
                    {{ __('admin') }}
                @elseif(auth()->user()->hasRole('treasurer'))
                    {{ __('treasurer') }}
                @elseif(auth()->user()->hasRole('collector'))
                    {{ __('collector') }}
                @elseif(auth()->user()->hasRole('boss'))
                    {{ __('boss') }}
                @elseif(auth()->user()->hasRole('super_admin'))
                    {{ __('super_admin') }}
                @else
                    {{ __('member') }}
                @endif
            @else
                {{ __('guest') }}
            @endif
        </small>
        <!-- SACCO Indicator for Admin/Treasurer in sidebar header -->
        @if(auth()->check() && (auth()->user()->hasRole('admin') || auth()->user()->hasRole('treasurer')))
        <div class="mt-2">
            @if(auth()->user()->sacco)
            <div class="d-flex align-items-center justify-content-center gap-1 flex-wrap">
                <span class="badge bg-success bg-opacity-10 text-success fw-medium px-2 py-1" style="font-size: 0.65rem;">
                    <i class="fas fa-building me-1"></i>{{ __('active_sacco') }}
                </span>
                <span class="badge bg-light text-dark fw-medium px-2 py-1" style="font-size: 0.65rem;">
                    {{ auth()->user()->sacco->name }}
                    @if(auth()->user()->sacco->code)
                    <span class="ms-1 badge bg-success" style="font-size: 0.55rem;">{{ auth()->user()->sacco->code }}</span>
                    @endif
                </span>
            </div>
            @else
            <span class="badge bg-warning text-dark fw-medium px-2 py-1" style="font-size: 0.65rem;">
                <i class="fas fa-building me-1"></i>{{ __('no_sacco_assigned') }}
            </span>
            @endif
        </div>
        @endif
    </div>

    <!-- Scrollable Navigation Menu -->
    <div class="sidebar-menu py-2">
        <ul class="nav flex-column">
            <!-- DASHBOARD - Common -->
            <li class="nav-item">
                @if(auth()->check() && auth()->user()->hasRole('admin'))
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                       href="{{ route('admin.dashboard') }}">
                        <i class="fas fa-chart-pie me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('dashboard') }}</span>
                    </a>
                @elseif(auth()->check() && auth()->user()->hasRole('treasurer'))
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.dashboard') ? 'active' : '' }}"
                       href="{{ route('treasurer.dashboard') }}">
                        <i class="fas fa-chart-pie me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('dashboard') }}</span>
                    </a>
                @elseif(auth()->check() && auth()->user()->hasRole('collector'))
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('collector.dashboard') ? 'active' : '' }}"
                       href="{{ route('collector.dashboard') }}">
                        <i class="fas fa-tachometer-alt me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('dashboard') }}</span>
                    </a>
                @elseif(auth()->check())
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.dashboard', 'boss.dashboard', 'dashboard') ? 'active' : '' }}"
                       href="{{ route('dashboard') }}">
                        <i class="fas fa-chart-pie me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('dashboard') }}</span>
                    </a>
                @else
                    <!-- No dashboard for guests -->
                @endif
            </li>

            @if(auth()->check() && auth()->user()->hasRole('admin'))
                <!-- ADMIN MENU -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('core_management') }}</small>
                </li>

                <!-- Users -->
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
                       href="{{ route('admin.users.index') }}">
                        <i class="fas fa-users me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('users') }}</span>
                        @php
                            $pendingUsers = \App\Models\User::where('status', 'pending')
                                ->where('sacco_id', auth()->user()->sacco_id ?? 1)
                                ->count();
                        @endphp
                        @if($pendingUsers > 0)
                            <span class="sidebar-badge">{{ $pendingUsers }}</span>
                        @endif
                    </a>
                </li>

                <!-- Business activities of the members -->
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.activities.*') ? 'active' : '' }}"
                       href="{{ route('admin.activities.edit') }}">
                        <i class="fas fa-store me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('biz_title') }}</span>
                    </a>
                </li>

                <!-- Membership cards -->
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.cards.*') ? 'active' : '' }}"
                       href="{{ route('admin.cards.index') }}">
                        <i class="fas fa-id-card me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('mk_title') }}</span>
                        @php
                            $cardsToPrint = \App\Models\User::inCurrentSacco()->role('member')->where('status', 'active')
                                ->whereHas('card', fn ($cards) => $cards->inState('to_print', 0))->count();
                        @endphp
                        @if($cardsToPrint > 0)
                            <span class="sidebar-badge">{{ $cardsToPrint }}</span>
                        @endif
                    </a>
                </li>

                <!-- Collectors -->
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.collectors.*') ? 'active' : '' }}"
                       href="{{ route('admin.collectors.index') }}">
                        <i class="fas fa-user-tie me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('collectors_management') }}</span>
                        @php
                            $totalCollectors = \App\Models\User::role('collector')
                                ->where('sacco_id', auth()->user()->sacco_id ?? 1)
                                ->count();
                        @endphp
                        @if($totalCollectors > 0)
                            <span class="sidebar-badge">{{ $totalCollectors }}</span>
                        @endif
                    </a>
                </li>

                <!-- Zone Management -->
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.zones.*') ? 'active' : '' }}"
                       href="{{ route('admin.zones.index') }}">
                        <i class="fas fa-map-marked-alt me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('zone_management') }}</span>
                        @php
                            $totalZones = \App\Models\Zone::where('sacco_id', auth()->user()->sacco_id ?? 1)->count();
                        @endphp
                        @if($totalZones > 0)
                            <span class="sidebar-badge">{{ $totalZones }}</span>
                        @endif
                    </a>
                </li>

                @if(offers('credit'))
                <!-- Loan Management - Flat structure -->
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.index') ? 'active' : '' }}"
                       href="{{ route('admin.loans.index') }}">
                        <i class="fas fa-hand-holding-usd me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('all_loans') }}</span>
                        @if($countDemandes > 0)
                            <span class="sidebar-badge bg-primary">{{ $countDemandes }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.applications') ? 'active' : '' }}"
                       href="{{ route('admin.loans.applications') }}">
                        <i class="fas fa-file-alt me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('applications') }}</span>
                        @if($countPending + $countUnderReview > 0)
                            <span class="sidebar-badge bg-info">{{ $countPending + $countUnderReview }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.pending') ? 'active' : '' }}"
                       href="{{ route('admin.loans.pending') }}">
                        <i class="fas fa-clock me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('pending') }}</span>
                        @if($countPending > 0)
                            <span class="sidebar-badge bg-warning">{{ $countPending }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.under-verification') ? 'active' : '' }}"
                       href="{{ route('admin.loans.under-verification') }}">
                        <i class="fas fa-search me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('under_verification') }}</span>
                        @if($countUnderReview > 0)
                            <span class="sidebar-badge bg-info">{{ $countUnderReview }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.verified') ? 'active' : '' }}"
                       href="{{ route('admin.loans.verified') }}">
                        <i class="fas fa-check-circle me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('verified') }}</span>
                        @if($countVerified > 0)
                            <span class="sidebar-badge bg-success">{{ $countVerified }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.approved') ? 'active' : '' }}"
                       href="{{ route('admin.loans.approved') }}">
                        <i class="fas fa-thumbs-up me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('approved') }}</span>
                        @if($countApproved > 0)
                            <span class="sidebar-badge bg-success">{{ $countApproved }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.disbursed') ? 'active' : '' }}"
                       href="{{ route('admin.loans.disbursed') }}">
                        <i class="fas fa-money-bill-wave me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('disbursed') }}</span>
                        @if($countDisbursed > 0)
                            <span class="sidebar-badge bg-primary">{{ $countDisbursed }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.completed') ? 'active' : '' }}"
                       href="{{ route('admin.loans.completed') }}">
                        <i class="fas fa-check-double me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('completed') }}</span>
                        @if($countCompleted > 0)
                            <span class="sidebar-badge bg-secondary">{{ $countCompleted }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.loans.defaulters') ? 'active' : '' }}"
                       href="{{ route('admin.loans.defaulters') }}">
                        <i class="fas fa-exclamation-triangle me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('defaulters') }}</span>
                        @if($countDefault > 0)
                            <span class="sidebar-badge bg-danger">{{ $countDefault }}</span>
                        @endif
                    </a>
                </li>

                @endif

                <!-- Payments - Flat structure -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('payments') }}</small>
                </li>

                @if(offers('credit'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.payments.collect') ? 'active' : '' }}"
                       href="{{ route('admin.payments.collect') }}">
                        <i class="fas fa-hand-holding-usd me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('collect_payment') }}</span>
                    </a>
                </li>
                @endif

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.payments.history') ? 'active' : '' }}"
                       href="{{ route('admin.payments.history') }}">
                        <i class="fas fa-history me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('payment_history') }}</span>
                    </a>
                </li>

                @if(offers('savings'))
                <!-- Savings - Flat structure -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('savings') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.savings.index') ? 'active' : '' }}"
                       href="{{ route('admin.savings.index') }}">
                        <i class="fas fa-list me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('all_transactions') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.savings.deposits') ? 'active' : '' }}"
                       href="{{ route('admin.savings.deposits') }}">
                        <i class="fas fa-arrow-down me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('deposits') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.savings.withdrawals') ? 'active' : '' }}"
                       href="{{ route('admin.savings.withdrawals') }}">
                        <i class="fas fa-arrow-up me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('withdrawals') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.savings.create') ? 'active' : '' }}"
                       href="{{ route('admin.savings.create') }}">
                        <i class="fas fa-plus-circle me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('add_transaction') }}</span>
                    </a>
                </li>

                @endif

                @if(auth()->check() && auth()->user()->hasRole('super_admin'))
                <!-- SACCO Requests (Super Admin only) -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('sacco_requests') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.request-sacco.index') ? 'active' : '' }}"
                       href="{{ route('admin.request-sacco.index') }}">
                        <i class="fas fa-file-alt me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('sacco_requests_management') }}</span>
                        @php $pendingSaccoRequests = \App\Models\RequestSacco::where('status', 'pending')->count(); @endphp
                        @if($pendingSaccoRequests > 0)
                            <span class="sidebar-badge">{{ $pendingSaccoRequests }}</span>
                        @endif
                    </a>
                </li>

                <!-- Gestion des SACCOs (Super Admin only) -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('sacco_management') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.sacos.index') ? 'active' : '' }}"
                       href="{{ route('admin.sacos.index') }}">
                        <i class="fas fa-university me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('saccos') }}</span>
                        @php
                            $totalSacos = \App\Models\Sacco::count();
                            $activeSacos = \App\Models\Sacco::where('status', 'active')->count();
                        @endphp
                        <span style="font-size: 11px; opacity: 0.8;">{{ $activeSacos }}/{{ $totalSacos }} {{ __('active') }}</span>
                    </a>
                </li>
                @endif

                @if(offers('avec') || offers('tontine'))
                <!-- AVEC and tontines -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('gr_menu') }}</small>
                </li>
                @endif
                @if(offers('avec'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('avec.*') ? 'active' : '' }}"
                       href="{{ route('avec.index') }}">
                        <i class="fas fa-people-group me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('av_title') }}</span>
                    </a>
                </li>
                @endif
                @if(offers('tontine'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('tontines.*') ? 'active' : '' }}"
                       href="{{ route('tontines.index') }}">
                        <i class="fas fa-rotate me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('tn_title') }}</span>
                    </a>
                </li>
                @endif

                @if(offers('savings') || offers('credit'))
                <!-- Reports -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('reports_analytics') }}</small>
                </li>

                @if(offers('savings'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.reports.savings') ? 'active' : '' }}"
                       href="{{ route('admin.reports.savings') }}">
                        <i class="fas fa-chart-line me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('savings_report') }}</span>
                    </a>
                </li>
                @endif

                @if(offers('credit'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.reports.loans') ? 'active' : '' }}"
                       href="{{ route('admin.reports.loans') }}">
                        <i class="fas fa-chart-bar me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('loans_report') }}</span>
                    </a>
                </li>
                @endif

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.reports.financial-summary') ? 'active' : '' }}"
                       href="{{ route('admin.reports.financial-summary') }}">
                        <i class="fas fa-file-invoice-dollar me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('financial_summary') }}</span>
                    </a>
                </li>

                @endif
            @elseif(auth()->check() && auth()->user()->hasRole('treasurer'))
                @if(offers('credit'))
                <!-- TREASURER MENU - Flat structure -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('loan_operations') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.repayments.collect') ? 'active' : '' }}"
                       href="{{ route('treasurer.repayments.collect') }}">
                        <i class="fas fa-hand-holding-usd me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('collect_payment') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.repayments.index') ? 'active' : '' }}"
                       href="{{ route('treasurer.repayments.index') }}">
                        <i class="fas fa-history me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('payment_history') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.loans.assigned') ? 'active' : '' }}"
                       href="{{ route('treasurer.loans.assigned') }}">
                        <i class="fas fa-tasks me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('assigned_loans') }}</span>
                        @if(auth()->check())
                            @php
                                $assignedLoans = \App\Models\LoanApplication::where('treasurer_id', auth()->id())
                                    ->whereIn('status', ['disbursed', 'approved'])
                                    ->count();
                            @endphp
                        @else
                            @php
                                $assignedLoans = 0;
                            @endphp
                        @endif
                        @if($assignedLoans > 0)
                            <span class="sidebar-badge bg-primary">{{ $assignedLoans }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-section mt-2 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('verifications') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.verifications.pending') ? 'active' : '' }}"
                       href="{{ route('treasurer.verifications.pending') }}">
                        <i class="fas fa-clock me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('pending') }}</span>
                        @php $pendingVerifications = \App\Models\LoanApplication::where('treasurer_id', auth()->id())->where('status', 'under_verification')->count(); @endphp
                        @if($pendingVerifications > 0)
                            <span class="sidebar-badge bg-warning">{{ $pendingVerifications }}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.verifications.verified') ? 'active' : '' }}"
                       href="{{ route('treasurer.verifications.verified') }}">
                        <i class="fas fa-check me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('verified') }}</span>
                        @if($countVerified > 0)
                            <span class="sidebar-badge bg-success">{{ $countVerified }}</span>
                        @endif
                    </a>
                </li>

                @endif

                @if(offers('savings'))
                <!-- Savings Section -->
                <li class="nav-section mt-2 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('savings') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.savings.transactions') ? 'active' : '' }}"
                       href="{{ route('treasurer.savings.transactions') }}">
                        <i class="fas fa-list me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('all_transactions') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.savings.deposits') ? 'active' : '' }}"
                       href="{{ route('treasurer.savings.deposits') }}">
                        <i class="fas fa-arrow-down me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('deposits') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.savings.withdrawals') ? 'active' : '' }}"
                       href="{{ route('treasurer.savings.withdrawals') }}">
                        <i class="fas fa-arrow-up me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('withdrawals') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('treasurer.savings.create') ? 'active' : '' }}"
                       href="{{ route('treasurer.savings.create') }}">
                        <i class="fas fa-plus-circle me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('add_transaction') }}</span>
                    </a>
                </li>

@endif

                                @if(offers('avec') || offers('tontine'))
                <!-- AVEC and tontines -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('gr_menu') }}</small>
                </li>
                @endif
                @if(offers('avec'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('avec.*') ? 'active' : '' }}"
                       href="{{ route('avec.index') }}">
                        <i class="fas fa-people-group me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('av_title') }}</span>
                    </a>
                </li>
                @endif
                @if(offers('tontine'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('tontines.*') ? 'active' : '' }}"
                       href="{{ route('tontines.index') }}">
                        <i class="fas fa-rotate me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('tn_title') }}</span>
                    </a>
                </li>
                @endif

            @elseif(auth()->check() && auth()->user()->hasRole('collector'))
                <!-- COLLECTOR MENU - Restricted to essential functions -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('collection_operations') }}</small>
                </li>

                @if(offers('credit'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('collector.payments.collect') ? 'active' : '' }}"
                       href="{{ route('collector.payments.collect') }}">
                        <i class="fas fa-hand-holding-usd me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('collect_payment') }}</span>
                    </a>
                </li>
                @endif

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('collector.members.*') ? 'active' : '' }}"
                       href="{{ route('collector.members.index') }}">
                        <i class="fas fa-users me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('cp_members') }}</span>
                        @php
                            $collector = auth()->user();
                            $zoneIds = $collector->zones()->pluck('zones.id')->toArray();
                            $memberCount = \App\Models\User::where('sacco_id', $collector->sacco_id ?? 1)
                                ->where('status', 'active')
                                ->whereHas('roles', function ($q) { $q->where('name', 'member'); })
                                ->whereIn('zone_id', $zoneIds)
                                ->count();
                        @endphp
                        @if($memberCount > 0)
                            <span class="sidebar-badge">{{ $memberCount }}</span>
                        @endif
                    </a>
                </li>

                @if(offers('savings'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('collector.savings.create') ? 'active' : '' }}"
                       href="{{ route('collector.savings.create') }}">
                        <i class="fas fa-plus-circle me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('cp_saving') }}</span>
                    </a>
                </li>
                @endif

                <li class="nav-section mt-2 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('my_activity') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('collector.transactions.index') ? 'active' : '' }}"
                       href="{{ route('collector.transactions.index') }}">
                        <i class="fas fa-history me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('cp_records') }}</span>
                    </a>
                </li>

            @elseif(auth()->check() && auth()->user()->hasRole('super_admin'))
                <!-- SUPER ADMIN MENU -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('sd_platform') }}</small>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('admin.request-sacco.*', 'super-admin.request-sacco.*') ? 'active' : '' }}" href="{{ route('admin.request-sacco.index') }}">
                        <i class="fas fa-file-alt me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('sacco_requests') }}</span>
                        @php $pendingSaccoRequests = \App\Models\RequestSacco::where('status', 'pending')->count(); @endphp
                        @if($pendingSaccoRequests > 0)
                            <span class="sidebar-badge">{{ $pendingSaccoRequests }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('super-admin.sacos.*', 'admin.sacos.*') && ! request()->routeIs('super-admin.sacos.create') ? 'active' : '' }}" href="{{ route('super-admin.sacos.index') }}">
                        <i class="fas fa-university me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('saccos') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('super-admin.sacos.create') ? 'active' : '' }}" href="{{ route('super-admin.sacos.create') }}">
                        <i class="fas fa-plus-circle me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('sd_create') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('super-admin.whatsapp.*') ? 'active' : '' }}" href="{{ route('super-admin.whatsapp.index') }}">
                        <i class="fab fa-whatsapp me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">WhatsApp</span>
                    </a>
                </li>

            @elseif(auth()->user()?->hasRole('member'))
                <!-- MEMBER MENU - Flat structure -->
                @if(offers('savings'))
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('my_savings') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.savings.my-savings') ? 'active' : '' }}"
                       href="{{ route('member.savings.my-savings') }}">
                        <i class="fas fa-piggy-bank me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('my_savings') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.savings.transactions') ? 'active' : '' }}"
                       href="{{ route('member.savings.transactions') }}">
                        <i class="fas fa-history me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('transaction_history') }}</span>
                    </a>
                </li>

                @endif
                @if(offers('credit'))
                <li class="nav-section mt-2 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('my_loans') }}</small>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.loans.my-loans') ? 'active' : '' }}"
                       href="{{ route('member.loans.my-loans') }}">
                        <i class="fas fa-hand-holding-usd me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('my_loans') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.loans.apply') ? 'active' : '' }}"
                       href="{{ route('member.loans.apply') }}">
                        <i class="fas fa-file-invoice me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('apply_for_loan') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.loans.applications') ? 'active' : '' }}"
                       href="{{ route('member.loans.applications') }}">
                        <i class="fas fa-clipboard-list me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('my_applications') }}</span>
                    </a>
                </li>
                @endif
                @if(offers('avec') || offers('tontine'))
                <!-- AVEC and tontines -->
                <li class="nav-section mt-3 mb-1 px-3">
                    <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('gr_menu') }}</small>
                </li>
                @endif
                @if(offers('avec'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.avec') ? 'active' : '' }}"
                       href="{{ route('member.avec') }}">
                        <i class="fas fa-people-group me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('av_mine') }}</span>
                    </a>
                </li>
                @endif
                @if(offers('tontine'))
                <li class="nav-item">
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.tontines') ? 'active' : '' }}"
                       href="{{ route('member.tontines') }}">
                        <i class="fas fa-rotate me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('tn_mine') }}</span>
                    </a>
                </li>
                @endif

            @endif

            <!-- PROFILE - Common for all -->
            <li class="nav-section mt-3 mb-1 px-3">
                <small class="text-uppercase text-white-50 fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('account') }}</small>
            </li>

            <li class="nav-item">
                @if(auth()->check() && auth()->user()->hasRole('member'))
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('member.profile.edit') ? 'active' : '' }}"
                       href="{{ route('member.profile.edit') }}">
                        <i class="fas fa-user me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('my_profile') }}</span>
                    </a>
                @else
                    <a class="nav-link py-2 px-3 {{ request()->routeIs('profile.show') ? 'active' : '' }}"
                       href="{{ route('profile.show') }}">
                        <i class="fas fa-user me-2" style="width: 20px; font-size: 14px;"></i>
                        <span style="font-size: 13px;">{{ __('my_profile') }}</span>
                    </a>
                @endif
            </li>
        </ul>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer mt-auto p-2 border-top border-white-10">
        <form method="POST" action="{{ route('logout') }}" class="w-100">
            @csrf
            <button type="submit" class="btn btn-outline-light w-100 d-flex align-items-center justify-content-center py-2"
                    style="font-size: 13px; border-color: rgba(255, 255, 255, 0.2);">
                <i class="fas fa-sign-out-alt me-2" style="font-size: 12px;"></i>
                <span>{{ __('logout') }}</span>
            </button>
        </form>
    </div>
</nav>

<style>
    /* Sidebar Variables */
    :root {
        --sidebar-width: 280px;
        --sidebar-bg: #063d20;
        --sidebar-border: rgba(255, 255, 255, 0.1);
        --sidebar-text: rgba(255, 255, 255, 0.9);
        --sidebar-hover: rgba(255, 255, 255, 0.12);
        --sidebar-active: rgba(255, 255, 255, 0.18);
        --sidebar-transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Sidebar Container */
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: var(--sidebar-width);
        height: 100vh;
        background: var(--sidebar-bg);
        box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
        z-index: 1050;
        transform: translateX(-100%);
        transition: var(--sidebar-transition);
        display: flex;
        flex-direction: column;
        overflow-y: auto;
        overflow-x: hidden;
    }

    @media (min-width: 992px) {
        .sidebar {
            transform: translateX(0);
        }
    }

    .sidebar.show {
        transform: translateX(0);
    }

    /* Sidebar Header */
    .sidebar-header {
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--sidebar-border) !important;
        padding: 0.5rem 0.75rem !important;
        flex-shrink: 0;
    }

    .avatar {
        background: rgba(255, 255, 255, 0.9) !important;
        color: #146c43 !important;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    /* Navigation Menu */
    .sidebar-menu {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .sidebar-menu::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar-menu::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
    }

    .sidebar-menu::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 2px;
    }

    .nav-section {
        opacity: 0.7;
    }

    /* Navigation Links */
    .nav-item {
        margin: 0.125rem 0.5rem;
    }

    .nav-link {
        color: var(--sidebar-text);
        padding: 0.5rem 0.75rem;
        border-radius: 6px;
        transition: var(--sidebar-transition);
        display: flex;
        align-items: center;
        text-decoration: none;
        border: 1px solid transparent;
        width: 100%;
    }

    .nav-link:hover {
        background: var(--sidebar-hover);
        color: white;
        border-color: rgba(255, 255, 255, 0.15);
    }

    .nav-link.active {
        background: var(--sidebar-active);
        color: white;
        font-weight: 600;
        border-left: 3px solid #ffd700;
    }

    .nav-link i {
        min-width: 20px;
        opacity: 0.8;
    }

    .nav-link:hover i,
    .nav-link.active i {
        opacity: 1;
    }

    /* Sidebar Badge */
    .sidebar-badge {
        margin-left: auto;
        font-size: 10px;
        padding: 2px 6px;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
        font-weight: 600;
        background-color: #ffc107;
        color: #000;
    }

    /* Sidebar Badge Color Variants */
    .sidebar-badge.bg-primary {
        background-color: #0d6efd !important;
        color: #fff !important;
    }

    .sidebar-badge.bg-success {
        background-color: #198754 !important;
        color: #fff !important;
    }

    .sidebar-badge.bg-danger {
        background-color: #dc3545 !important;
        color: #fff !important;
    }

    .sidebar-badge.bg-warning {
        background-color: #ffc107 !important;
        color: #000 !important;
    }

    .sidebar-badge.bg-info {
        background-color: #0dcaf0 !important;
        color: #000 !important;
    }

    .sidebar-badge.bg-secondary {
        background-color: #6c757d !important;
        color: #fff !important;
    }

    .sidebar-badge.bg-success.bg-opacity-25.text-success {
        background-color: rgba(25, 135, 84, 0.25) !important;
        color: #198754 !important;
    }

    /* Sidebar Footer */
    .sidebar-footer {
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(5px);
        border-top: 1px solid var(--sidebar-border) !important;
        flex-shrink: 0;
        padding: 0.5rem !important;
    }

    .btn-outline-light {
        border-color: rgba(255, 255, 255, 0.25);
        color: rgba(255, 255, 255, 0.8);
    }

    .btn-outline-light:hover {
        background-color: rgba(255, 255, 255, 0.1);
        border-color: white;
        color: white;
    }

    /* Text utilities */
    .text-white-50 {
        color: rgba(255, 255, 255, 0.5) !important;
    }

    .border-white-10 {
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    /* Mobile */
    @media (max-width: 991.98px) {
        .sidebar {
            width: 280px;
            z-index: 1060;
        }
    }
</style>
