@extends('layouts.app')

@section('title', 'Tableau de bord Collecteur')

@section('styles')
<style>
    /* Responsive table styles */
    @media (max-width: 767.98px) {
        .table-responsive-custom table thead {
            display: none;
        }

        .table-responsive-custom table tbody tr {
            display: block;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 12px;
            background: #fff;
        }

        .table-responsive-custom table tbody td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-responsive-custom table tbody td:last-child {
            border-bottom: none;
        }

        .table-responsive-custom table tbody td::before {
            content: attr(data-label);
            font-weight: 600;
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row mb-4">
        <div class="col-12 col-md-8">
            <h1 class="h3 mb-0">Tableau de bord Collecteur</h1>
            <p class="text-muted">
                Bienvenue, <strong>{{ $collector->name }}</strong> |
                SACCO: {{ $sacco->name }} |
                Zones: {{ $zoneNames ?: 'Aucune zone assignée' }}
            </p>
        </div>
        <div class="col-12 col-md-4 text-md-end mt-3 mt-md-0">
            <span class="badge bg-primary fs-6 px-3 py-2">
                <i class="bi bi-person-badge me-1"></i> Rôle: Collecteur
            </span>
        </div>
    </div>

    <!-- KPI Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Zones Count -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">{{ __('zones_count') }}</p>
                            <h2 class="mb-0 fw-bold text-primary">{{ number_format($zonesCount) }}</h2>
                        </div>
                        <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-map text-primary fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Members in Zones Count -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">{{ __('members_in_zones') }}</p>
                            <h2 class="mb-0 fw-bold text-info">{{ number_format($memberCount) }}</h2>
                        </div>
                        <div class="bg-info bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-people text-info fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Late Members Count -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">{{ __('late_members_count') }}</p>
                            <h2 class="mb-0 fw-bold text-danger">{{ number_format($lateMembersCount) }}</h2>
                        </div>
                        <div class="bg-danger bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Members Assigned (Legacy) -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Membres assignés</p>
                            <h2 class="mb-0 fw-bold">{{ number_format($memberCount) }}</h2>
                        </div>
                        <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-people text-primary fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <!-- Today's Loan Collections -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Collectes d'aujourd'hui (Prêts)</p>
                            <h2 class="mb-0 fw-bold text-success">
                                {{ number_format($todayCollections, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-success bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-cash-stack text-success fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Deposits -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Dépôts d'aujourd'hui</p>
                            <h2 class="mb-0 fw-bold text-info">
                                {{ number_format($todayDeposits, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-info bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-bank text-info fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Withdrawals -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Retraits d'aujourd'hui</p>
                            <h2 class="mb-0 fw-bold text-warning">
                                {{ number_format($todayWithdrawals, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-cash text-warning fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty placeholder for grid alignment -->
        <div class="col-6 col-xl-3 d-none d-xl-block"></div>
    </div>

    <!-- Monthly Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Collectes du mois (Prêts)</p>
                            <h2 class="mb-0 fw-bold text-success">
                                {{ number_format($monthlyCollections, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-success bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-calendar-check text-success fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Dépôts du mois</p>
                            <h2 class="mb-0 fw-bold text-info">
                                {{ number_format($monthlyDeposits, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-info bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-calendar-check text-info fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Retraits du mois</p>
                            <h2 class="mb-0 fw-bold text-warning">
                                {{ number_format($monthlyWithdrawals, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-calendar-check text-warning fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small">Total Épargne (Mois)</p>
                            <h2 class="mb-0 fw-bold">
                                {{ number_format($monthlyDeposits - $monthlyWithdrawals, 0, ',', ' ') }} {{ $sacco->primary_currency ?? 'CDF' }}
                            </h2>
                        </div>
                        <div class="bg-dark bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-graph-up text-dark fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Recent Transactions -->
    <div class="row">
        <!-- Quick Actions -->
        <div class="col-12 col-lg-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0">
                    <h5 class="mb-0">Actions rapides</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('collector.payments.collect') }}" class="btn btn-primary btn-lg">
                            <i class="bi bi-credit-card-2-front me-2"></i> Collecter paiements (Prêts)
                        </a>
                        <a href="{{ route('collector.savings.create') }}" class="btn btn-success btn-lg">
                            <i class="bi bi-bank me-2"></i> Enregistrer épargne (Dépôt/Retrait)
                        </a>
                        <a href="{{ route('collector.transactions.index') }}" class="btn btn-outline-secondary btn-lg">
                            <i class="bi bi-clock-history me-2"></i> Historique transactions
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="col-12 col-lg-8 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Transactions récentes</h5>
                    <a href="{{ route('collector.transactions.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                </div>
                <div class="card-body p-0">
                    @if($recentTransactions->isEmpty())
                        <div class="text-center py-5">
                            <i class="bi bi-inbox text-muted fs-1"></i>
                            <p class="text-muted mt-2">Aucune transaction récente</p>
                        </div>
                    @else
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th data-label="Date">Date</th>
                                        <th data-label="Type">Type</th>
                                        <th data-label="Membre">Membre</th>
                                        <th class="text-end" data-label="Montant">Montant</th>
                                        <th data-label="Référence">Référence</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentTransactions as $txn)
                                    <tr>
                                        <td class="small" data-label="Date">{{ $txn['date'] }}</td>
                                        <td data-label="Type">
                                            @if($txn['type'] === 'loan_repayment')
                                                <span class="badge bg-success">Remboursement</span>
                                            @elseif($txn['type'] === 'deposit')
                                                <span class="badge bg-info">Dépôt</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Retrait</span>
                                            @endif
                                        </td>
                                        <td data-label="Membre">{{ $txn['member'] }}</td>
                                        <td class="text-end fw-bold" data-label="Montant">
                                            {{ number_format($txn['amount'], 0, ',', ' ') }} {{ $txn['currency'] }}
                                        </td>
                                        <td class="small text-muted" data-label="Référence">{{ $txn['reference'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection