<style>
    /* Semua aturan dibatasi ke halaman yang memuat .kf-login, jadi dashboard tidak terpengaruh (mode SPA) */
    body:has(.kf-login) {
        color-scheme: dark;
        background: #07070a;
    }

    body:has(.kf-login)::before {
        content: '';
        position: fixed;
        inset: 0;
        z-index: 0;
        background:
            radial-gradient(ellipse at center, rgba(0, 0, 0, 0.2) 30%, rgba(0, 0, 0, 0.55) 100%),
            url("{{ asset('images/admin-auth-bg.jpg') }}") center / cover no-repeat;
    }

    .fi-simple-layout:has(.kf-login) {
        position: relative;
        z-index: 1;
        min-height: 100dvh;
    }

    .fi-simple-layout:has(.kf-login) .fi-simple-main-ctn {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }

    .fi-simple-layout .fi-simple-main:has(.kf-login) {
        width: 100%;
        max-width: 390px;
        margin: 0 auto;
        padding: 2rem 1.75rem;
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 1.25rem;
        background: rgba(10, 10, 14, 0.78);
        -webkit-backdrop-filter: blur(20px) saturate(140%);
        backdrop-filter: blur(20px) saturate(140%);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.07), 0 30px 70px -20px rgba(0, 0, 0, 0.85);
        --tw-ring-shadow: 0 0 #0000;
    }

    .kf-login {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        margin-bottom: 1.5rem;
        color: #fff;
    }
    .kf-login img { width: 2.25rem; height: 2.25rem; object-fit: contain; }
    .kf-login-name { font-size: 1.25rem; font-weight: 800; letter-spacing: -0.02em; }
    .kf-login-badge {
        padding: 0.2rem 0.55rem;
        border: 1px solid rgba(255, 45, 32, 0.45);
        border-radius: 9999px;
        background: rgba(255, 45, 32, 0.14);
        color: #ff8a82;
        font-size: 0.6875rem;
        font-weight: 700;
    }

    .fi-simple-main:has(.kf-login) .fi-simple-header-heading {
        color: #fff;
        font-size: 1.375rem;
        letter-spacing: -0.02em;
    }
    .fi-simple-main:has(.kf-login) .fi-simple-header-subheading { color: #a1a1aa; }

    .fi-simple-main:has(.kf-login) .fi-fo-field-label,
    .fi-simple-main:has(.kf-login) .fi-fo-field-label-content { color: #f4f4f5; }
    .fi-simple-main:has(.kf-login) .fi-fo-field-label sup { color: #ff6b61; }
    .fi-simple-main:has(.kf-login) .fi-fo-field-wrp-error-message { color: #fda4af; }

    .fi-simple-main:has(.kf-login) .fi-input-wrp {
        border-radius: 0.75rem;
        background: rgba(255, 255, 255, 0.06);
        box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.14);
    }
    .fi-simple-main:has(.kf-login) .fi-input-wrp:focus-within {
        box-shadow: 0 0 0 2px #ff2d20;
    }
    .fi-simple-main:has(.kf-login) .fi-input {
        color: #fff;
        -webkit-text-fill-color: #fff;
        caret-color: #ff2d20;
    }
    .fi-simple-main:has(.kf-login) .fi-input::placeholder {
        color: #71717a;
        -webkit-text-fill-color: #71717a;
    }
    .fi-simple-main:has(.kf-login) .fi-input:-webkit-autofill {
        -webkit-box-shadow: 0 0 0 100px #1a1a20 inset;
    }
    .fi-simple-main:has(.kf-login) .fi-input-wrp .fi-icon-btn { color: #a1a1aa; }

    .fi-simple-main:has(.kf-login) .fi-checkbox-input {
        background-color: rgba(255, 255, 255, 0.08);
        box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.25);
    }
    .fi-simple-main:has(.kf-login) .fi-checkbox-input:checked {
        background-color: #ff2d20;
        box-shadow: none;
    }
    .fi-simple-main:has(.kf-login) .fi-checkbox-input:focus-visible {
        box-shadow: 0 0 0 2px #ff2d20;
    }

    .fi-simple-main:has(.kf-login) button[type='submit'].fi-btn {
        width: 100%;
        min-height: 2.75rem;
        border-radius: 0.75rem;
        background: #ff2d20 !important;
        color: #fff !important;
    }
    .fi-simple-main:has(.kf-login) button[type='submit'].fi-btn:hover { background: #e0241a !important; }
    .fi-simple-main:has(.kf-login) button[type='submit'].fi-btn:focus-visible {
        outline: 2px solid #ff8a82;
        outline-offset: 2px;
    }
    .fi-simple-main:has(.kf-login) button[type='submit'].fi-btn svg { color: #fff; }

    @media (max-width: 420px) {
        .fi-simple-layout .fi-simple-main:has(.kf-login) { padding: 1.5rem 1.25rem; }
    }
</style>