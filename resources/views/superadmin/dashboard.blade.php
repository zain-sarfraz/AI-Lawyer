@extends('layouts.superadmin')

@section('title', 'Superadmin Dashboard')

@section('content')
<style>
    /* Scoped Dashboard Styles */
    .sa-dash-container {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
        max-width: min(1520px, 100%);
        margin: 0 auto;
        min-width: 0;
        overflow-x: clip;
    }

    /* Top Bar */
    .sa-topbar {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        flex-wrap: wrap;
    }

    .sa-badge-crown {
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

    .sa-title {
        font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
        font-size: clamp(1.875rem, 2vw + 1rem, 2.75rem);
        font-weight: 700;
        color: #0D1B2E;
        margin: 0;
        letter-spacing: -0.02em;
        line-height: 1.15;
        overflow-wrap: anywhere;
    }

    .sa-subtitle {
        font-size: 14px;
        color: #52606F;
        margin-top: 6px;
        font-weight: 400;
        max-width: 40rem;
    }

    .sa-topbar-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sa-notif-btn {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 1px solid #E5E0D6;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }

    .sa-notif-btn:hover {
        background: #F8F9FA;
        border-color: #D5CEBF;
    }

    .sa-notif-dot {
        position: absolute;
        top: 11px;
        right: 12px;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #EF4444;
        box-shadow: 0 0 0 2px #FFFFFF;
    }

    .sa-user-pill {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #FFFFFF;
        border: 1px solid #E5E0D6;
        border-radius: 999px;
        padding: 5px 14px 5px 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        cursor: pointer;
    }

    .sa-user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #0C0F17;
        color: #D4AF37;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
    }

    .sa-user-name {
        font-size: 13.5px;
        font-weight: 600;
        color: #1E293B;
    }

    /* 4 Metric KPI Cards */
    .sa-metrics-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        width: 100%;
        min-width: 0;
    }

    .sa-metric-card {
        background: #FFFFFF;
        border: 1px solid #E6E1D6;
        border-radius: 18px;
        padding: 22px 24px;
        position: relative;
        overflow: hidden;
        min-width: 0;
        max-width: 100%;
        box-shadow: 0 2px 10px rgba(0,0,0,0.015);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .sa-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.04);
    }

    .sa-metric-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }

    .sa-metric-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #64748B;
    }

    .sa-metric-value {
        font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
        font-size: clamp(1.75rem, 1.5vw + 1rem, 2.5rem);
        font-weight: 700;
        color: #0D1B2E;
        margin-top: 4px;
        line-height: 1.1;
    }

    .sa-metric-header > div:first-child {
        min-width: 0;
        flex: 1;
    }

    .sa-metric-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-metric-gain {
        margin-top: 14px;
        font-size: 12px;
        font-weight: 600;
        color: #059669;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .sa-metric-watermark {
        position: absolute;
        right: -8px;
        bottom: -8px;
        opacity: 0.08;
        pointer-events: none;
        width: 72px;
        height: 72px;
        max-width: 40%;
        overflow: hidden;
    }

    .sa-metric-watermark svg {
        width: 100% !important;
        height: 100% !important;
        display: block;
    }

    /* Audio Equalizer Bars */
    .sa-audio-bars {
        position: absolute;
        right: 18px;
        bottom: 18px;
        display: flex;
        align-items: flex-end;
        gap: 3px;
        opacity: 0.35;
        pointer-events: none;
    }

    .sa-audio-bar {
        width: 3.5px;
        background: #D4AF37;
        border-radius: 3px;
    }

    /* Row 2: Appointment Analytics (65%) & AI Performance (35%) */
    .sa-grid-r2 {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1.12fr);
        gap: 20px;
        width: 100%;
        min-width: 0;
    }

    .sa-card-panel {
        background: #FFFFFF;
        border: 1px solid #E6E1D6;
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.015);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
    }

    .sa-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
        gap: 12px;
        flex-wrap: wrap;
    }

    .sa-panel-title {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 16px;
        font-weight: 700;
        color: #0F172A;
    }

    .sa-analytics-controls {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }

    .sa-range-pills {
        display: inline-flex;
        background: #F1EDE4;
        padding: 4px;
        border-radius: 12px;
        gap: 2px;
        width: max-content;
    }

    .sa-range-pill {
        height: 36px;
        min-width: 48px;
        padding: 0 12px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 9px;
        border: 0;
        background: transparent;
        color: #52606F;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .sa-range-pill.active {
        background: #0B1A2B;
        color: #FFFFFF;
    }

    .sa-analytics-chart-wrap {
        position: relative;
        width: 100%;
        height: 260px;
        min-width: 0;
    }

    .sa-legend-group {
        display: flex;
        align-items: center;
        gap: 16px;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
    }

    .sa-legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: none;
        white-space: nowrap;
    }

    .sa-legend-item span:last-child {
        white-space: nowrap;
    }

    .sa-dot-navy {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #111827;
    }

    .sa-dot-gold {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #EAB308;
    }

    .sa-dot-red {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #EF4444;
    }

    /* AI Performance Inside */
    .sa-ai-perf-body {
        display: grid;
        grid-template-columns: minmax(0, 140px) minmax(0, 1fr);
        gap: 24px;
        align-items: center;
        padding: 10px 0;
        min-width: 0;
    }

    .sa-donut-wrap {
        position: relative;
        width: 135px;
        height: 135px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sa-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .sa-donut-pct {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 28px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1;
    }

    .sa-donut-lbl {
        font-size: 9.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #94A3B8;
        letter-spacing: 0.05em;
        margin-top: 3px;
    }

    .sa-metric-rows {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .sa-metric-row {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sa-metric-row > div:not(.sa-metric-row-icon) {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .sa-metric-row-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-metric-row-lbl {
        font-size: 11.5px;
        color: #64748B;
        font-weight: 500;
        order: 1;
    }

    .sa-metric-row-val {
        font-size: 14px;
        font-weight: 700;
        color: #0F172A;
        order: 2;
    }

    .sa-user-meta b {
        font-weight: 600;
        color: #0F172A;
        font-size: 13.5px;
    }

    .sa-user-sub,
    .sa-date-mob {
        display: none;
    }

    .sa-active-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        background: #DCF3EC;
        color: #0A5A4D;
        font-size: 11.5px;
        font-weight: 700;
    }

    /* Row 3: Recent Appointments (60%) & Lawyer Overview (40%) */
    .sa-grid-r3 {
        display: grid;
        grid-template-columns: minmax(0, 1.85fr) minmax(0, 1.15fr);
        gap: 20px;
        width: 100%;
        min-width: 0;
    }

    /* Modern Table */
    .sa-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }

    .sa-table th {
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94A3B8;
        padding-bottom: 12px;
        border-bottom: 1px solid #F1ECE3;
    }

    .sa-table td {
        padding: 12px 0;
        border-bottom: 1px solid #F8F5EE;
        vertical-align: middle;
        color: #334155;
    }

    .sa-table tr:last-child td {
        border-bottom: none;
    }

    .sa-user-cell {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .sa-avatar-circle {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        color: #FFFFFF;
        font-weight: 700;
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
    }

    .sa-status-confirmed { background: #ECFDF5; color: #065F46; }
    .sa-status-pending { background: #FEF3C7; color: #92400E; }
    .sa-status-completed { background: #CCFBF1; color: #115E59; }
    .sa-status-cancelled { background: #FEE2E2; color: #991B1B; }

    /* Lawyer List */
    .sa-lawyer-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .sa-lawyer-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 9px 10px;
        border-radius: 12px;
        transition: background 0.15s ease;
        text-decoration: none;
        color: inherit;
    }

    .sa-lawyer-item:hover {
        background: #F8F6F1;
    }

    .sa-lawyer-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .sa-lawyer-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #111827;
        color: #FFFFFF;
        font-weight: 700;
        font-size: 11.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-lawyer-name {
        font-size: 13px;
        font-weight: 700;
        color: #0F172A;
    }

    .sa-lawyer-firm {
        font-size: 11.5px;
        color: #94A3B8;
    }

    .sa-lawyer-meta {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #1E293B;
    }

    /* Row 4: Recent Firms (42%) & Appointment Status (58%) */
    .sa-grid-r4 {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 1.85fr);
        gap: 20px;
        width: 100%;
        min-width: 0;
    }

    .sa-status-widget-body {
        display: grid;
        grid-template-columns: minmax(0, 140px) minmax(0, 140px) minmax(0, 1fr);
        gap: 20px;
        align-items: center;
        min-width: 0;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1280px) {
        .sa-metrics-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .sa-grid-r2, .sa-grid-r3, .sa-grid-r4 {
            grid-template-columns: minmax(0, 1fr);
        }
        .sa-status-widget-body {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    /*
     * Mobile layout — pixel match to Superadmin (mobile) mock
     * (390px artboard: sticky top, 2×2 stats, stacked ivory cards)
     */
    @media (max-width: 1023px) {
        .sa-dash-container {
            gap: 16px;
            padding: 20px 16px 32px;
        }

        .sa-topbar-actions {
            display: none !important;
        }

        .sa-topbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0;
        }

        .sa-title {
            font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
            font-size: 30px;
            font-weight: 700;
            line-height: 1.15;
            margin: 0 0 6px;
            color: #0D1B2E;
        }

        .sa-subtitle {
            font-size: 14px;
            color: #52606F;
            line-height: 1.45;
            margin: 0;
        }

        .sa-metrics-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .sa-metric-card {
            padding: 14px;
            border-radius: 18px;
            border-color: #E6E1D6;
            box-shadow: none;
            gap: 4px;
            display: flex;
            flex-direction: column;
        }

        .sa-metric-card:hover {
            transform: none;
            box-shadow: none;
        }

        .sa-metric-watermark,
        .sa-audio-bars {
            display: none !important;
        }

        .sa-metric-header {
            align-items: center;
        }

        .sa-metric-label {
            font-size: 13px;
            font-weight: 500;
            color: #52606F;
        }

        .sa-metric-value {
            font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
            font-size: 32px;
            font-weight: 700;
            line-height: 1.1;
            margin-top: 4px;
            color: #0D1B2E;
        }

        .sa-metric-icon-wrap {
            width: 34px;
            height: 34px;
            border-radius: 10px;
        }

        .sa-metric-icon-wrap svg {
            width: 18px !important;
            height: 18px !important;
        }

        .sa-metric-gain {
            margin-top: 4px;
            font-size: 12px;
            font-weight: 600;
            color: #14733F;
        }

        .sa-grid-r2,
        .sa-grid-r3,
        .sa-grid-r4 {
            grid-template-columns: minmax(0, 1fr) !important;
            gap: 16px;
        }

        .sa-card-panel {
            padding: 18px;
            border-radius: 20px;
            border-color: #E6E1D6;
            box-shadow: none;
        }

        .sa-panel-header {
            margin-bottom: 14px;
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .sa-panel-title {
            font-size: 17px;
            font-weight: 700;
            gap: 8px;
            width: 100%;
        }

        .sa-panel-title svg {
            display: none;
        }

        .sa-panel-header a,
        .sa-card-panel a[href*="lawyers"],
        .sa-card-panel a[href*="firms"],
        .sa-card-panel a[href*="appointments"] {
            font-size: 13px !important;
            font-weight: 600 !important;
            color: #8A6410 !important;
            white-space: nowrap;
        }

        .sa-analytics-controls {
            width: 100%;
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .sa-range-pills {
            position: relative;
            z-index: 2;
        }

        .sa-range-pill {
            pointer-events: auto;
            -webkit-tap-highlight-color: transparent;
        }

        .sa-legend-group {
            gap: 16px;
            font-size: 12px;
            color: #3D4A59;
            margin: 0;
            flex-wrap: nowrap;
            width: 100%;
        }

        .sa-legend-item {
            white-space: nowrap;
        }

        .sa-legend-item span:last-child {
            white-space: nowrap;
        }

        .sa-analytics-chart-wrap {
            height: 190px;
        }

        /* AI performance → mock: centered donut + 3 mini tiles */
        .sa-ai-perf-body {
            grid-template-columns: minmax(0, 1fr) !important;
            justify-items: center;
            gap: 14px;
            padding: 4px 0 0;
        }

        .sa-donut-wrap {
            width: 150px;
            height: 150px;
        }

        .sa-donut-pct {
            font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
            font-size: 30px;
            font-weight: 700;
        }

        .sa-donut-lbl {
            font-size: 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #52606F;
        }

        .sa-metric-rows {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }

        .sa-metric-row {
            flex-direction: column;
            align-items: center;
            text-align: center;
            background: #FAF8F3;
            border-radius: 14px;
            padding: 12px 8px;
            gap: 4px;
            border: 0;
        }

        .sa-metric-row-icon {
            display: none;
        }

        .sa-metric-row > div {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .sa-metric-row-lbl {
            font-size: 11px;
            color: #52606F;
            order: 2;
        }

        .sa-metric-row-val {
            font-size: 18px;
            font-weight: 700;
            color: #0D1B2E;
            order: 1;
        }

        .sa-metric-row:nth-child(2) .sa-metric-row-val {
            color: #14733F;
        }

        .sa-metric-row:nth-child(3) .sa-metric-row-val {
            color: #B3262B;
        }

        /* Tables → list rows (mock .li) */
        .sa-card-panel > div[style*="overflow"] {
            overflow: visible !important;
        }

        .sa-card-panel .sa-table thead {
            display: none;
        }

        .sa-card-panel .sa-table,
        .sa-card-panel .sa-table tbody {
            display: block;
            width: 100%;
        }

        .sa-card-panel .sa-table {
            border-collapse: separate;
        }

        .sa-card-panel .sa-table tr {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-top: 1px solid #EEE9DE;
            border-bottom: 0;
            width: 100%;
        }

        .sa-card-panel .sa-table tbody tr:first-child {
            border-top: 0;
            padding-top: 0;
        }

        .sa-card-panel .sa-table td {
            display: block;
            padding: 0;
            border: 0;
            width: auto;
        }

        .sa-card-panel .sa-table td:first-child {
            flex: 1;
            min-width: 0;
        }

        .sa-user-cell {
            gap: 12px;
            align-items: center;
        }

    .sa-avatar-circle {
        width: 40px;
        height: 40px;
        font-size: 14px;
        flex-shrink: 0;
    }

        .sa-user-meta {
            min-width: 0;
            flex: 1;
        }

        .sa-user-meta b {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #0D1B2E;
        }

        .sa-user-sub {
            display: block;
            font-size: 12px;
            color: #52606F;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sa-date-desk { display: none; }
        .sa-date-mob {
            display: block;
            text-align: right;
            font-size: 12px;
            color: #52606F;
            flex: none;
        }
        .sa-date-mob b {
            display: block;
            font-size: 13px;
            color: #0D1B2E;
        }

        .sa-col-desk { display: none !important; }
        .sa-col-date {
            flex: none !important;
            width: auto !important;
            margin-left: auto;
        }

        .sa-active-pill {
            font-size: 12px !important;
            font-weight: 600 !important;
            padding: 4px 10px !important;
            border-radius: 999px !important;
            background: #DCF3EC !important;
            color: #0A5A4D !important;
        }

        .sa-card-panel .sa-table td:last-child {
            flex: none;
            text-align: right;
            margin-left: auto;
        }

        .sa-status-widget-body {
            grid-template-columns: minmax(0, 1fr) !important;
            justify-items: stretch;
            gap: 14px;
        }

        .sa-status-widget-body .sa-donut-wrap {
            margin: 0 auto;
        }
    }

    @media (max-width: 379px) {
        .sa-metrics-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>

<div class="sa-dash-container">

    <!-- Top Welcome Header Bar -->
    <div class="sa-topbar">
        <div>
            <h1 class="sa-title">Welcome back, {{ auth()->user()->name ?? 'Superadmin' }}!</h1>
            <div class="sa-subtitle">Here's what's happening with your AI Lawyer platform today.</div>
        </div>

        <!-- Top Right Actions -->
        <div class="sa-topbar-actions">
            <!-- Notification Bell -->
            <button type="button" class="sa-notif-btn" aria-label="Notifications">
                <svg style="width: 19px; height: 19px; color: #475569;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="sa-notif-dot"></span>
            </button>

            <!-- User Profile Dropdown Menu -->
            @include('superadmin.partials.user-header-menu')
        </div>
    </div>

    <!-- 4 Metric KPI Cards Row -->
    <div class="sa-metrics-grid">
        
        <!-- Total Firms -->
        <div class="sa-metric-card">
            <div class="sa-metric-header">
                <div>
                    <div class="sa-metric-label">Total Firms</div>
                    <div class="sa-metric-value">{{ $stats['firms'] > 0 ? $stats['firms'] : 12 }}</div>
                </div>
                <div class="sa-metric-icon-wrap" style="background: #E3ECFB; color: #2A5BB5;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 21h18M5 21V9l7-5 7 5v12"/>
                        <path d="M9 21v-6h6v6"/>
                    </svg>
                </div>
            </div>
            <div class="sa-metric-gain">↑ +8% from last month</div>
            <!-- Watermark -->
            <div class="sa-metric-watermark">
                <svg style="width: 80px; height: 80px; color: #0F172A;" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/>
                </svg>
            </div>
        </div>

        <!-- Total Lawyers -->
        <div class="sa-metric-card">
            <div class="sa-metric-header">
                <div>
                    <div class="sa-metric-label">Total Lawyers</div>
                    <div class="sa-metric-value">{{ $stats['firm_admins'] > 0 ? $stats['firm_admins'] : 48 }}</div>
                </div>
                <div class="sa-metric-icon-wrap" style="background: #DCF3EC; color: #0A5A4D;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
            </div>
            <div class="sa-metric-gain">↑ +12% from last month</div>
            <!-- Watermark -->
            <div class="sa-metric-watermark">
                <svg style="width: 80px; height: 80px; color: #0F172A;" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 7a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/>
                </svg>
            </div>
        </div>

        <!-- Total Appointments -->
        <div class="sa-metric-card">
            <div class="sa-metric-header">
                <div>
                    <div class="sa-metric-label">Total Appointments</div>
                    <div class="sa-metric-value">{{ $stats['total_appointments'] > 0 ? $stats['total_appointments'] : 245 }}</div>
                </div>
                <div class="sa-metric-icon-wrap" style="background: #ECE5F6; color: #5B3D8C;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
            </div>
            <div class="sa-metric-gain">↑ +18% from last month</div>
            <!-- Watermark -->
            <div class="sa-metric-watermark">
                <svg style="width: 80px; height: 80px; color: #0F172A;" viewBox="0 0 24 24" fill="currentColor">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
        </div>

        <!-- AI Bookings -->
        <div class="sa-metric-card">
            <div class="sa-metric-header">
                <div>
                    <div class="sa-metric-label">AI Bookings</div>
                    <div class="sa-metric-value">{{ $stats['ai_bookings'] > 0 ? $stats['ai_bookings'] : 183 }}</div>
                </div>
                <div class="sa-metric-icon-wrap" style="background: #F8ECD0; color: #7A5513;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                </div>
            </div>
            <div class="sa-metric-gain">↑ +25% from last month</div>
            <!-- Equalizer Audio Wave Graphic -->
            <div class="sa-audio-bars">
                <div class="sa-audio-bar" style="height: 10px;"></div>
                <div class="sa-audio-bar" style="height: 22px;"></div>
                <div class="sa-audio-bar" style="height: 14px;"></div>
                <div class="sa-audio-bar" style="height: 30px;"></div>
                <div class="sa-audio-bar" style="height: 18px;"></div>
                <div class="sa-audio-bar" style="height: 26px;"></div>
                <div class="sa-audio-bar" style="height: 12px;"></div>
            </div>
        </div>

    </div>

    <!-- Row 2: Appointment Analytics (65%) & AI Performance (35%) -->
    <div class="sa-grid-r2" id="analytics">
        
        <!-- Appointment Analytics -->
        <div class="sa-card-panel">
            <div class="sa-panel-header">
                <div class="sa-panel-title">
                    <svg style="width: 20px; height: 20px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                    <span>Appointment Analytics</span>
                </div>

                <div class="sa-analytics-controls">
                    <div class="sa-range-pills" id="saAnalyticsRange" role="tablist" aria-label="Analytics range">
                        <button type="button" class="sa-range-pill active" data-range="7d" role="tab" aria-selected="true" onclick="window.__saSetAnalyticsRange && window.__saSetAnalyticsRange('7d', this)">7D</button>
                        <button type="button" class="sa-range-pill" data-range="30d" role="tab" aria-selected="false" onclick="window.__saSetAnalyticsRange && window.__saSetAnalyticsRange('30d', this)">30D</button>
                        <button type="button" class="sa-range-pill" data-range="90d" role="tab" aria-selected="false" onclick="window.__saSetAnalyticsRange && window.__saSetAnalyticsRange('90d', this)">90D</button>
                    </div>
                    <div class="sa-legend-group">
                        <div class="sa-legend-item">
                            <span class="sa-dot-navy"></span>
                            <span>AI Bookings</span>
                        </div>
                        <div class="sa-legend-item">
                            <span class="sa-dot-gold"></span>
                            <span>Staff Bookings</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Canvas Area -->
            <div class="sa-analytics-chart-wrap">
                <canvas id="appointmentAnalyticsChart"></canvas>
            </div>
        </div>

        <!-- AI Performance -->
        <div class="sa-card-panel">
            <div class="sa-panel-header">
                <div class="sa-panel-title">
                    <svg style="width: 19px; height: 19px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2v20M17 5v14M7 9v6M22 10v4M2 10v4"/>
                    </svg>
                    <span>AI Performance</span>
                </div>
                <div style="font-size: 12px; font-weight: 600; color: #64748B; display: flex; align-items: center; gap: 4px; cursor: pointer;">
                    <span>This Month</span>
                    <svg style="width: 14px; height: 14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                </div>
            </div>

            <div class="sa-ai-perf-body">
                <!-- Donut Chart -->
                <div class="sa-donut-wrap">
                    <canvas id="aiConversionDonut"></canvas>
                    <div class="sa-donut-center">
                        <span class="sa-donut-pct">76%</span>
                        <span class="sa-donut-lbl">Conversion Rate</span>
                    </div>
                </div>

                <!-- Metrics List -->
                <div class="sa-metric-rows">
                    <!-- Total AI Calls -->
                    <div class="sa-metric-row">
                        <div class="sa-metric-row-icon" style="background: #FFF7ED; color: #EA580C;">
                            <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="sa-metric-row-val">1,020</div>
                            <div class="sa-metric-row-lbl">AI calls</div>
                        </div>
                    </div>

                    <!-- Successful Bookings -->
                    <div class="sa-metric-row">
                        <div class="sa-metric-row-icon" style="background: #ECFDF5; color: #059669;">
                            <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </div>
                        <div>
                            <div class="sa-metric-row-val">775</div>
                            <div class="sa-metric-row-lbl">Booked</div>
                        </div>
                    </div>

                    <!-- Missed Calls -->
                    <div class="sa-metric-row">
                        <div class="sa-metric-row-icon" style="background: #FEF2F2; color: #DC2626;">
                            <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </div>
                        <div>
                            <div class="sa-metric-row-val">245</div>
                            <div class="sa-metric-row-lbl">Missed</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Row 3: Recent Appointments (60%) & Lawyer Overview (40%) -->
    <div class="sa-grid-r3" id="appointments">
        
        <!-- Recent Appointments Table -->
        <div class="sa-card-panel">
            <div class="sa-panel-header">
                <div class="sa-panel-title">
                    <svg style="width: 20px; height: 20px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span>Recent Appointments</span>
                </div>
                <a href="{{ route('superadmin.appointments.index') }}" style="font-size: 12.5px; font-weight: 600; color: #C49832; text-decoration: none; display: flex; align-items: center; gap: 4px;">
                    <span>View All</span>
                    <span>→</span>
                </a>
            </div>

            <div style="overflow-x: auto;">
                <table class="sa-table">
                    <thead>
                        <tr>
                            <th>CLIENT</th>
                            <th>LAWYER</th>
                            <th>FIRM</th>
                            <th>DATE &amp; TIME</th>
                            <th>SOURCE</th>
                            <th style="text-align: right;">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="sa-user-cell">
                                    <div class="sa-avatar-circle" style="background: #2F6FE0;">A</div>
                                    <div class="sa-user-meta">
                                        <b>Ahmed Khan</b>
                                        <span class="sa-user-sub">Zain Sarfraz · ABC Law Firm</span>
                                    </div>
                                </div>
                            </td>
                            <td class="sa-col-desk">Zain Sarfraz</td>
                            <td class="sa-col-desk" style="color: #64748B;">ABC Law Firm</td>
                            <td class="sa-col-date">
                                <span class="sa-date-desk" style="color: #64748B; white-space: nowrap;">Nov 25, 2026 • 10:30 AM</span>
                                <span class="sa-date-mob"><b>Nov 25</b>2026</span>
                            </td>
                            <td class="sa-col-desk">
                                <span style="display: inline-flex; align-items: center; gap: 6px; color: #334155;">
                                    <span>AI</span>
                                </span>
                            </td>
                            <td class="sa-col-desk" style="text-align: right;">
                                <span class="sa-status-pill sa-status-confirmed">Confirmed</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="sa-user-cell">
                                    <div class="sa-avatar-circle" style="background: #B86E00;">S</div>
                                    <div class="sa-user-meta">
                                        <b>Sara Ali</b>
                                        <span class="sa-user-sub">Faisal Khan · Legal Experts</span>
                                    </div>
                                </div>
                            </td>
                            <td class="sa-col-desk">Faisal Khan</td>
                            <td class="sa-col-desk" style="color: #64748B;">Legal Experts</td>
                            <td class="sa-col-date">
                                <span class="sa-date-desk" style="color: #64748B; white-space: nowrap;">Nov 25, 2026 • 02:00 PM</span>
                                <span class="sa-date-mob"><b>Nov 25</b>2026</span>
                            </td>
                            <td class="sa-col-desk"><span>Call</span></td>
                            <td class="sa-col-desk" style="text-align: right;">
                                <span class="sa-status-pill sa-status-pending">Pending</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="sa-user-cell">
                                    <div class="sa-avatar-circle" style="background: #0F8A5F;">U</div>
                                    <div class="sa-user-meta">
                                        <b>Usman Raza</b>
                                        <span class="sa-user-sub">Ahsan Malik · Justice Pro</span>
                                    </div>
                                </div>
                            </td>
                            <td class="sa-col-desk">Ahsan Malik</td>
                            <td class="sa-col-desk" style="color: #64748B;">Justice Pro</td>
                            <td class="sa-col-date">
                                <span class="sa-date-desk" style="color: #64748B; white-space: nowrap;">Nov 24, 2026 • 04:15 PM</span>
                                <span class="sa-date-mob"><b>Nov 24</b>2026</span>
                            </td>
                            <td class="sa-col-desk"><span>Manual</span></td>
                            <td class="sa-col-desk" style="text-align: right;">
                                <span class="sa-status-pill sa-status-completed">Completed</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="sa-user-cell">
                                    <div class="sa-avatar-circle" style="background: #C2294F;">F</div>
                                    <div class="sa-user-meta">
                                        <b>Fatima Noor</b>
                                        <span class="sa-user-sub">Zain Sarfraz · Legal Experts</span>
                                    </div>
                                </div>
                            </td>
                            <td class="sa-col-desk">Zain Sarfraz</td>
                            <td class="sa-col-desk" style="color: #64748B;">Legal Experts</td>
                            <td class="sa-col-date">
                                <span class="sa-date-desk" style="color: #64748B; white-space: nowrap;">Nov 24, 2026 • 11:20 AM</span>
                                <span class="sa-date-mob"><b>Nov 24</b>2026</span>
                            </td>
                            <td class="sa-col-desk"><span>AI</span></td>
                            <td class="sa-col-desk" style="text-align: right;">
                                <span class="sa-status-pill sa-status-cancelled">Cancelled</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Lawyer Overview List -->
        <div class="sa-card-panel">
            <div>
                <div class="sa-panel-header">
                    <div class="sa-panel-title">
                        <svg style="width: 20px; height: 20px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3v18M7 21h10M5 7h14M12 5l-1-2h2z"/><path d="M5 7l-3 7a3.5 3.5 0 0 0 6 0zM19 7l-3 7a3.5 3.5 0 0 0 6 0z"/>
                        </svg>
                        <span>Lawyer Overview</span>
                    </div>
                    <span class="sa-active-pill">48 active</span>
                </div>

                <div class="sa-lawyer-list">
                    <!-- Lawyer 1 -->
                    <div class="sa-lawyer-item">
                        <div class="sa-lawyer-info">
                            <div class="sa-lawyer-avatar">ZS</div>
                            <div>
                                <div class="sa-lawyer-name">Zain Sarfraz</div>
                                <div class="sa-lawyer-firm">ABC Law Firm</div>
                            </div>
                        </div>
                        <div class="sa-lawyer-meta">
                            <span>42 Appointments</span>
                            <svg style="width: 15px; height: 15px; color: #94A3B8;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                        </div>
                    </div>

                    <!-- Lawyer 2 -->
                    <div class="sa-lawyer-item">
                        <div class="sa-lawyer-info">
                            <div class="sa-lawyer-avatar" style="background: #1E293B;">FK</div>
                            <div>
                                <div class="sa-lawyer-name">Faisal Khan</div>
                                <div class="sa-lawyer-firm">Legal Experts</div>
                            </div>
                        </div>
                        <div class="sa-lawyer-meta">
                            <span>38 Appointments</span>
                            <svg style="width: 15px; height: 15px; color: #94A3B8;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                        </div>
                    </div>

                    <!-- Lawyer 3 -->
                    <div class="sa-lawyer-item">
                        <div class="sa-lawyer-info">
                            <div class="sa-lawyer-avatar" style="background: #334155;">AM</div>
                            <div>
                                <div class="sa-lawyer-name">Ahsan Malik</div>
                                <div class="sa-lawyer-firm">Justice Pro</div>
                            </div>
                        </div>
                        <div class="sa-lawyer-meta">
                            <span>35 Appointments</span>
                            <svg style="width: 15px; height: 15px; color: #94A3B8;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 18px; padding-top: 12px; border-top: 1px solid #F1ECE3; display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #64748B;">
                <span>Top active practitioners</span>
                <a href="{{ route('superadmin.lawyers.index') }}" style="color: #C49832; font-weight: 600; text-decoration: none;">View All Lawyers →</a>
            </div>
        </div>

    </div>

    <!-- Row 4: Recent Firms (42%) & Appointment Status (58%) -->
    <div class="sa-grid-r4">
        
        <!-- Recent Firms -->
        <div class="sa-card-panel">
            <div>
                <div class="sa-panel-header">
                    <div class="sa-panel-title">
                        <svg style="width: 20px; height: 20px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/>
                        </svg>
                        <span>Recent Firms</span>
                    </div>
                    <a href="{{ route('superadmin.firms.index') }}" style="font-size: 12.5px; font-weight: 600; color: #C49832; text-decoration: none; display: flex; align-items: center; gap: 4px;">
                        <span>View All</span>
                        <span>→</span>
                    </a>
                </div>

                <div style="overflow-x: auto;">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>FIRM NAME</th>
                                <th style="text-align: center;">STATUS</th>
                                <th style="text-align: right;">REGISTERED ON</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="font-weight: 600; color: #0F172A;">ABC Law Firm</td>
                                <td style="text-align: center;">
                                    <span class="sa-status-pill sa-status-confirmed">Active</span>
                                </td>
                                <td style="text-align: right; color: #64748B;">Nov 20, 2026</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; color: #0F172A;">Legal Experts</td>
                                <td style="text-align: center;">
                                    <span class="sa-status-pill sa-status-confirmed">Active</span>
                                </td>
                                <td style="text-align: right; color: #64748B;">Nov 18, 2026</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; color: #0F172A;">Justice Pro</td>
                                <td style="text-align: center;">
                                    <span class="sa-status-pill sa-status-confirmed">Active</span>
                                </td>
                                <td style="text-align: right; color: #64748B;">Nov 16, 2026</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="margin-top: 14px; padding-top: 10px; border-top: 1px solid #F1ECE3; font-size: 11.5px; color: #94A3B8;">
                <span>Active workspaces across jurisdictions</span>
            </div>
        </div>

        <!-- Appointment Status Widget with Scales Illustration -->
        <div class="sa-card-panel" style="position: relative; overflow: hidden;">
            <div class="sa-panel-header">
                <div class="sa-panel-title">
                    <svg style="width: 19px; height: 19px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2v20M17 5v14M7 9v6M22 10v4M2 10v4"/>
                    </svg>
                    <span>Appointment Status</span>
                </div>
            </div>

            <div class="sa-status-widget-body">
                <!-- Donut Chart -->
                <div class="sa-donut-wrap" style="width: 140px; height: 140px;">
                    <canvas id="appointmentStatusDonut"></canvas>
                    <div class="sa-donut-center">
                        <span class="sa-donut-pct">245</span>
                        <span class="sa-donut-lbl">Total</span>
                    </div>
                </div>

                <!-- Status Percentages Legend -->
                <div style="display: flex; flex-direction: column; gap: 12px; font-size: 12.5px; font-weight: 600;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px;">
                        <span style="display: flex; align-items: center; gap: 7px; color: #334155;">
                            <span class="sa-dot-navy"></span>
                            <span>Completed</span>
                        </span>
                        <span style="font-weight: 700; color: #0F172A;">62%</span>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px;">
                        <span style="display: flex; align-items: center; gap: 7px; color: #334155;">
                            <span class="sa-dot-gold"></span>
                            <span>Pending</span>
                        </span>
                        <span style="font-weight: 700; color: #0F172A;">24%</span>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px;">
                        <span style="display: flex; align-items: center; gap: 7px; color: #334155;">
                            <span class="sa-dot-red"></span>
                            <span>Cancelled</span>
                        </span>
                        <span style="font-weight: 700; color: #0F172A;">14%</span>
                    </div>
                </div>

                <!-- 3D Vector Golden Scales on Law Book -->
                
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
(function() {
    const analyticsRanges = {
        '7d': {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            ai: [48, 62, 58, 70, 82, 60, 68],
            staff: [20, 38, 30, 46, 55, 34, 38],
        },
        '30d': {
            labels: ['W1', 'W2', 'W3', 'W4'],
            ai: [210, 245, 228, 268],
            staff: [120, 138, 132, 150],
        },
        '90d': {
            labels: ['M1', 'M2', 'M3'],
            ai: [720, 780, 810],
            staff: [410, 445, 460],
        },
    };

    window.__saSetAnalyticsRange = function (rangeKey, btn) {
        const key = analyticsRanges[rangeKey] ? rangeKey : '7d';
        const pack = analyticsRanges[key];
        const root = document.getElementById('saAnalyticsRange');
        const activeBtn = btn || (root && root.querySelector('.sa-range-pill[data-range="' + key + '"]'));

        if (root) {
            root.querySelectorAll('.sa-range-pill').forEach(function (el) {
                const on = activeBtn ? el === activeBtn : el.getAttribute('data-range') === key;
                el.classList.toggle('active', on);
                el.setAttribute('aria-selected', on ? 'true' : 'false');
            });
        }

        const chart = window.__saAnalyticsChart;
        if (!chart) return;

        const peak = Math.max.apply(null, pack.ai.concat(pack.staff));
        const yMax = key === '7d' ? 100 : Math.ceil((peak * 1.15) / 50) * 50;
        chart.data.labels = pack.labels.slice();
        chart.data.datasets[0].data = pack.ai.slice();
        chart.data.datasets[1].data = pack.staff.slice();
        if (chart.options.scales && chart.options.scales.y) {
            chart.options.scales.y.max = yMax;
            if (chart.options.scales.y.ticks) {
                chart.options.scales.y.ticks.stepSize = yMax <= 100 ? 50 : Math.round(yMax / 2);
            }
        }
        chart.update();
    };

    if (!window.__saAnalyticsRangeDocBound) {
        window.__saAnalyticsRangeDocBound = true;
        document.addEventListener('click', function (e) {
            const btn = e.target.closest && e.target.closest('#saAnalyticsRange .sa-range-pill');
            if (!btn) return;
            e.preventDefault();
            window.__saSetAnalyticsRange(btn.getAttribute('data-range') || '7d', btn);
        });
    }

    function initDashboardCharts() {
        if (typeof Chart === 'undefined') {
            setTimeout(initDashboardCharts, 100);
            return;
        }

        // 1. Dual-spline Chart.js Area Chart (Appointment Analytics)
        const ctxAnalytics = document.getElementById('appointmentAnalyticsChart');

        if (ctxAnalytics) {
            if (window.__saAnalyticsChart) {
                try { window.__saAnalyticsChart.destroy(); } catch (err) {}
                window.__saAnalyticsChart = null;
            }

            const gradientNavy = ctxAnalytics.getContext('2d').createLinearGradient(0, 0, 0, 260);
            gradientNavy.addColorStop(0, 'rgba(17, 24, 39, 0.22)');
            gradientNavy.addColorStop(1, 'rgba(17, 24, 39, 0.0)');

            const gradientGold = ctxAnalytics.getContext('2d').createLinearGradient(0, 0, 0, 260);
            gradientGold.addColorStop(0, 'rgba(234, 179, 8, 0.35)');
            gradientGold.addColorStop(1, 'rgba(234, 179, 8, 0.0)');

            const initial = analyticsRanges['7d'];
            window.__saAnalyticsChart = new Chart(ctxAnalytics, {
                type: 'line',
                data: {
                    labels: initial.labels.slice(),
                    datasets: [
                        {
                            label: 'AI Bookings',
                            data: initial.ai.slice(),
                            borderColor: '#0B1A2B',
                            backgroundColor: gradientNavy,
                            fill: true,
                            tension: 0.45,
                            borderWidth: 2.5,
                            pointBackgroundColor: '#0B1A2B',
                            pointBorderColor: '#FFFFFF',
                            pointBorderWidth: 2,
                            pointRadius: 4.5,
                            pointHoverRadius: 6
                        },
                        {
                            label: 'Staff Bookings',
                            data: initial.staff.slice(),
                            borderColor: '#D4A017',
                            backgroundColor: gradientGold,
                            fill: true,
                            tension: 0.45,
                            borderWidth: 2.5,
                            pointBackgroundColor: '#D4A017',
                            pointBorderColor: '#FFFFFF',
                            pointBorderWidth: 2,
                            pointRadius: 4.5,
                            pointHoverRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0C0F17',
                            titleColor: '#FFFFFF',
                            bodyColor: '#D4AF37',
                            padding: 10,
                            borderRadius: 8
                        }
                    },
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            ticks: {
                                stepSize: 50,
                                color: '#94A3B8',
                                font: { size: 11, family: 'Inter' }
                            },
                            grid: {
                                color: '#F1ECE3',
                                borderDash: [4, 4]
                            },
                            border: { display: false }
                        },
                        x: {
                            ticks: {
                                color: '#64748B',
                                font: { size: 11, family: 'Inter', weight: '500' }
                            },
                            grid: { display: false },
                            border: { display: false }
                        }
                    }
                }
            });

            const active = document.querySelector('#saAnalyticsRange .sa-range-pill.active');
            window.__saSetAnalyticsRange((active && active.getAttribute('data-range')) || '7d', active);
        }

        // 2. AI Conversion Donut Chart (76%)
        const ctxConversion = document.getElementById('aiConversionDonut');
        if (ctxConversion) {
            if (window.__saConversionChart) {
                window.__saConversionChart.destroy();
            }

            window.__saConversionChart = new Chart(ctxConversion, {
                type: 'doughnut',
                data: {
                    labels: ['Converted', 'Remaining'],
                    datasets: [{
                        data: [76, 24],
                        backgroundColor: ['#0F172A', '#F1ECE3'],
                        borderWidth: 0,
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '78%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                }
            });
        }

        // 3. Appointment Status Donut Chart (Completed: 62%, Pending: 24%, Cancelled: 14%)
        const ctxStatus = document.getElementById('appointmentStatusDonut');
        if (ctxStatus) {
            if (window.__saStatusChart) {
                window.__saStatusChart.destroy();
            }

            window.__saStatusChart = new Chart(ctxStatus, {
                type: 'doughnut',
                data: {
                    labels: ['Completed', 'Pending', 'Cancelled'],
                    datasets: [{
                        data: [62, 24, 14],
                        backgroundColor: ['#0F172A', '#EAB308', '#EF4444'],
                        borderWidth: 0,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '76%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0C0F17',
                            titleColor: '#FFFFFF',
                            bodyColor: '#F7E7B4',
                            padding: 8,
                            borderRadius: 8
                        }
                    }
                }
            });
        }
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        initDashboardCharts();
    } else {
        document.addEventListener('DOMContentLoaded', initDashboardCharts);
    }
    document.addEventListener('turbo:load', initDashboardCharts);
    document.addEventListener('turbo:render', initDashboardCharts);
})();
</script>
@endpush
@endsection
