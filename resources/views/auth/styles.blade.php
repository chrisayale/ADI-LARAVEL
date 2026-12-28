{{-- Shared by the sign-in and the forgotten PIN pages --}}
@push('styles')
<style>
    .lg { --green: #0b5a2f; --deep: #063d20; --lime: #8ed60a; --line: #a9b8af; --muted: #55635b; --bad: #b42318;
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); min-height: 100vh; line-height: 1.5; color: #17231c; background: #fff; }
    .lg * { min-width: 0; }
    .lg a:focus-visible, .lg button:focus-visible, .lg input[type=checkbox]:focus-visible { outline: 3px solid var(--lime); outline-offset: 3px; }

    .lg-side { position: relative; overflow: hidden; background: var(--deep); color: #fff; }
    .lg-side-in { position: relative; z-index: 1; min-height: 100%; max-width: 640px; margin-left: auto; padding: clamp(28px, 4vw, 56px); padding-bottom: 210px; display: flex; flex-direction: column; }
    .lg-brand { display: inline-flex; align-items: center; gap: 12px; align-self: flex-start; color: #fff; font: 700 1.25rem Montserrat, sans-serif; text-decoration: none; }
    .lg-brand:hover { color: #fff; }
    .lg-brand img { width: 50px; height: 50px; border-radius: 12px; background: #fff; }
    .lg-text { margin: auto 0; padding-top: 40px; }
    .lg-text h2 { margin: 0 0 32px; font-size: clamp(1.9rem, 3vw, 2.7rem); line-height: 1.13; text-wrap: balance; }
    .lg-roles { list-style: none; margin: 0; padding: 0; display: grid; gap: 20px; }
    .lg-roles li { display: grid; grid-template-columns: 46px 1fr; gap: 16px; align-items: center; }
    .lg-roles i { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; background: var(--green); color: #c5f06a; font-size: 1.1rem; }
    .lg-roles strong, .lg-roles span { display: block; }
    .lg-roles span { color: #d5e6db; font-size: .96rem; }
    .lg-side svg { position: absolute; inset: auto 0 -1px; width: 100%; height: 180px; }

    .lg-main { display: flex; flex-direction: column; padding: clamp(20px, 3vw, 40px) clamp(16px, 5vw, 64px); }
    .lg-top { display: flex; justify-content: space-between; gap: 16px; }
    .lg-top a { display: inline-flex; align-items: center; gap: 9px; min-height: 44px; color: var(--green); font-weight: 500; text-decoration: none; }
    .lg-top a:hover, .lg-new a:hover { text-decoration: underline; text-underline-offset: 4px; }
    .lg-box { width: 100%; max-width: 440px; margin: auto; padding: 32px 0; }
    .lg-box .lg-brand { display: none; color: var(--deep); margin-bottom: 28px; }
    .lg h1 { margin: 0 0 6px; font-size: clamp(1.75rem, 3vw, 2.2rem); }
    .lg-intro { margin: 0 0 30px; color: var(--muted); }
    .lg-field { margin-bottom: 20px; }
    .lg-field label { display: block; margin-bottom: 7px; font-weight: 500; }
    .lg-input { position: relative; }
    .lg-input > i { position: absolute; left: 17px; top: 50%; transform: translateY(-50%); color: var(--green); pointer-events: none; }
    .lg-input input { width: 100%; height: 54px; padding: 0 16px 0 48px; border: 1px solid var(--line); border-radius: 10px; background: #fff; color: #17231c; font-size: 1rem; }
    .lg-input input[name=password] { padding-right: 58px; }
    .lg-input input:focus { outline: 3px solid rgba(142, 214, 10, .45); border-color: var(--green); }
    .lg-input input:-webkit-autofill { -webkit-box-shadow: 0 0 0 40px #f4f9ea inset; -webkit-text-fill-color: #17231c; }
    .lg-input input[aria-invalid=true] { border-color: var(--bad); }
    .lg-eye { position: absolute; right: 5px; top: 5px; width: 44px; height: 44px; border: 0; border-radius: 8px; background: none; color: var(--muted); }
    .lg-eye:hover { color: var(--green); }
    .lg-error { margin: 7px 0 0; color: var(--bad); font-size: .93rem; }
    .lg-ok { margin: 0 0 22px; padding: 13px 16px; border-radius: 10px; background: #eaf5d8; color: var(--deep); }
    .lg-ok.bad { background: #fdecea; color: #8a1c12; }
    .lg-remember { display: inline-flex; align-items: center; gap: 11px; min-height: 44px; cursor: pointer; }
    .lg-remember input { width: 20px; height: 20px; accent-color: var(--green); }
    .lg-send { width: 100%; min-height: 54px; margin-top: 14px; border: 0; border-radius: 10px; background: var(--green); color: #fff; font-weight: 600; font-size: 1.03rem; }
    .lg-send:hover { background: var(--deep); }
    .lg-send:disabled { opacity: .75; }
    .lg-help { margin: 18px 0 0; color: var(--muted); font-size: .95rem; }
    .lg-new { margin: 28px 0 0; padding-top: 22px; border-top: 1px solid #dde6e0; }
    .lg-new a { color: var(--green); font-weight: 600; text-decoration: none; display: inline-block; padding: 8px 0; }
    .lg-install { width: 100%; min-height: 48px; display: inline-flex; align-items: center; justify-content: center; gap: 10px; border: 1px solid #a9b8af; border-radius: 10px; background: #fff; color: var(--green); font-weight: 600; }
    .lg-install:hover { background: #eff6e4; }
    .lg-install:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }

    @media (max-width: 900px) {
        .lg { grid-template-columns: 1fr; }
        .lg-side { display: none; }
        .lg-box { margin: 0 auto; }
        .lg-box .lg-brand { display: inline-flex; }
    }
</style>
@endpush
