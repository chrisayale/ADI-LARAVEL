{{-- Ticked installments and amount received of #payment-form; needs partials.overpayment-hint and $member --}}
<script>
    (function () {
        const $id = (id) => document.getElementById(id), boxes = [...document.querySelectorAll('.repayment-checkbox')], alls = [...document.querySelectorAll('.select-all')];
        const amount = $id('amount'), save = $id('save'), money = (value) => Number(value.toFixed(2)).toLocaleString('fr-FR').replace(/\s/g, '\u00a0');
        let typed = amount.value !== ''; // an amount typed by hand is never replaced

        function refresh() {
            const chosen = boxes.filter(box => box.checked), total = Number(chosen.reduce((sum, box) => sum + Number(box.dataset.amount), 0).toFixed(2));
            if (!typed) amount.value = total || '';
            const value = Number(amount.value) || 0, balance = loanBalance(chosen.map(box => box.dataset.loan));
            $id('count').textContent = chosen.length;
            $id('total').textContent = money(total) + '\u00a0CDF';
            alls.forEach(all => { const own = boxes.filter(box => box.dataset.loan === all.dataset.loan); all.checked = own.every(box => box.checked); all.indeterminate = !all.checked && own.some(box => box.checked); });
            showOverpaymentHint(value, total, balance); // the excess goes to the next installments
            save.disabled = !(value > 0 && chosen.length && value <= balance);
            if ($id('loan_id')) $id('loan_id').value = chosen.length ? chosen[0].dataset.loan : '';
            save.title = chosen.length ? '' : {{ Js::from(__('pc_tick')) }};
        }
        // One payment is for one loan: ticking another loan leaves the first one
        const only = (loan) => boxes.forEach(box => { if (box.dataset.loan !== loan) box.checked = false; });
        boxes.forEach(box => box.addEventListener('change', () => { if (box.checked) only(box.dataset.loan); refresh(); }));
        alls.forEach(all => all.addEventListener('change', () => { only(all.dataset.loan); boxes.forEach(box => { if (box.dataset.loan === all.dataset.loan) box.checked = all.checked; }); refresh(); }));
        // A treasurer may raise an installment, never reduce it: the server refuses it too
        document.querySelectorAll('.tz-raise').forEach(field => {
            const row = field.closest('tr'), box = row.querySelector('.repayment-checkbox');
            const raise = () => {
                const wanted = Number(field.value), paid = Number(field.dataset.paid), now = Number(field.dataset.now);
                if (wanted !== now && (wanted < Number(field.min) || wanted <= paid)) field.value = field.dataset.now;
                box.dataset.amount = (Number(field.value) - paid).toFixed(2);
                $(box).data('amount', Number(box.dataset.amount)); // read by loanBalance
                row.querySelector('strong.money').textContent = money(Number(box.dataset.amount)) + '\u00a0CDF';
                refresh();
            };
            field.addEventListener('change', raise);
            if (field.value !== field.dataset.now) raise();
        });
        amount.addEventListener('input', () => { typed = amount.value !== ''; refresh(); });
        const method = $id('payment_method'), reference = () => { $id('reference-row').hidden = method.value === 'cash'; };
        method.addEventListener('change', reference); reference();
        $id('payment-form').addEventListener('submit', (event) => {
            if (!confirm({{ Js::from(__('pc_sure', ['name' => $member?->name])) }}.replace(':amount', money(Number(amount.value))))) { event.preventDefault(); return; }
            save.disabled = true; // never record the same payment twice
        });
        window.addEventListener('pageshow', refresh);
        refresh();
    })();
</script>
