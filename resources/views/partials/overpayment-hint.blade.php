{{-- Shown under the amount: where the excess goes, or why the amount is refused --}}
<small id="overpaymentHint" class="form-text" aria-live="polite"></small>
<script>
    // Money left on the loans of the selected installments, from the listed balances.
    function loanBalance(loanIds) {
        let total = 0;
        new Set(loanIds).forEach(function (loanId) {
            $(`.repayment-checkbox.loan-${loanId}`).each(function () {
                total += parseFloat($(this).data('amount')) || 0;
            });
        });
        return parseFloat(total.toFixed(2));
    }

    function showOverpaymentHint(amount, selectedTotal, balance) {
        const hint = $('#overpaymentHint').removeClass('text-info text-danger').text('');
        if (balance <= 0 || amount <= selectedTotal) return;
        if (amount > balance) {
            hint.addClass('text-danger').text(@json(__('overpayment_hint_refused')).replace(':balance', balance.toFixed(2)));
        } else {
            hint.addClass('text-info').text(@json(__('overpayment_hint_carried')).replace(':amount', (amount - selectedTotal).toFixed(2)));
        }
    }
</script>
