@extends('layouts.app')

@section('title', __('make_deposit_withdrawal'))

@section('content')
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-piggy-bank"></i> {{ __('make_deposit_withdrawal') }}
        </h1>
        <a href="{{ route('collector.dashboard') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> {{ __('back_to_collection') }}
        </a>
    </div>

    <!-- Error Message -->
    @if($errors->any())
        <div class="alert alert-danger">
            <h5 class="alert-heading">{{ __('validation_errors') }}:</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <!-- Member Selection Column -->
        <div class="col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('select_member') }}</h6>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="member_search" class="mb-0">{{ __('search_member') }}</label>
                            <button type="button" class="btn btn-primary btn-sm d-flex align-items-center gap-1 px-3 py-2 shadow-sm rounded-pill" id="btn-qr-scanner"
                                    title="{{ __('scan_qr_code_title') }}" data-bs-toggle="tooltip"
                                    style="min-width: auto;">
                                <i class="fas fa-qrcode"></i>
                                <span class="d-none d-sm-inline">{{ __('scan_qr_code') }}</span>
                            </button>
                        </div>
                        <select class="form-control select2" id="user_id" name="member_id" style="width: 100%;">
                            <option value="">{{ __('select_a_member') }}</option>
                            @foreach($members as $member)
                                <option value="{{ $member->id }}"
                                    data-membership="{{ $member->membership_number }}"
                                    data-email="{{ $member->email }}"
                                    data-phone="{{ $member->phone_number }}"
                                    data-zone="{{ $member->collection_zone }}"
                                    {{ old('member_id') == $member->id ? 'selected' : '' }}>
                                    {{ $member->name }} ({{ $member->membership_number ?? __('no_number') }}) - {{ $member->collection_zone ?? __('no_zone') }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            {{ __('scan_qr_or_manual') }}
                        </div>
                        @error('member_id')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Member Details Card (shown when member selected) -->
                    <div id="member-details-card" class="mt-3" style="display: none;">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="font-weight-bold">{{ __('member_details') }}</h6>
                                <hr class="mt-0">
                                <div id="member-details">
                                    <p class="mb-1"><strong>{{ __('name') }}:</strong> <span id="detail-name"></span></p>
                                    <p class="mb-1"><strong>{{ __('membership_number') }}:</strong> <span id="detail-membership"></span></p>
                                    <p class="mb-1"><strong>{{ __('email') }}:</strong> <span id="detail-email"></span></p>
                                    <p class="mb-1"><strong>{{ __('phone') }}:</strong> <span id="detail-phone"></span></p>
                                    <p class="mb-1"><strong>{{ __('collection_zone') }}:</strong> <span id="detail-zone"></span></p>
                                    <hr>
                                    <p class="mb-1"><strong>{{ __('current_balance') }}:</strong> <span class="h5 text-success" id="current-balance">{{ $sacco->primary_currency ?? 'CDF' }} 0.00</span></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Transactions Card -->
                    <div id="recent-transactions-card" class="card shadow mb-4" style="display: none;">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_transactions') }}</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>{{ __('date') }}</th>
                                            <th>{{ __('type') }}</th>
                                            <th>{{ __('amount') }}</th>
                                            <th>{{ __('balance') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody id="recent-transactions-body">
                                        <tr>
                                            <td colspan="4" class="text-center py-3 text-muted">
                                                {{ __('no_recent_transactions') }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction Form Column -->
        <div class="col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('transaction_details') }}</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('collector.savings.store') }}" id="transactionForm">
                        @csrf
                        <input type="hidden" id="selected_user_id" name="member_id" value="{{ old('member_id') }}">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="transaction_type">{{ __('transaction_type') }} <span class="text-danger">*</span></label>
                                <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                                    <label class="btn btn-outline-success {{ old('transaction_type') == 'deposit' ? 'active' : '' }}">
                                        <input type="radio" name="transaction_type" id="deposit" value="deposit"
                                            {{ old('transaction_type', 'deposit') == 'deposit' ? 'checked' : '' }} autocomplete="off">
                                        <i class="fas fa-arrow-down mr-1"></i> {{ __('deposit') }}
                                    </label>
                                    <label class="btn btn-outline-info {{ old('transaction_type') == 'withdrawal' ? 'active' : '' }}">
                                        <input type="radio" name="transaction_type" id="withdrawal" value="withdrawal"
                                            {{ old('transaction_type') == 'withdrawal' ? 'checked' : '' }} autocomplete="off">
                                        <i class="fas fa-arrow-up mr-1"></i> {{ __('withdrawal') }}
                                    </label>
                                </div>
                                @error('transaction_type')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="amount">{{ __('amount') }} <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control @error('amount') is-invalid @enderror"
                                       id="amount" name="amount" value="{{ old('amount') }}" required min="0.01">
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="transaction_date">{{ __('transaction_date') }} <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('transaction_date') is-invalid @enderror"
                                       id="transaction_date" name="transaction_date"
                                       value="{{ old('transaction_date', date('Y-m-d')) }}" required>
                                @error('transaction_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="status">{{ __('status') }} <span class="text-danger">*</span></label>
                                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
                                    <option value="completed" {{ old('status', 'completed') == 'completed' ? 'selected' : '' }}>{{ __('approved') }} ({{ __('complete_now') }})</option>
                                    <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>{{ __('pending') }} ({{ __('requires_approval') }})</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">{{ __('select_pending_if_review') }}</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="payment_method">{{ __('payment_method') }} <span class="text-danger">*</span></label>
                                <select class="form-control @error('payment_method') is-invalid @enderror" id="payment_method" name="payment_method" required>
                                    <option value="">{{ __('select_payment_method') }}</option>
                                    <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>{{ __('cash') }}</option>
                                    <option value="mpesa" {{ old('payment_method') == 'mpesa' ? 'selected' : '' }}>{{ __('mpesa') }}</option>
                                    <option value="airtel_money" {{ old('payment_method') == 'airtel_money' ? 'selected' : '' }}>{{ __('airtel_money') }}</option>
                                    <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>{{ __('bank_transfer') }}</option>
                                    <option value="cheque" {{ old('payment_method') == 'cheque' ? 'selected' : '' }}>{{ __('cheque') }}</option>
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="transaction_reference">{{ __('transaction_reference') }}</label>
                            <input type="text" class="form-control @error('transaction_reference') is-invalid @enderror"
                                   id="transaction_reference" name="transaction_reference" value="{{ old('transaction_reference') }}" placeholder="{{ __('reference_placeholder') }}">
                            @error('transaction_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="notes">{{ __('notes_description') }}</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror"
                                      id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Transaction Summary -->
                        <div class="alert alert-info mt-3" id="transaction-summary" style="display: none;">
                            <h6 class="alert-heading">{{ __('transaction_summary') }}</h6>
                            <hr class="mt-0">
                            <div class="row">
                                <div class="col-sm-6">
                                    <p class="mb-1"><strong>{{ __('current_balance') }}:</strong> <span id="summary-current">CDF 0</span></p>
                                    <p class="mb-1"><strong>{{ __('transaction_amount') }}:</strong> <span id="summary-amount">CDF 0</span></p>
                                </div>
                                <div class="col-sm-6">
                                    <p class="mb-1"><strong>{{ __('new_balance') }}:</strong> <span id="summary-new">CDF 0</span></p>
                                    <p class="mb-1"><strong>{{ __('status') }}:</strong> <span id="summary-status">{{ __('approved') }} ({{ __('complete_now') }})</span></p>
                                </div>
                            </div>
                        </div>

                        <hr class="mt-4">

                        <div class="text-right">
                            <button type="reset" class="btn btn-secondary">{{ __('reset') }}</button>
                            <button type="submit" class="btn btn-success" id="submitBtn">
                                <i class="fas fa-save"></i> {{ __('record_transaction') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Quick Stats / Info -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('collector_zone') }}</h6>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>{{ __('zone') }}:</strong> {{ auth()->user()->collection_zone ?? __('all_zones') }}</p>
                    <p class="mb-0"><small class="text-muted">{{ __('collecting_for_members_in_zone') }}</small></p>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('quick_actions') }}</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('collector.dashboard') }}" class="btn btn-outline-primary">
                            <i class="fas fa-money-bill-wave"></i> {{ __('collect_payments') }}
                        </a>
                        <a href="{{ route('collector.transactions.index') }}" class="btn btn-outline-info">
                            <i class="fas fa-history"></i> {{ __('my_transactions') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('transaction_limits') }}</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-2"><i class="fas fa-check text-success"></i> {{ __('min_deposit') }}: {{ config('sacco.min_deposit', '100') }} {{ $sacco->primary_currency ?? 'CDF' }}</li>
                        <li class="mb-2"><i class="fas fa-check text-success"></i> {{ __('min_withdrawal') }}: {{ config('sacco.min_withdrawal', '100') }} {{ $sacco->primary_currency ?? 'CDF' }}</li>
                        <li class="mb-2"><i class="fas fa-info-circle text-info"></i> {{ __('withdrawal_requires_sufficient_balance') }}</li>
                        <li class="mb-0"><i class="fas fa-info-circle text-info"></i> {{ __('all_transactions_recorded_realtime') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* QR Scanner Modal Styles */
    #qr-reader {
        width: 100%;
        max-width: 400px;
        margin: 0 auto;
    }
    #qr-reader video {
        width: 100% !important;
        border-radius: 8px;
    }
    .qr-scanner-overlay {
        position: relative;
    }
    .qr-scanner-overlay::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        border: 3px solid rgba(78, 115, 223, 0.8);
        border-radius: 8px;
        box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);
        pointer-events: none;
        z-index: 10;
    }
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    .btn-group-toggle .btn {
        border-radius: 0.35rem !important;
        margin-right: 5px;
    }
    .btn-group-toggle .btn.active {
        background-color: #4e73df;
        border-color: #4e73df;
        color: white;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Page configuration - all dynamic data injected as JSON for safe JavaScript usage
    // Using JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT to prevent XSS and HTML entity issues
    const pageConfig = {
        saccoCurrency: {!! json_encode($sacco->primary_currency ?? 'CDF', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
        translations: {
            scanMemberQrCode: {!! json_encode(__('scan_member_qr_code'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            manualInput: {!! json_encode(__('manual_input'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            cancel: {!! json_encode(__('cancel'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            manualQrCodeEntry: {!! json_encode(__('manual_qr_code_entry'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            membershipNumberOrQr: {!! json_encode(__('membership_number_or_qr'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            enterMemberNumberOrQr: {!! json_encode(__('enter_member_number_or_qr'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            search: {!! json_encode(__('search'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            searchingMember: {!! json_encode(__('searching_member'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            memberFound: {!! json_encode(__('member_found'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            memberNotFound: {!! json_encode(__('member_not_found'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            noMemberFoundVerify: {!! json_encode(__('no_member_found_verify'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            noMemberFoundWithSearch: {!! json_encode(__('no_member_found_with_search'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            searchError: {!! json_encode(__('search_error'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            routeNotFound: {!! json_encode(__('route_not_found'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            invalidDataSent: {!! json_encode(__('invalid_data_sent'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            serverError: {!! json_encode(__('server_error'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            sessionExpired: {!! json_encode(__('session_expired'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            serverCommunicationError: {!! json_encode(__('server_communication_error'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            failedToLoadMemberDetails: {!! json_encode(__('failed_to_load_member_details'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            nA: {!! json_encode(__('n_a'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            cash: {!! json_encode(__('cash'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            pending: {!! json_encode(__('pending'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            requiresApproval: {!! json_encode(__('requires_approval'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            approved: {!! json_encode(__('approved'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            completeNow: {!! json_encode(__('complete_now'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            pleaseSelectValidMember: {!! json_encode(__('please_select_valid_member'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            insufficientBalance: {!! json_encode(__('insufficient_balance'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            currentBalance: {!! json_encode(__('current_balance'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            pleaseSelectMemberFirst: {!! json_encode(__('please_select_member_first'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            noRecentTransactions: {!! json_encode(__('no_recent_transactions'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            searchForAMember: {!! json_encode(__('search_for_a_member'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
        },
        routes: {
            findMemberQr: {!! json_encode(route('collector.payments.find-member-qr'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            getMemberDetails: {!! json_encode(route('collector.savings.get-member-details'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
        },
        csrfToken: {!! json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    };
</script>
<script>
    // QR Scanner Modal HTML (using string concatenation instead of template literals for safety)
    const qrScannerModalHtml =
        '<div class="modal fade" id="qrScannerModal" tabindex="-1" role="dialog" aria-labelledby="qrScannerModalLabel" aria-hidden="true">' +
        '    <div class="modal-dialog modal-dialog-centered" role="document">' +
        '        <div class="modal-content shadow-lg border-0 rounded-lg">' +
        '            <div class="modal-header bg-primary text-white border-0 rounded-top-lg py-3 px-4">' +
        '                <h5 class="modal-title mb-0" id="qrScannerModalLabel"><i class="fas fa-qrcode mr-2"></i>' + pageConfig.translations.scanMemberQrCode + '</h5>' +
        '                <button type="button" class="close text-white opacity-75 hover-opacity-100" data-dismiss="modal" aria-label="Close" onclick="stopQrScanner(); $(\'#qrScannerModal\').modal(\'hide\');" style="font-size: 1.5rem; line-height: 1;">' +
        '                    <span aria-hidden="true">&times;</span>' +
        '                </button>' +
        '            </div>' +
        '            <div class="modal-body p-4">' +
        '                <div id="qr-reader" class="mx-auto" style="width: 100%; max-width: 360px;"></div>' +
        '                <div class="mt-4 text-center">' +
        '                    <div class="alert alert-info" id="qr-scanner-status" style="display: none;"></div>' +
        '                    <div class="alert alert-warning" id="https-warning" style="display: none;">' +
        '                        <i class="fas fa-exclamation-triangle mr-2"></i> <strong>HTTPS requis :</strong> La caméra nécessite une connexion sécurisée (HTTPS).' +
        '                        <br>Sur localhost, utilisez <a href="#" onclick="showManualInputModal(); return false;" class="alert-link font-weight-bold">' + pageConfig.translations.manualInput + '</a> ou configurez HTTPS local.' +
        '                    </div>' +
        '                </div>' +
        '            </div>' +
        '            <div class="modal-footer border-0 bg-light rounded-bottom-lg py-3 px-4">' +
        '                <div class="w-100 d-flex justify-content-between gap-2">' +
        '                    <button type="button" class="btn btn-outline-secondary btn-lg px-4 py-2 rounded-pill shadow-sm" data-dismiss="modal" onclick="stopQrScanner(); $(\'#qrScannerModal\').modal(\'hide\');">' +
        '                        <i class="fas fa-times mr-2"></i>' + pageConfig.translations.cancel +
        '                    </button>' +
        '                    <button type="button" class="btn btn-primary btn-lg px-4 py-2 rounded-pill shadow-sm" onclick="showManualInputModal(); stopQrScanner();">' +
        '                        <i class="fas fa-keyboard mr-2"></i>' + pageConfig.translations.manualInput +
        '                    </button>' +
        '                </div>' +
        '            </div>' +
        '        </div>' +
        '    </div>' +
        '</div>';

    // Manual Input Modal HTML
    const manualInputModalHtml =
        '<div class="modal fade" id="manualInputModal" tabindex="-1" role="dialog" aria-labelledby="manualInputModalLabel" aria-hidden="true">' +
        '    <div class="modal-dialog modal-dialog-centered" role="document">' +
        '        <div class="modal-content shadow-lg border-0 rounded-lg">' +
        '            <div class="modal-header bg-secondary text-white border-0 rounded-top-lg py-3 px-4">' +
        '                <h5 class="modal-title mb-0" id="manualInputModalLabel"><i class="fas fa-keyboard mr-2"></i>' + pageConfig.translations.manualQrCodeEntry + '</h5>' +
        '                <button type="button" class="close text-white opacity-75 hover-opacity-100" data-dismiss="modal" aria-label="Close" onclick="$(\'#manualInputModal\').modal(\'hide\');" style="font-size: 1.5rem; line-height: 1;">' +
        '                    <span aria-hidden="true">&times;</span>' +
        '                </button>' +
        '            </div>' +
        '            <div class="modal-body p-4">' +
        '                <div class="form-group">' +
        '                    <label for="manual_qr_code" class="font-weight-bold text-gray-700 mb-2">' + pageConfig.translations.membershipNumberOrQr + '</label>' +
        '                    <input type="text" class="form-control form-control-lg text-center border-0 shadow-sm rounded-lg py-3" id="manual_qr_code"' +
        '                           placeholder="Ex: MEM-2024-001" autocomplete="off" autofocus' +
        '                           style="font-size: 1.25rem; letter-spacing: 0.1em;">' +
        '                    <small class="text-muted d-block mt-2">' + pageConfig.translations.enterMemberNumberOrQr + '</small>' +
        '                </div>' +
        '                <div class="alert alert-info mt-3" id="manual-input-status" style="display: none;"></div>' +
        '            </div>' +
        '            <div class="modal-footer border-0 bg-light rounded-bottom-lg py-3 px-4">' +
        '                <div class="w-100 d-flex justify-content-between gap-2">' +
        '                    <button type="button" class="btn btn-outline-secondary btn-lg px-4 py-2 rounded-pill shadow-sm" data-dismiss="modal" onclick="$(\'#manualInputModal\').modal(\'hide\');">' +
        '                        <i class="fas fa-times mr-2"></i>' + pageConfig.translations.cancel +
        '                    </button>' +
        '                    <button type="button" class="btn btn-primary btn-lg px-4 py-2 rounded-pill shadow-sm" onclick="searchMemberByManualCode()">' +
        '                        <i class="fas fa-search mr-2"></i>' + pageConfig.translations.search +
        '                    </button>' +
        '                </div>' +
        '        </div>' +
        '    </div>' +
        '</div>';

    // Global function: Search member by QR code (AJAX)
    function searchMemberByQrCode(qrCode) {
        const statusDiv = document.getElementById('qr-scanner-status');
        if (statusDiv) {
            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + pageConfig.translations.searchingMember + '...';
            statusDiv.className = 'alert alert-info';
            statusDiv.style.display = 'block';
        }

        fetch(pageConfig.routes.findMemberQr, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': pageConfig.csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ qr_code: qrCode })
        })
        .then(response => {
            // Handle HTTP errors (404, 500, etc.) with user-friendly messages
            if (!response.ok) {
                let errorMsg = '';
                switch (response.status) {
                    case 404:
                        errorMsg = pageConfig.translations.routeNotFound;
                        break;
                    case 422:
                        errorMsg = pageConfig.translations.invalidDataSent;
                        break;
                    case 500:
                        errorMsg = pageConfig.translations.serverError;
                        break;
                    case 419:
                        errorMsg = pageConfig.translations.sessionExpired;
                        break;
                    default:
                        errorMsg = pageConfig.translations.serverCommunicationError + ' (' + response.status + ').';
                }
                return response.json().catch(() => ({})).then(err => {
                    throw new Error(errorMsg + (err.message ? ' - ' + err.message : ''));
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.member) {
                selectMember(data.member);
                $('#qrScannerModal').modal('hide');
                showToast('success', pageConfig.translations.memberFound + ' ' + data.member.name);
            } else {
                throw new Error(data.message || pageConfig.translations.memberNotFound);
            }
        })
        .catch(error => {
            console.error('QR Search error:', error);
            let msg = error.message || pageConfig.translations.searchError;

            // Don't show technical 404 message for "member not found" (that's expected)
            if (msg.includes(pageConfig.translations.noMemberFoundWithSearch)) {
                msg = pageConfig.translations.noMemberFoundVerify;
            }

            if (statusDiv) {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
                statusDiv.className = 'alert alert-danger';
                statusDiv.style.display = 'block';
            }
            // Don't hide modal, let user retry or switch to manual
        });
    }

    // Global function: Search member by manual code entry
    function searchMemberByManualCode() {
        const input = document.getElementById('manual_qr_code');
        const statusDiv = document.getElementById('manual-input-status');
        const qrCode = input ? input.value.trim() : '';

        if (!qrCode) {
            if (statusDiv) {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Veuillez entrer un numéro de membre.';
                statusDiv.className = 'alert alert-warning';
                statusDiv.style.display = 'block';
            }
            return;
        }

        if (statusDiv) {
            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + pageConfig.translations.searchingMember + '...';
            statusDiv.className = 'alert alert-info';
            statusDiv.style.display = 'block';
        }

        // Reuse the same search function
        searchMemberByQrCode(qrCode);
        $('#manualInputModal').modal('hide');
    }

    // Global function: Show manual input modal
    function showManualInputModal() {
        $('#manualInputModal').modal('show');
        setTimeout(() => {
            const input = document.getElementById('manual_qr_code');
            if (input) input.focus();
        }, 300);
    }

    // Global function: Stop QR scanner
    function stopQrScanner() {
        if (html5QrCodeScanner && isScanning) {
            html5QrCodeScanner.clear().catch(err => console.warn('QR Scanner clear error:', err));
            isScanning = false;
        }
        $('#qrScannerModal').modal('hide');
    }

    // Global function: Check camera permission and HTTPS requirement
    function checkCameraPermission() {
        const statusDiv = document.getElementById('qr-scanner-status');
        const httpsWarning = document.getElementById('https-warning');
        const readerDiv = document.getElementById('qr-reader');

        // If elements don't exist, fail silently (modal not ready or not our modal)
        if (!statusDiv || !httpsWarning || !readerDiv) {
            console.debug('QR scanner modal elements not found');
            return;
        }

        const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
        const isSecureContext = window.isSecureContext || window.location.protocol === 'https:';

        if (!isSecureContext && isLocalhost) {
            // Show HTTPS warning
            httpsWarning.style.display = 'block';
            readerDiv.style.display = 'none';
            statusDiv.style.display = 'none';
            return;
        } else {
            httpsWarning.style.display = 'none';
            readerDiv.style.display = 'block';
        }

        // Try to start scanner
        startQrScanner();
    }

    // Global function: Start QR Code Scanner using html5-qrcode library
    function startQrScanner() {
        if (isScanning) return;

        // Check if html5-qrcode is available
        if (typeof Html5QrcodeScanner === 'undefined') {
            // Load the library dynamically
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/minified/html5-qrcode.min.js';
            script.onload = () => initQrScanner();
            script.onerror = () => {
                const statusDiv = document.getElementById('qr-scanner-status');
                const readerDiv = document.getElementById('qr-reader');
                if (statusDiv) {
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + pageConfig.translations.searchError;
                    statusDiv.style.display = 'block';
                }
                if (readerDiv) {
                    readerDiv.style.display = 'none';
                }
            };
            document.head.appendChild(script);
        } else {
            initQrScanner();
        }
    }

    // Global function: Initialize QR Scanner
    function initQrScanner() {
        const readerDiv = document.getElementById('qr-reader');
        const statusDiv = document.getElementById('qr-scanner-status');

        if (!readerDiv) return;

        // Check camera permission before initializing
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(stream => {
                    // Stop the test stream
                    stream.getTracks().forEach(track => track.stop());
                    initHtml5QrCodeScanner();
                })
                .catch(err => {
                    console.error('Camera access error:', err);
                    if (statusDiv) {
                        let msg = pageConfig.translations.searchError + ' ';
                        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                            msg += 'Camera permission denied';
                        } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                            msg += 'No camera detected';
                        } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                            msg += 'Camera in use';
                        } else if (err.name === 'OverconstrainedError') {
                            msg += 'Camera config error';
                        } else {
                            msg += 'Error: ' + err.message;
                        }
                        msg += ' <button type="button" class="btn btn-sm btn-outline-primary ml-2" onclick="showManualInputModal(); stopQrScanner();"><i class="fas fa-keyboard"></i> ' + pageConfig.translations.manualInput + '</button>';
                        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
                        statusDiv.className = 'alert alert-danger';
                        statusDiv.style.display = 'block';
                    }
                    if (readerDiv) {
                        readerDiv.style.display = 'none';
                    }
                });
        } else {
            // Fallback if getUserMedia not available
            initHtml5QrCodeScanner();
        }

        function initHtml5QrCodeScanner() {
            html5QrCodeScanner = new Html5QrcodeScanner(
                "qr-reader",
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                    aspectRatio: 1.0,
                    rememberLastUsedCamera: true,
                    showTorchButtonIfSupported: true,
                    showZoomSliderIfSupported: true
                },
                false
            );

            html5QrCodeScanner.render(
                onQrScanSuccess,
                onQrScanFailure
            );

            isScanning = true;
            if (statusDiv) statusDiv.style.display = 'none';
            readerDiv.style.display = 'block';
        }
    }

    // Global function: QR Scan Success Callback
    function onQrScanSuccess(decodedText, decodedResult) {
        // Stop scanner after successful scan
        stopQrScanner();

        // Search for member
        searchMemberByQrCode(decodedText);
    }

    // Global function: QR Scan Failure Callback
    function onQrScanFailure(error) {
        // Silently handle scan failures (continuous scanning)
        // Only show if it's a permission error
        if (error && error.name === 'NotAllowedError') {
            const statusDiv = document.getElementById('qr-scanner-status');
            if (statusDiv) {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Camera access denied';
                statusDiv.className = 'alert alert-danger';
                statusDiv.style.display = 'block';
            }
            stopQrScanner();
        }
    }

    // Global function: Select member and populate form
    function selectMember(member) {
        // Set the select2 value
        $('#user_id').val(member.id).trigger('change');

        // Update the hidden input
        $('#selected_user_id').val(member.id);

        // Visual feedback on the select
        const selectElement = document.querySelector('#user_id').nextElementSibling;
        if (selectElement && selectElement.classList.contains('select2')) {
            $(selectElement).find('.select2-selection').addClass('is-valid');
            setTimeout(() => $(selectElement).find('.select2-selection').removeClass('is-valid'), 2000);
        }

        // Load full member details (balance, transactions) via the savings endpoint
        loadMemberDetails(member.id);
    }

    // Global function: Toast notification helper
    function showToast(type, message) {
        // Create toast if not exists
        let toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        toast.className = 'alert alert-' + (type === 'success' ? 'success' : 'danger') + ' alert-dismissible fade show';
        toast.style.cssText = 'min-width: 300px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);';
        toast.innerHTML =
            message +
            '<button type="button" class="close" data-dismiss="alert">&times;</button>';
        toastContainer.appendChild(toast);

        // Auto remove after 4 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }
        }, 4000);
    }

    // Global variables
    let html5QrCodeScanner = null;
    let isScanning = false;

    $(document).ready(function() {
        console.log('Collector savings create - Document ready, initializing Select2...');

        // Check if we're on localhost (insecure context for camera)
        const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
        const isSecureContext = window.isSecureContext || window.location.protocol === 'https:';

        // Inject modals into DOM
        document.body.insertAdjacentHTML('beforeend', qrScannerModalHtml);
        document.body.insertAdjacentHTML('beforeend', manualInputModalHtml);

        // Open QR Scanner Modal
        document.getElementById('btn-qr-scanner')?.addEventListener('click', function() {
            $('#qrScannerModal').modal('show');
        });

        // Check camera permission and HTTPS requirement - called when modal is fully shown
        $('#qrScannerModal').on('shown.bs.modal', function() {
            checkCameraPermission();
        });

        // Clean up scanner when modals are hidden
        $('#qrScannerModal').on('hidden.bs.modal', function() {
            stopQrScanner();
        });

        $('#manualInputModal').on('hidden.bs.modal', function() {
            const input = document.getElementById('manual_qr_code');
            const statusDiv = document.getElementById('manual-input-status');
            if (input) input.value = '';
            if (statusDiv) {
                statusDiv.style.display = 'none';
                statusDiv.textContent = '';
            }
        });

        // Explicit cancel button handlers (fallback for data-bs-dismiss)
        document.querySelectorAll('#qrScannerModal .btn-secondary[data-dismiss="modal"]').forEach(btn => {
            btn.addEventListener('click', function() {
                stopQrScanner();
                $('#qrScannerModal').modal('hide');
            });
        });

        document.querySelectorAll('#manualInputModal .btn-secondary[data-dismiss="modal"]').forEach(btn => {
            btn.addEventListener('click', function() {
                $('#manualInputModal').modal('hide');
            });
        });

        // Allow Enter key in manual input
        document.getElementById('manual_qr_code')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchMemberByManualCode();
            }
        });

        // Initialize Select2
        $('#user_id').select2({
            placeholder: pageConfig.translations.searchForAMember,
            allowClear: true,
            theme: 'default'
        });

        // Load member details when selected
        $('#user_id').on('change', function() {
            const userId = $(this).val();
            console.log('Selected user ID:', userId);

            $('#selected_user_id').val(userId);

            if (userId) {
                loadMemberDetails(userId);
            } else {
                $('#member-details-card').hide();
                $('#recent-transactions-card').hide();
                $('#selected_user_id').val('');
                $('#transaction-summary').hide();
            }
        });

        // Load member details via AJAX
        function loadMemberDetails(userId) {
            console.log('Loading details for user ID:', userId);

            $.ajax({
                url: pageConfig.routes.getMemberDetails,
                type: 'GET',
                data: { member_id: userId },
                dataType: 'json',
                success: function(response) {
                    console.log('Response received:', response);
                    updateMemberDetails(response.member);
                    updateRecentTransactions(response.member.recent_transactions || []);
                    $('#member-details-card').show();
                    $('#recent-transactions-card').show();

                    // Trigger summary update
                    updateTransactionSummary();
                },
                error: function(xhr, status, error) {
                    console.error('Error loading member details:', {
                        status: status,
                        error: error,
                        response: xhr.responseJSON,
                        statusCode: xhr.status
                    });

                    let errorMessage = pageConfig.translations.failedToLoadMemberDetails;
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = Object.values(xhr.responseJSON.errors).join('\n');
                    } else if (xhr.responseJSON && xhr.responseJSON.error) {
                        errorMessage = xhr.responseJSON.error;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                }
            });
        }

        function updateMemberDetails(data) {
            // Format the balance properly
            const balance = data.savings_balance || 0;
            const formattedBalance = new Intl.NumberFormat(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(balance);

            $('#detail-name').text(data.name || '');
            $('#detail-membership').text(data.membership_number || pageConfig.translations.nA);
            $('#detail-email').text(data.email || '');
            $('#detail-phone').text(data.phone_number || pageConfig.translations.nA);
            $('#detail-zone').text(data.collection_zone || pageConfig.translations.nA);
            $('#current-balance').text(pageConfig.saccoCurrency + ' ' + formattedBalance);
        }

        function updateRecentTransactions(transactions) {
            let html = '';
            if (transactions && transactions.length > 0) {
                transactions.forEach(t => {
                    // Format amount with commas
                    const amount = new Intl.NumberFormat(undefined, {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(t.amount);

                    // Determine badge class based on transaction type
                    const badgeClass = t.type === 'deposit' ? 'success' :
                                          t.type === 'withdrawal' ? 'info' : 'secondary';

                    html +=
                        '<tr>' +
                        '    <td>' + t.date + '</td>' +
                        '    <td><span class="badge badge-' + badgeClass + '">' + t.type + '</span></td>' +
                        '    <td class="text-right">' + pageConfig.saccoCurrency + ' ' + amount + '</td>' +
                        '    <td class="text-right">' + pageConfig.saccoCurrency + ' ' + (t.balance || pageConfig.translations.nA) + '</td>' +
                        '</tr>';
                });
            } else {
                html = '<tr><td colspan="4" class="text-center py-3 text-muted">' + pageConfig.translations.noRecentTransactions + '</td></tr>';
            }
            $('#recent-transactions-body').html(html);
        }

        function updateTransactionSummary() {
            const amount = parseFloat($('#amount').val()) || 0;
            const type = $('input[name="transaction_type"]:checked').val();
            const method = $('#payment_method').val();
            const status = $('#status').val();

            // Get current balance from the displayed text
            const currentBalanceText = $('#current-balance').text();
            // Extract number from "CDF 880,000.00" format
            const currentBalance = parseFloat(currentBalanceText.replace(/[^0-9.-]+/g, '')) || 0;

            if (amount > 0 && type && currentBalanceText !== pageConfig.saccoCurrency + ' undefined' && currentBalanceText !== pageConfig.saccoCurrency + ' NaN') {
                let newBalance = type === 'deposit' ? currentBalance + amount : currentBalance - amount;

                // Format numbers with commas
                const formatNumber = (num) => {
                    return new Intl.NumberFormat(undefined, {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(num);
                };

                $('#summary-current').text(pageConfig.saccoCurrency + ' ' + formatNumber(currentBalance));
                $('#summary-amount').text(pageConfig.saccoCurrency + ' ' + formatNumber(amount));
                $('#summary-new').text(pageConfig.saccoCurrency + ' ' + formatNumber(newBalance));
                $('#summary-method').text(method ? method.replace('_', ' ').toUpperCase() : pageConfig.translations.cash);

                // Update status display
                const statusText = status === 'pending'
                    ? pageConfig.translations.pending + ' (' + pageConfig.translations.requiresApproval + ')'
                    : pageConfig.translations.approved + ' (' + pageConfig.translations.completeNow + ')';
                $('#summary-status').text(statusText);

                $('#transaction-summary').show();
            } else {
                $('#transaction-summary').hide();
            }
        }

        // Event listeners for summary updates
        $('#amount, #payment_method, #status').on('input change', function() {
            updateTransactionSummary();
        });

        $('input[name="transaction_type"]').on('change', function() {
            updateTransactionSummary();
        });

        // Validate withdrawal amount
        $('#transactionForm').on('submit', function(e) {
            const type = $('input[name="transaction_type"]:checked').val();
            const amount = parseFloat($('#amount').val()) || 0;
            const currentBalanceText = $('#current-balance').text();

            if (currentBalanceText === pageConfig.saccoCurrency + ' undefined' || currentBalanceText === pageConfig.saccoCurrency + ' NaN') {
                e.preventDefault();
                toastr.error(pageConfig.translations.pleaseSelectValidMember);
                return false;
            }

            const currentBalance = parseFloat(currentBalanceText.replace(/[^0-9.-]+/g, '')) || 0;

            if (type === 'withdrawal' && amount > currentBalance) {
                e.preventDefault();
                toastr.error(pageConfig.translations.insufficientBalance + '! ' + pageConfig.translations.currentBalance + ': ' + pageConfig.saccoCurrency + ' ' +
                      new Intl.NumberFormat(undefined, {
                          minimumFractionDigits: 2,
                          maximumFractionDigits: 2
                      }).format(currentBalance));
                return false;
            }

            // Make sure user_id is set
            if (!$('#selected_user_id').val()) {
                e.preventDefault();
                toastr.error(pageConfig.translations.pleaseSelectMemberFirst);
                return false;
            }
        });

        // If member is pre-selected (from old input), load their details
        @if(old('member_id'))
            loadMemberDetails({!! json_encode(old('member_id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});
        @endif
    });
</script>
@endpush