{{-- Bars for two amounts. $id; $labels; $series: two of [label, amounts] --}}
<div class="sd-key">@foreach ($series as [$label])<span>{{ $label }}</span>@endforeach</div>
<div class="sd-chart"><canvas id="{{ $id }}" role="img" aria-label="{{ $title }}"></canvas></div>
@push('scripts')
<script>
    (function () {
        const labels = {{ Illuminate\Support\Js::from($labels) }}, series = {{ Illuminate\Support\Js::from($series) }}, colors = ['#1f8a3b', '#2a78d6'];
        const full = new Intl.NumberFormat('{{ app()->getLocale() }}', { maximumFractionDigits: 0 }), short = new Intl.NumberFormat('{{ app()->getLocale() }}', { notation: 'compact', maximumFractionDigits: 1 });
        new Chart(document.getElementById({{ Illuminate\Support\Js::from($id) }}), {
            type: 'bar',
            data: { labels, datasets: series.map(([label, data], i) => ({ label, data, backgroundColor: colors[i], maxBarThickness: 24, borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', borderColor: '#fff', borderWidth: { left: 1, right: 1 } })) },
            options: {
                maintainAspectRatio: false, animation: false, // printed while moving, the bars would be too short
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: item => ` ${item.dataset.label} : ${full.format(item.raw)} CDF` } } },
                scales: { x: { grid: { display: false }, ticks: { color: '#55635b' } }, y: { beginAtZero: true, border: { display: false }, grid: { color: '#e3eae6' }, ticks: { color: '#55635b', maxTicksLimit: 6, callback: value => short.format(value) } } },
            },
        });
    })();
</script>
@endpush
