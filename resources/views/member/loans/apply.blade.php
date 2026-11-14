@extends('layouts.app')

@section('title', __('apply_for_loan'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('apply_for_loan') }}</h1>
        <a href="{{ route('member.dashboard') }}" class="btn btn-secondary" style="min-height: 44px;">
            <i class="fas fa-arrow-left"></i> {{ __('back_to_dashboard') }}
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <h5 class="alert-heading">{{ __('please_fix_errors') }}</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('loan_application_form') }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('member.loans.store') }}" enctype="multipart/form-data" id="loanForm">
                @csrf

                <!-- Loan Details -->
                <h5 class="border-bottom pb-2 mb-4">{{ __('loan_details') }}</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="amount_applied" class="form-label">{{ __('loan_amount') }} <span class="text-danger">*</span></label>
                        <input type="number" step="1000" class="form-control" id="amount_applied"
                               name="amount_applied" value="{{ old('amount_applied') }}" required min="10000" style="min-height: 44px;">
                        <small class="text-muted">{{ __('min_max_amount', ['min' => '10,000', 'max' => '10,000,000']) }}</small>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="purpose" class="form-label">{{ __('loan_purpose') }} <span class="text-danger">*</span></label>
                        <select class="form-select" id="purpose" name="purpose" required style="min-height: 44px;">
                            <option value="">{{ __('select_purpose') }}</option>
                            <option value="Business">{{ __('business') }}</option>
                            <option value="Education">{{ __('education') }}</option>
                            <option value="Medical">{{ __('medical') }}</option>
                            <option value="Agriculture">{{ __('agriculture') }}</option>
                            <option value="Home Improvement">{{ __('home_improvement') }}</option>
                            <option value="Debt Consolidation">{{ __('debt_consolidation') }}</option>
                            <option value="Emergency">{{ __('emergency') }}</option>
                            <option value="Other">{{ __('other') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="repayment_frequency" class="form-label">{{ __('repayment_frequency') }} <span class="text-danger">*</span></label>
                        <select class="form-select" id="repayment_frequency" name="repayment_frequency" required style="min-height: 44px;">
                            <option value="daily" selected>{{ __('daily') }}</option>
                            <option value="weekly">{{ __('weekly') }}</option>
                            <option value="monthly">{{ __('monthly') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="duration_value" class="form-label">{{ __('duration') }} <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="duration_value" name="duration_value" value="12" required min="1" max="365" style="min-height: 44px;">
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="amortization_method" class="form-label">{{ __('amortization_method') }} <span class="text-danger">*</span></label>
                        <select class="form-select" id="amortization_method" name="amortization_method" required style="min-height: 44px;">
                            <option value="pato_ndogo" selected>{{ __('pato_ndogo_method') }}</option>
                            <option value="french">{{ __('french_method') }}</option>
                            <option value="flat_rate">{{ __('flat_rate_method') }}</option>
                            <option value="constant_capital">{{ __('constant_capital_method') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="interest_rate" class="form-label">{{ __('interest_rate') }} (%) <span class="text-danger">*</span></label>
                        <input type="number" step="0.1" class="form-control" id="interest_rate" name="interest_rate" value="12" required min="0" max="100" style="min-height: 44px;">
                    </div>
                </div>

                <!-- Collateral Information -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('collateral_information') }}</h5>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="has_collateral" name="has_collateral" value="1" style="min-height: 20px; min-width: 20px;">
                    <label class="form-check-label" for="has_collateral">{{ __('i_have_collateral') }}</label>
                </div>

                <div id="collateral-fields" style="display: none;">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="collateral_type" class="form-label">{{ __('collateral_type') }}</label>
                            <select class="form-select" id="collateral_type" name="collateral_type" style="min-height: 44px;">
                                <option value="">{{ __('select_type') }}</option>
                                <option value="land">{{ __('land') }}</option>
                                <option value="vehicle">{{ __('vehicle') }}</option>
                                <option value="building">{{ __('building') }}</option>
                                <option value="equipment">{{ __('equipment') }}</option>
                                <option value="savings">{{ __('savings') }}</option>
                                <option value="other">{{ __('other') }}</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="collateral_value" class="form-label">{{ __('estimated_value') }} (CDF)</label>
                            <input type="number" step="0.01" class="form-control" id="collateral_value" name="collateral_value" style="min-height: 44px;">
                        </div>
                        <div class="col-12">
                            <label for="collateral_description" class="form-label">{{ __('collateral_description') }}</label>
                            <textarea class="form-control" id="collateral_description" name="collateral_description" rows="2" style="min-height: 44px;"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Guarantors -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('guarantors') }} <span class="text-danger">*</span></h5>
                <p class="text-muted small">{{ __('guarantor_requirements') }}</p>

                <div id="guarantors-container">
                    <!-- Guarantor 1 -->
                    <div class="guarantor-row border p-3 mb-3 rounded">
                        <div class="row g-3">
                            <div class="col-12 d-flex justify-content-end mb-2">
                                <button type="button" class="btn btn-danger btn-sm remove-guarantor" style="display: none; min-height: 44px;">
                                    <i class="fas fa-trash"></i> {{ __('remove') }}
                                </button>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">{{ __('full_name') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="guarantors[0][name]" required style="min-height: 44px;">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">{{ __('phone_number') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="guarantors[0][phone]" required style="min-height: 44px;">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">{{ __('email') }} ({{ __('optional') }})</label>
                                <input type="email" class="form-control" name="guarantors[0][email]" style="min-height: 44px;">
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">{{ __('id_number') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="guarantors[0][id_number]" required style="min-height: 44px;">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">{{ __('occupation') }}</label>
                                <input type="text" class="form-control" name="guarantors[0][occupation]" style="min-height: 44px;">
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">{{ __('address') }}</label>
                                <textarea class="form-control" name="guarantors[0][address]" rows="2" style="min-height: 44px;"></textarea>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">{{ __('relationship_to_applicant') }}</label>
                                <input type="text" class="form-control" name="guarantors[0][relationship]" style="min-height: 44px;">
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="btn btn-sm btn-primary" id="add-guarantor" style="min-height: 44px;">
                    <i class="fas fa-plus"></i> {{ __('add_another_guarantor') }}
                </button>

                <!-- Documents -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('supporting_documents') }}</h5>
                <div class="form-group mb-3">
                    <label for="documents" class="form-label">{{ __('upload_documents') }} ({{ __('optional') }})</label>
                    <input type="file" class="form-control" id="documents" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" style="min-height: 44px;">
                    <small class="text-muted">{{ __('max_5_files_5mb') }}</small>
                </div>

                <hr class="mt-4 mb-4">

                <div class="d-flex flex-wrap gap-2 justify-content-end">
                    <button type="button" class="btn btn-secondary" onclick="resetForm()" style="min-height: 44px;">{{ __('reset') }}</button>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px;">
                        <i class="fas fa-paper-plane"></i> {{ __('submit_application') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Loan Calculator Card -->
    <div class="card shadow mb-4 border-primary">
        <div class="card-header bg-primary text-white">
            <h6 class="m-0 font-weight-bold">{{ __('loan_calculator') }}</h6>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <label for="calc_amount" class="form-label">{{ __('loan_amount') }}</label>
                    <input type="number" class="form-control" id="calc_amount" placeholder="{{ __('enter_amount') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-4">
                    <label for="calc_rate" class="form-label">{{ __('interest_rate') }} (%)</label>
                    <input type="number" step="0.1" class="form-control" id="calc_rate" value="12" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-4">
                    <label for="calc_months" class="form-label">{{ __('duration') }} ({{ __('months') }})</label>
                    <input type="number" class="form-control" id="calc_months" value="12" style="min-height: 44px;">
                </div>
            </div>
            <button type="button" class="btn btn-primary" id="calculateBtn" style="min-height: 44px;">
                <i class="fas fa-calculator"></i> {{ __('calculate') }}
            </button>

            <div class="row g-3 mt-3" id="calcResults" style="display: none;">
                <div class="col-12 col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body py-2">
                            <small>{{ __('monthly_payment') }}</small>
                            <h6 id="calcMonthly">CDF 0</h6>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card bg-info text-white">
                        <div class="card-body py-2">
                            <small>{{ __('total_interest') }}</small>
                            <h6 id="calcInterest">CDF 0</h6>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body py-2">
                            <small>{{ __('total_payment') }}</small>
                            <h6 id="calcTotal">CDF 0</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Toggle collateral fields
    document.getElementById('has_collateral').addEventListener('change', function() {
        document.getElementById('collateral-fields').style.display = this.checked ? 'block' : 'none';
    });

    // Guarantor management
    let guarantorCount = 1;
    const maxGuarantors = 3;

    document.getElementById('add-guarantor').addEventListener('click', function() {
        if (guarantorCount >= maxGuarantors) {
            alert('{{ __('max_guarantors_allowed', ['count' => 3]) }}');
            return;
        }

        const container = document.getElementById('guarantors-container');
        const template = document.querySelector('.guarantor-row').cloneNode(true);

        // Clear values and update indices
        template.querySelectorAll('input, textarea, select').forEach(element => {
            const name = element.getAttribute('name');
            if (name) {
                element.setAttribute('name', name.replace(/\[\d+\]/, `[${guarantorCount}]`));
                if (element.tagName !== 'SELECT') {
                    element.value = '';
                }
            }
        });

        // Show remove button
        const removeBtn = template.querySelector('.remove-guarantor');
        removeBtn.style.display = 'inline-block';
        removeBtn.addEventListener('click', function() {
            if (document.querySelectorAll('.guarantor-row').length > 1) {
                template.remove();
                guarantorCount--;
            }
        });

        container.appendChild(template);
        guarantorCount++;
    });

    // Initialize remove buttons
    document.querySelectorAll('.remove-guarantor').forEach(btn => {
        btn.addEventListener('click', function() {
            if (document.querySelectorAll('.guarantor-row').length > 1) {
                this.closest('.guarantor-row').remove();
                guarantorCount--;
            }
        });
    });

    // Loan calculator
    document.getElementById('calculateBtn').addEventListener('click', function() {
        const amount = parseFloat(document.getElementById('calc_amount').value);
        const rate = parseFloat(document.getElementById('calc_rate').value);
        const months = parseInt(document.getElementById('calc_months').value);

        if (!amount || amount <= 0) {
            alert('{{ __('please_enter_valid_amount') }}');
            return;
        }

        const monthlyRate = rate / 100 / 12;
        let monthlyPayment;

        if (monthlyRate === 0) {
            monthlyPayment = amount / months;
        } else {
            monthlyPayment = amount * monthlyRate * Math.pow(1 + monthlyRate, months) / (Math.pow(1 + monthlyRate, months) - 1);
        }

        const totalPayment = monthlyPayment * months;
        const totalInterest = totalPayment - amount;

        document.getElementById('calcMonthly').textContent = 'CDF ' + Math.round(monthlyPayment).toLocaleString();
        document.getElementById('calcInterest').textContent = 'CDF ' + Math.round(totalInterest).toLocaleString();
        document.getElementById('calcTotal').textContent = 'CDF ' + Math.round(totalPayment).toLocaleString();

        document.getElementById('calcResults').style.display = 'flex';
    });

    function resetForm() {
        if (confirm('{{ __('reset_form_confirm') }}')) {
            document.getElementById('loanForm').reset();
            document.getElementById('collateral-fields').style.display = 'none';
            document.getElementById('calcResults').style.display = 'none';

            // Reset to single guarantor
            const container = document.getElementById('guarantors-container');
            while (container.children.length > 1) {
                container.removeChild(container.lastChild);
            }
            guarantorCount = 1;
        }
    }
</script>
@endpush

@push('styles')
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

    /* Touch-friendly buttons on mobile */
    @media (max-width: 767.98px) {
        .btn {
            min-height: 44px;
        }
        .btn-sm {
            min-height: 36px;
        }
        .btn-lg {
            min-height: 52px;
        }
        .form-control {
            min-height: 44px;
        }
        .form-select {
            min-height: 44px;
        }
        .form-check-input {
            min-height: 20px;
            min-width: 20px;
        }
    }
</style>
@endpush