{{-- Styles shared by the super admin and administrator dashboards --}}
@push('styles')
<link href="{{ asset('vendor/fonts-5.3.1/fonts.css') }}" rel="stylesheet">
<style>
    .sd { --green: #0b5a2f; --deep: #063d20; --line: #dde6e0; --muted: #55635b; max-width: 1240px; margin: 0 auto; padding-top: 12px; color: #17231c; line-height: 1.5; }
    .sd * { min-width: 0; }
    .sd h1, .sd h2, .sd-figures dd { font-family: Montserrat, sans-serif; font-weight: 700; }
    .sd a:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .sd-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; margin-bottom: 24px; }
    .sd-head h1 { margin: 0 0 4px; font-size: clamp(1.55rem, 3vw, 2.1rem); }
    .sd-head p { margin: 0; color: var(--muted); }
    .sd-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 46px; padding: 10px 20px; border-radius: 10px; font-weight: 600; text-decoration: none; background: var(--green); color: #fff; white-space: nowrap; }
    .sd-btn:hover { background: var(--deep); color: #fff; }
    .sd-btn.light { background: #fff; color: var(--green); border: 1px solid #a9b8af; }
    .sd-btn.light:hover { background: #eff6e4; }

    .sd-figures { position: relative; overflow: hidden; display: grid; grid-template-columns: repeat(3, 1fr); margin: 0 0 24px; padding: 28px 0 46px; border-radius: 16px; background: var(--deep); color: #fff; }
    .sd-figures div { position: relative; z-index: 1; padding: 0 clamp(16px, 3vw, 34px); display: flex; flex-direction: column-reverse; justify-content: flex-end; }
    .sd-figures div + div { border-left: 1px solid #2b6343; }
    .sd-figures dt { font-weight: 400; color: #d5e6db; }
    .sd-figures dd { margin: 0; font-size: clamp(1.8rem, 4vw, 2.6rem); line-height: 1.15; }
    .sd-figures svg { position: absolute; inset: auto 0 -1px; width: 100%; height: 34px; }

    .sd-box { background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: clamp(18px, 2.5vw, 28px); margin-bottom: 24px; }
    .sd-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px 20px; margin-bottom: 8px; }
    .sd h2 { margin: 0; font-size: 1.25rem; }
    .sd-top a { display: inline-flex; align-items: center; min-height: 44px; color: var(--green); font-weight: 600; text-decoration: none; }
    .sd-top a:hover, .sd td a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .sd-todo { list-style: none; margin: 0; padding: 0; }
    .sd-box > h2 + .sd-todo { margin-top: 14px; }
    .sd-todo li { display: grid; grid-template-columns: 46px 1fr auto; gap: 16px; align-items: center; padding: 15px 0; border-top: 1px solid var(--line); }
    .sd-todo li > i { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; background: #e6f3d0; color: var(--green); }
    .sd-todo li.warn > i { background: #fff1b8; color: #6b5100; }
    .sd-todo strong, .sd-todo span { display: block; overflow-wrap: anywhere; }
    .sd-todo span { color: var(--muted); font-size: .95rem; }
    .sd-done { display: flex; align-items: center; gap: 14px; margin: 0; padding: 18px 0 6px; color: var(--muted); }
    .sd-done i { color: #3f9a0c; font-size: 1.4rem; }

    .sd table { width: 100%; border-collapse: collapse; }
    .sd th { padding: 10px 12px 10px 0; color: var(--muted); font-weight: 500; font-size: .92rem; text-align: left; }
    .sd td { padding: 14px 12px 14px 0; border-top: 1px solid var(--line); overflow-wrap: anywhere; }
    .sd .num { text-align: right; font-variant-numeric: tabular-nums; padding-right: 28px; }
    .sd td a { display: inline-block; padding: 6px 0; color: var(--green); font-weight: 600; text-decoration: none; }
    .sd-state { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
    .sd-state::before { content: ''; width: 10px; height: 10px; border-radius: 50%; background: #3f9a0c; }
    .sd-state.off::before { background: #b42318; }

    .sd-actions { display: flex; flex-wrap: wrap; gap: 12px; }
    .sd-figures.four { grid-template-columns: repeat(4, 1fr); }
    .sd-figures.four dd { font-size: clamp(1.2rem, 1.9vw, 1.9rem); }
    .sd-figures.four div { padding: 0 clamp(14px, 1.6vw, 28px); }
    .sd-figures small { font-size: .5em; font-weight: 700; margin-left: .3em; }
    .sd-two { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 24px; align-items: start; }
    .sd-late { color: #b42318; font-weight: 600; white-space: nowrap; }
    .sd .money { white-space: nowrap; }
    .sd-key { display: flex; gap: 20px; margin: 4px 0 12px; color: var(--muted); }
    .sd-key span::before { content: ''; display: inline-block; width: 12px; height: 12px; margin-right: 8px; border-radius: 3px; background: #1f8a3b; }
    .sd-key span + span::before { background: #2a78d6; }
    .sd-chart { position: relative; height: 280px; }
    .sd details summary { min-height: 44px; display: inline-flex; align-items: center; color: var(--green); font-weight: 600; cursor: pointer; }
    .sd-bars { list-style: none; margin: 6px 0 0; padding: 0; }
    .sd-bars a { display: grid; grid-template-columns: 1fr auto; gap: 4px 12px; padding: 9px 0; color: #17231c; text-decoration: none; }
    .sd-bars a:hover span { text-decoration: underline; text-underline-offset: 3px; }
    .sd-bars b { font-variant-numeric: tabular-nums; }
    .sd-bars i { grid-column: 1 / -1; height: 8px; border-radius: 0 4px 4px 0; background: linear-gradient(#1f8a3b, #1f8a3b) no-repeat left / var(--part) 100% #e6ece8; }
    @media (max-width: 1150px) { .sd-two { grid-template-columns: minmax(0, 1fr); gap: 0; } }
    @media (max-width: 900px) {
        .sd-figures.four { grid-template-columns: 1fr 1fr; row-gap: 22px; }
        .sd-figures.four div:nth-child(3) { border-left: 0; }
    }

    @media (max-width: 640px) {
        .sd-actions { width: 100%; }
        .sd-figures.four dd { font-size: 1.25rem; }
        .sd-head .sd-btn { width: 100%; }
        .sd-figures dt { font-size: .86rem; line-height: 1.3; }
        .sd-figures div { padding: 0 14px; }
        .sd-todo li { grid-template-columns: 46px 1fr; }
        .sd-todo .sd-btn { grid-column: 1 / -1; }
        .sd thead { display: none; }
        .sd tr { display: block; padding: 10px 0; border-top: 1px solid var(--line); }
        .sd td, .sd .num { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 4px 0; border: 0; text-align: right; }
        .sd td::before { content: attr(data-label); color: var(--muted); font-size: .92rem; }
    }
    @media (max-width: 640px) { .sd-actions > form { flex: 1 1 100%; } .sd-actions > form .sd-btn { width: 100%; } }
</style>
@endpush
