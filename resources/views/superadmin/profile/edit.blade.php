@extends('layouts.superadmin')

@section('title', 'Profile')

@section('content')
@php
    $authUser = auth()->user();
    $userName = $authUser?->name ?: 'Super Admin';
    $userEmail = $authUser?->email ?: 'admin@admin.com';
    $userInitials = collect(explode(' ', (string) $userName))
        ->filter()
        ->map(fn ($p) => mb_substr($p, 0, 1))
        ->take(2)
        ->implode('');
    $userInitials = strtoupper($userInitials ?: 'SA');
@endphp

<style>
    .sa-profile-wrap {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
        max-width: 1400px;
        margin: 0 auto;
        min-width: 0;
    }

    .sa-profile-topbar {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        flex-wrap: wrap;
    }

    .sa-profile-top-actions {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .sa-profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        background: #FFF8E8;
        border: 1px solid #F5D998;
        color: #9B6E16;
        font-size: 11.5px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .sa-profile-title {
        font-family: 'Fraunces', Georgia, serif;
        font-size: clamp(1.75rem, 2.5vw + 1rem, 2.25rem);
        font-weight: 700;
        color: #0F172A;
        margin: 0;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }

    .sa-profile-subtitle {
        font-size: 14px;
        color: #64748B;
        margin-top: 6px;
        font-weight: 400;
    }

    .sa-profile-layout {
        display: grid;
        grid-template-columns: minmax(0, 360px) minmax(0, 1fr);
        gap: 24px;
        align-items: start;
    }

    .sa-card-panel {
        background: #FFFFFF;
        border: 1px solid #EBE5DB;
        border-radius: 18px;
        padding: 26px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.015);
        min-width: 0;
    }

    .sa-profile-hero {
        padding: 0;
        overflow: hidden;
    }

    .sa-profile-hero-top {
        background: linear-gradient(145deg, #0B1A2B 0%, #15253A 100%);
        padding: 28px 22px 34px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .sa-profile-hero-top::before,
    .sa-profile-hero-top::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
    }

    .sa-profile-hero-top::before {
        width: 160px;
        height: 160px;
        top: -60px;
        right: -40px;
        background: radial-gradient(circle, rgba(212, 175, 55, 0.28) 0%, rgba(212, 175, 55, 0) 70%);
    }

    .sa-profile-hero-top::after {
        width: 120px;
        height: 120px;
        bottom: -50px;
        left: -30px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.08) 0%, transparent 70%);
    }

    .sa-avatar-lg {
        position: relative;
        z-index: 1;
        width: 88px;
        height: 88px;
        border-radius: 24px;
        background: linear-gradient(145deg, #1A2B40 0%, #0B1A2B 100%);
        color: #E3B341;
        font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
        font-size: 30px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 0 0 3px rgba(227, 179, 65, 0.45), 0 12px 28px rgba(0, 0, 0, 0.28);
        margin-bottom: 16px;
    }

    .sa-summary-name {
        position: relative;
        z-index: 1;
        font-size: 20px;
        font-weight: 700;
        color: #FFFFFF;
        margin: 0;
    }

    .sa-summary-email {
        position: relative;
        z-index: 1;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.65);
        margin-top: 4px;
    }

    .sa-role-pill {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 14px;
        padding: 6px 12px;
        border-radius: 999px;
        background: #F4E6C3;
        color: #7A5513;
        font-size: 12px;
        font-weight: 700;
    }

    .sa-meta-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 18px;
    }

    .sa-meta-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        font-size: 13px;
        padding: 12px 14px;
        background: #FAF8F3;
        border-radius: 14px;
    }

    .sa-meta-key {
        color: #52606F;
        font-weight: 500;
    }

    .sa-meta-val {
        color: #0D1B2E;
        font-weight: 700;
        text-align: right;
    }

    .sa-meta-val.is-good { color: #0A5A4D; }
    .sa-meta-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #DCF3EC;
        color: #0A5A4D;
        font-size: 12px;
        font-weight: 700;
    }
    .sa-meta-status::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #14A06A;
    }

    .sa-forms-stack {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
    }

    .sa-form-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 18px;
        margin-bottom: 22px;
        border-bottom: 1px solid #F1ECE3;
    }

    .sa-form-header-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: #FFF8E8;
        border: 1px solid #F5D998;
        color: #B88E28;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-form-header-title {
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
        margin: 0;
    }

    .sa-form-header-desc {
        font-size: 12.5px;
        color: #64748B;
        margin-top: 2px;
        line-height: 1.4;
    }

    .sa-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }

    .sa-field-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    .sa-field-label {
        font-size: 13px;
        font-weight: 700;
        color: #1E293B;
    }

    .sa-field-input {
        width: 100%;
        background: #FFFFFF;
        border: 1.5px solid #D5CEBF;
        border-radius: 11px;
        padding: 11px 15px;
        font-size: 14px;
        font-weight: 600;
        color: #0F172A;
        outline: none;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        font-family: inherit;
    }

    .sa-field-input:focus {
        border-color: #D4AF37;
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.22);
        background: #FFFFFF;
    }

    .sa-field-input::placeholder {
        color: #94A3B8;
        font-weight: 400;
    }

    .sa-btn-gold {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 24px;
        border-radius: 12px;
        background: linear-gradient(135deg, #F5DE9B 0%, #D4AF37 50%, #B88E28 100%);
        color: #17130A;
        font-size: 13.5px;
        font-weight: 700;
        border: 0;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(212, 175, 55, 0.35);
        transition: all 0.2s ease;
        font-family: inherit;
    }

    .sa-btn-gold:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 22px rgba(212, 175, 55, 0.45);
    }

    .sa-btn-dark {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 24px;
        border-radius: 12px;
        background: #0B1A2B;
        color: #FFFFFF;
        font-size: 13.5px;
        font-weight: 700;
        border: 0;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(12, 15, 23, 0.25);
        transition: all 0.2s ease;
        font-family: inherit;
    }

    .sa-btn-dark:hover {
        background: #15253A;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(12, 15, 23, 0.35);
    }

    .sa-flash {
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 16px;
    }
    .sa-flash.is-ok {
        background: #DCF3EC;
        color: #0A5A4D;
        border: 1px solid #B7E4D2;
    }
    .sa-flash.is-err {
        background: #FDF0F0;
        color: #B3262B;
        border: 1px solid #F1C4C6;
    }

    @media (max-width: 1023px) {
        .sa-profile-wrap {
            gap: 16px;
            padding: 20px 16px 32px;
            max-width: 100%;
        }

        .sa-profile-top-actions {
            display: none !important;
        }

        .sa-profile-topbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0;
        }

        .sa-profile-badge {
            height: 32px;
            padding: 0 12px;
            background: #FBF0D3;
            border: 1px solid #ECD48B;
            color: #7A5513;
            font-size: 13px;
            width: max-content;
            margin-bottom: 12px;
        }

        .sa-profile-title {
            font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
            font-size: 30px;
            color: #0D1B2E;
        }

        .sa-profile-subtitle {
            color: #52606F;
            font-size: 14px;
            line-height: 1.45;
        }

        .sa-profile-layout {
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }

        .sa-card-panel {
            border-radius: 20px;
            border-color: #E6E1D6;
            padding: 18px;
            box-shadow: none;
        }

        .sa-profile-hero {
            padding: 0;
            border-radius: 20px;
        }

        .sa-profile-hero-top {
            padding: 24px 18px 28px;
        }

        .sa-avatar-lg {
            width: 80px;
            height: 80px;
            border-radius: 22px;
            font-size: 28px;
        }

        .sa-summary-name { font-size: 19px; }

        .sa-meta-list {
            padding: 14px;
            gap: 8px;
        }

        .sa-form-header {
            margin-bottom: 16px;
            padding-bottom: 14px;
        }

        .sa-form-header-title { font-size: 17px; }

        .sa-form-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
        }

        .sa-field-input {
            height: 48px;
            padding: 0 14px;
            border-radius: 12px;
            background: #FAF8F3;
            border: 1px solid #D9D4C8;
            font-size: 15px;
            font-weight: 500;
        }

        .sa-btn-gold,
        .sa-btn-dark {
            width: 100%;
            height: 50px;
            border-radius: 14px;
            font-size: 15px;
        }

        .sa-btn-gold:hover,
        .sa-btn-dark:hover {
            transform: none;
        }
    }
</style>

<div class="sa-profile-wrap">

    <div class="sa-profile-topbar">
        <div>
            <div class="sa-profile-badge">
                <svg style="width: 14px; height: 14px; color: #D4AF37;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <span>Account preferences</span>
            </div>

            <h1 class="sa-profile-title">Profile</h1>
            <div class="sa-profile-subtitle">Manage your administrator credentials and platform preferences.</div>
        </div>

        <div class="sa-profile-top-actions">
            <button type="button" class="sa-notif-btn" aria-label="Notifications">
                <svg style="width: 19px; height: 19px; color: #475569;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="sa-notif-dot"></span>
            </button>

            @include('superadmin.partials.user-header-menu')
        </div>
    </div>

    <div class="sa-profile-layout">

        <div class="sa-card-panel sa-profile-hero">
            <div class="sa-profile-hero-top">
                <div class="sa-avatar-lg">{{ $userInitials }}</div>
                <h2 class="sa-summary-name">{{ $userName }}</h2>
                <div class="sa-summary-email">{{ $userEmail }}</div>
                <div class="sa-role-pill">
                    <svg style="width: 12px; height: 12px;" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5m14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/>
                    </svg>
                    <span>Platform Superadmin</span>
                </div>
            </div>

            <div class="sa-meta-list">
                <div class="sa-meta-row">
                    <span class="sa-meta-key">Access level</span>
                    <span class="sa-meta-val is-good">Full control</span>
                </div>
                <div class="sa-meta-row">
                    <span class="sa-meta-key">Account status</span>
                    <span class="sa-meta-status">Active</span>
                </div>
                <div class="sa-meta-row">
                    <span class="sa-meta-key">Workspace scope</span>
                    <span class="sa-meta-val">Global (all firms)</span>
                </div>
                <div class="sa-meta-row">
                    <span class="sa-meta-key">Jurisdiction</span>
                    <span class="sa-meta-val">Multi-jurisdiction</span>
                </div>
            </div>
        </div>

        <div class="sa-forms-stack">

            <div class="sa-card-panel">
                <div class="sa-form-header">
                    <div class="sa-form-header-icon">
                        <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="sa-form-header-title">Personal details</h2>
                        <div class="sa-form-header-desc">Update your official name and platform login email.</div>
                    </div>
                </div>

                @if (session('status') === 'profile-updated')
                    <div class="sa-flash is-ok">Profile details saved successfully.</div>
                @endif

                @if ($errors->any() && ! $errors->has('current_password') && ! $errors->has('password'))
                    <div class="sa-flash is-err">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('superadmin.profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="sa-form-grid">
                        <div class="sa-field-group">
                            <label class="sa-field-label" for="profile_name">Full name *</label>
                            <input
                                id="profile_name"
                                type="text"
                                name="name"
                                class="sa-field-input"
                                value="{{ old('name', $userName) }}"
                                required
                                placeholder="e.g. Zain Sarfraz"
                            >
                        </div>

                        <div class="sa-field-group">
                            <label class="sa-field-label" for="profile_email">Email address *</label>
                            <input
                                id="profile_email"
                                type="email"
                                name="email"
                                class="sa-field-input"
                                value="{{ old('email', $userEmail) }}"
                                required
                                placeholder="e.g. admin@admin.com"
                            >
                        </div>
                    </div>

                    <div style="margin-top: 22px;">
                        <button type="submit" class="sa-btn-gold">
                            <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Save changes</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="sa-card-panel">
                <div class="sa-form-header">
                    <div class="sa-form-header-icon" style="background: #F1F5F9; border-color: #CBD5E1; color: #475569;">
                        <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="sa-form-header-title">Change password</h2>
                        <div class="sa-form-header-desc">Keep your account protected with a strong password.</div>
                    </div>
                </div>

                @if (session('status') === 'password-updated')
                    <div class="sa-flash is-ok">Password updated successfully.</div>
                @endif

                @if ($errors->has('current_password') || $errors->has('password') || $errors->has('password_confirmation'))
                    <div class="sa-flash is-err">{{ $errors->first('current_password') ?: ($errors->first('password') ?: $errors->first('password_confirmation')) }}</div>
                @endif

                <form method="POST" action="{{ route('superadmin.profile.password') }}">
                    @csrf
                    @method('PUT')

                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <div class="sa-field-group">
                            <label class="sa-field-label" for="current_password">Current password *</label>
                            <input
                                id="current_password"
                                type="password"
                                name="current_password"
                                class="sa-field-input"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                            >
                        </div>

                        <div class="sa-form-grid">
                            <div class="sa-field-group">
                                <label class="sa-field-label" for="password">New password *</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    class="sa-field-input"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Minimum 8 characters"
                                >
                            </div>

                            <div class="sa-field-group">
                                <label class="sa-field-label" for="password_confirmation">Confirm password *</label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    class="sa-field-input"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Re-type new password"
                                >
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 22px;">
                        <button type="submit" class="sa-btn-dark">
                            <svg style="width: 15px; height: 15px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span>Update password</span>
                        </button>
                    </div>
                </form>
            </div>

        </div>

    </div>

</div>
@endsection
