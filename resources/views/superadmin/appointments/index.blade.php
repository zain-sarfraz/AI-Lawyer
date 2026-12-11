@extends('layouts.superadmin')

@section('title', 'Appointments')

@section('content')
<style>
    .sa-appts-container {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
        max-width: 1520px;
        margin: 0 auto;
    }

    .sa-appts-topbar {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        flex-wrap: wrap;
    }

    .sa-appts-badge {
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

    .sa-appts-title {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 36px;
        font-weight: 700;
        color: #0F172A;
        margin: 0;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }

    .sa-appts-subtitle {
        font-size: 14px;
        color: #64748B;
        margin-top: 6px;
        font-weight: 400;
    }

    .sa-appts-top-actions {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    /* 4 KPI Cards */
    .sa-appts-metrics {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
    }

    .sa-appt-metric-card {
        background: #FFFFFF;
        border: 1px solid #EBE5DB;
        border-radius: 18px;
        padding: 22px 24px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.015);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .sa-appt-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
    }

    .sa-appt-metric-header {
        display: flex;
        align-items: flex-start;
        gap: 16px;
    }

    .sa-appt-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-appt-metric-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #64748B;
    }

    .sa-appt-metric-val {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 34px;
        font-weight: 700;
        color: #0F172A;
        margin-top: 2px;
        line-height: 1.1;
    }

    .sa-appt-metric-note {
        margin-top: 14px;
        font-size: 12px;
        font-weight: 600;
        color: #64748B;
    }

    .sa-appt-metric-note.is-good { color: #059669; }
    .sa-appt-metric-note.is-gold { color: #B8860B; }

    .sa-card-spline {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 120px;
        height: 46px;
        opacity: 0.7;
        pointer-events: none;
    }

    /* Main Panel */
    .sa-appts-panel {
        background: #FFFFFF;
        border: 1px solid #EBE5DB;
        border-radius: 18px;
        padding: 24px 28px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.015);
    }

    .sa-appts-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 14px;
    }

    .sa-appts-panel-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
    }

    .sa-filter-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .sa-search-wrap {
        position: relative;
        width: 240px;
    }

    .sa-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: 15px;
        height: 15px;
        color: #94A3B8;
        pointer-events: none;
    }

    .sa-search-input {
        width: 100%;
        background: #F8F6F1;
        border: 1px solid #E5E0D6;
        border-radius: 999px;
        padding: 7px 14px 7px 34px;
        font-size: 13px;
        color: #1E293B;
        outline: none;
        transition: all 0.2s ease;
    }

    .sa-search-input:focus {
        border-color: #D4AF37;
        background: #FFFFFF;
    }

    .sa-select-pill {
        background: #F8F6F1;
        border: 1px solid #E5E0D6;
        border-radius: 999px;
        padding: 7px 28px 7px 14px;
        font-size: 13px;
        font-weight: 500;
        color: #1E293B;
        outline: none;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
    }

    .sa-select-pill:focus {
        border-color: #D4AF37;
    }

    .sa-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        padding: 14px 16px;
        margin-bottom: 18px;
        background: #FAF8F3;
        border: 1px solid #EFEAE0;
        border-radius: 14px;
    }

    .sa-date-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #FFFFFF;
        border: 1px solid #E5E0D6;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
        color: #64748B;
    }

    .sa-date-input {
        border: none;
        background: transparent;
        font-size: 12.5px;
        font-weight: 500;
        color: #1E293B;
        outline: none;
        cursor: pointer;
    }

    .sa-apply-btn {
        background: #0C0F17;
        color: #FFFFFF;
        border: none;
        border-radius: 999px;
        padding: 7px 15px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: opacity 0.15s ease;
    }

    .sa-apply-btn:hover {
        opacity: 0.9;
    }

    .sa-count-pill {
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        background: #F1ECE3;
        color: #64748B;
    }

    .sa-reset-link {
        font-size: 12.5px;
        font-weight: 600;
        color: #9B6E16;
        text-decoration: none;
        padding: 6px 10px;
    }

    .sa-reset-link:hover {
        text-decoration: underline;
    }

    /* Table */
    .sa-appts-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .sa-appts-table th {
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94A3B8;
        padding: 12px 14px 12px 8px;
        border-bottom: 1px solid #F1ECE3;
        white-space: nowrap;
    }

    .sa-appts-table td {
        padding: 14px 14px 14px 8px;
        border-bottom: 1px solid #F8F5EE;
        vertical-align: middle;
        color: #334155;
    }

    .sa-appts-table tr:hover td {
        background: #FAFAF7;
    }

    .sa-appts-table tr:last-child td {
        border-bottom: none;
    }

    .sa-client-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .sa-client-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #0C0F17;
        color: #FFFFFF;
        font-weight: 700;
        font-size: 11.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-source-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
    }

    .sa-source-ai {
        background: #EEF2FF;
        color: #4338CA;
    }

    .sa-source-manual {
        background: #F1F5F9;
        color: #475569;
    }

    .sa-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: capitalize;
    }

    .sa-status-confirmed { background: #ECFDF5; color: #065F46; }
    .sa-status-pending { background: #FFFBEB; color: #92400E; }
    .sa-status-completed { background: #EFF6FF; color: #1E40AF; }
    .sa-status-cancelled, .sa-status-no_show { background: #FEF2F2; color: #991B1B; }
    .sa-status-rescheduled { background: #F5F3FF; color: #5B21B6; }

    .sa-view-detail-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 0;
        background: #F8F6F1;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .sa-view-detail-btn:hover {
        background: #E5E0D6;
        color: #0F172A;
    }

    .sa-pagination-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding-top: 14px;
        border-top: 1px solid #F1ECE3;
        flex-wrap: wrap;
        gap: 12px;
    }

    .sa-pagination-info {
        font-size: 12.5px;
        color: #64748B;
    }

    .sa-pages-nav {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sa-page-num {
        min-width: 30px;
        height: 30px;
        padding: 0 8px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        border: 1px solid #E5E0D6;
        background: #FFFFFF;
        transition: all 0.15s ease;
    }

    .sa-page-num:hover {
        border-color: #CBD5E1;
        background: #F8F9FA;
    }

    .sa-page-num.active {
        background: #0C0F17;
        color: #FFFFFF;
        border-color: #0C0F17;
    }

    .sa-appts-mobile-list { display: none; }
    .sa-filter-grid { display: contents; }

    /* Mobile appointment card (teal mock) */
    .sa-ax {
        --ax-teal: #0F766E;
        --ax-teal-deep: #115E59;
        --ax-ink: #134E4A;
        --ax-muted: #64748B;
        --ax-cyan: #E6F7F6;
        --ax-peach: #FFF1E4;
        --ax-peach-ink: #C2410C;
        position: relative;
        overflow: hidden;
        border: 1px solid #D9EEEB;
        border-radius: 28px;
        padding: 18px;
        background: #fff;
        box-shadow: 0 10px 28px rgba(15, 118, 110, 0.08);
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .sa-ax::before,
    .sa-ax::after {
        content: '';
        position: absolute;
        pointer-events: none;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(45, 212, 191, 0.22) 0%, rgba(45, 212, 191, 0) 70%);
    }
    .sa-ax::before {
        width: 160px;
        height: 160px;
        top: -70px;
        right: -50px;
    }
    .sa-ax::after {
        width: 140px;
        height: 140px;
        bottom: -60px;
        left: -45px;
        background: radial-gradient(circle, rgba(15, 118, 110, 0.12) 0%, rgba(15, 118, 110, 0) 70%);
    }
    .sa-ax-h {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .sa-ax-av {
        width: 52px;
        height: 52px;
        border-radius: 16px;
        background: linear-gradient(145deg, #14B8A6 0%, #0F766E 55%, #115E59 100%);
        color: #fff;
        font-weight: 800;
        font-size: 16px;
        letter-spacing: 0.02em;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: none;
        box-shadow: 0 8px 16px rgba(15, 118, 110, 0.28);
    }
    .sa-ax-m { flex: 1; min-width: 0; padding-top: 2px; }
    .sa-ax-m b {
        display: block;
        font-size: 18px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--ax-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sa-ax-m span {
        display: block;
        font-size: 13px;
        color: var(--ax-muted);
        margin-top: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sa-ax-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 11px;
        border-radius: 999px;
        flex: none;
        white-space: nowrap;
        text-transform: capitalize;
        background: var(--ax-peach);
        color: var(--ax-peach-ink);
    }
    .sa-ax-status svg { width: 13px; height: 13px; flex: none; }
    .sa-ax-status.is-confirmed,
    .sa-ax-status.is-completed { background: #DCF3EC; color: #0A5A4D; }
    .sa-ax-status.is-pending { background: var(--ax-peach); color: var(--ax-peach-ink); }
    .sa-ax-status.is-cancelled,
    .sa-ax-status.is-no_show { background: #FDF0F0; color: #B3262B; }
    .sa-ax-status.is-rescheduled { background: #ECE5F6; color: #5B3D8C; }
    .sa-ax-tags {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .sa-ax-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 700;
        padding: 7px 12px;
        border-radius: 999px;
        white-space: nowrap;
        max-width: 100%;
    }
    .sa-ax-tag svg { width: 14px; height: 14px; flex: none; }
    .sa-ax-tag span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .sa-ax-tag.is-ai { background: var(--ax-cyan); color: var(--ax-teal-deep); }
    .sa-ax-tag.is-manual { background: #F1EDE4; color: #52606F; }
    .sa-ax-tag.is-service { background: var(--ax-peach); color: #9A3412; }
    .sa-ax-meta {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
        color: #334155;
    }
    .sa-ax-meta div {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .sa-ax-meta svg {
        width: 16px;
        height: 16px;
        color: var(--ax-teal);
        flex: none;
    }
    .sa-ax-meta span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .sa-ax-k {
        position: relative;
        z-index: 1;
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        gap: 0;
        background: var(--ax-cyan);
        border-radius: 18px;
        padding: 14px 12px;
    }
    .sa-ax-k > div {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 0 10px;
        min-width: 0;
    }
    .sa-ax-k > div + div {
        border-left: 1px solid rgba(15, 118, 110, 0.18);
    }
    .sa-ax-k-ic {
        width: 28px;
        height: 28px;
        border-radius: 9px;
        background: rgba(15, 118, 110, 0.12);
        color: var(--ax-teal);
        display: flex;
        align-items: center;
        justify-content: center;
        flex: none;
    }
    .sa-ax-k-ic svg { width: 15px; height: 15px; }
    .sa-ax-k small {
        display: block;
        font-size: 10px;
        letter-spacing: 0.08em;
        font-weight: 700;
        color: #5B7C7A;
        margin-bottom: 4px;
    }
    .sa-ax-k .date {
        display: block;
        font-size: 14px;
        color: var(--ax-ink);
        font-weight: 800;
        line-height: 1.25;
    }
    .sa-ax-k .time {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 3px;
        font-size: 13px;
        color: var(--ax-ink);
        font-weight: 700;
    }
    .sa-ax-k .time svg { width: 12px; height: 12px; color: var(--ax-teal); }
    .sa-ax-k .fee {
        display: block;
        font-size: 20px;
        color: var(--ax-ink);
        font-weight: 800;
        line-height: 1.15;
    }
    .sa-ax-acts {
        position: relative;
        z-index: 1;
        display: flex;
    }
    .sa-ax-acts button {
        height: 50px;
        width: 100%;
        border-radius: 999px;
        border: 0;
        background: linear-gradient(90deg, #0F766E 0%, #115E59 55%, #134E4A 100%);
        color: #fff;
        font-weight: 700;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        font-family: inherit;
        box-shadow: 0 10px 20px rgba(15, 118, 110, 0.28);
        padding: 0 18px;
    }
    .sa-ax-acts button .chev {
        margin-left: auto;
        width: 18px;
        height: 18px;
        opacity: 0.9;
    }

    @media (max-width: 1280px) {
        .sa-appts-metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1023px) {
        .sa-appts-container {
            gap: 16px;
            padding: 20px 16px 32px;
            max-width: 100%;
            min-width: 0;
        }

        .sa-appts-top-actions .sa-notif-btn,
        .sa-appts-top-actions .sa-user-menu-wrapper {
            display: none !important;
        }

        .sa-appts-topbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0;
        }

        .sa-appts-badge {
            height: 32px;
            padding: 0 12px;
            background: #FBF0D3;
            border: 1px solid #ECD48B;
            color: #7A5513;
            font-size: 13px;
            width: max-content;
            margin-bottom: 12px;
        }

        .sa-appts-title {
            font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
            font-size: 30px;
            color: #0D1B2E;
        }

        .sa-appts-subtitle {
            color: #52606F;
            font-size: 14px;
            line-height: 1.45;
        }

        .sa-appts-metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .sa-appt-metric-card {
            padding: 14px;
            border-radius: 18px;
            border-color: #E6E1D6;
            box-shadow: none;
            display: flex;
            flex-direction: column;
            gap: 4px;
            overflow: hidden;
        }

        .sa-appt-metric-card:hover {
            transform: none;
            box-shadow: none;
        }

        .sa-appt-metric-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-direction: row-reverse;
            gap: 8px;
        }

        .sa-appt-metric-header > div:last-child {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .sa-appt-icon-wrap {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            flex: none;
        }

        .sa-appt-icon-wrap svg {
            width: 18px !important;
            height: 18px !important;
        }

        .sa-appt-metric-label {
            font-size: 13px;
            color: #52606F;
            font-weight: 500;
        }

        .sa-appt-metric-val {
            font-family: 'Playfair Display', 'Fraunces', Georgia, serif;
            font-size: 32px;
            font-weight: 700;
            line-height: 1.1;
            color: #0D1B2E;
        }

        .sa-appt-metric-note {
            margin-top: 0;
            font-size: 12px;
            font-weight: 600;
        }

        .sa-appt-metric-note.is-good { color: #14733F; }
        .sa-appt-metric-note.is-gold { color: #7A5513; }

        .sa-card-spline {
            position: static;
            width: 100%;
            height: 26px;
            margin-top: 6px;
            display: block;
            opacity: 1;
        }

        .sa-appts-panel {
            border-radius: 20px;
            border-color: #E6E1D6;
            padding: 18px;
            box-shadow: none;
        }

        .sa-appts-panel-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 14px;
        }

        .sa-appts-panel-title svg { display: none; }
        .sa-appts-panel-title { font-size: 17px; flex-wrap: wrap; }

        .sa-filter-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            padding: 0;
            margin-bottom: 14px;
            background: transparent;
            border: 0;
            border-radius: 0;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow: hidden;
        }

        .sa-filter-bar > .sa-select-pill {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .sa-filter-bar .sa-search-wrap {
            width: 100% !important;
            max-width: 100% !important;
            flex: none !important;
        }

        .sa-filter-bar .sa-search-input,
        .sa-filter-bar .sa-select-pill,
        .sa-filter-bar .sa-date-group {
            width: 100%;
            max-width: 100%;
            height: 48px;
            border-radius: 12px !important;
            background: #FAF8F3 !important;
            border: 1px solid #D9D4C8 !important;
            font-size: 15px !important;
        }

        .sa-filter-bar .sa-search-input {
            padding-left: 40px !important;
            padding-right: 14px !important;
        }

        .sa-filter-bar .sa-date-group {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            justify-content: center;
            gap: 2px;
            height: auto !important;
            min-height: 48px;
            padding: 8px 14px;
            box-sizing: border-box;
            min-width: 0;
            overflow: hidden;
        }

        .sa-filter-bar .sa-date-group > span {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748B;
            line-height: 1.2;
        }

        .sa-filter-bar .sa-date-input {
            font-size: 14px;
            width: 100%;
            min-width: 0;
            max-width: 100%;
            text-align: left;
            box-sizing: border-box;
        }

        .sa-filter-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
            width: 100%;
            min-width: 0;
        }

        .sa-filter-grid .sa-select-pill,
        .sa-filter-grid .sa-date-group {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .sa-apply-btn {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
        }

        .ui-table-wrap { display: none !important; }

        .sa-appts-mobile-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-width: 0;
            max-width: 100%;
        }

        /* Appointment cards — fit narrow phones without clipping */
        .sa-ax {
            padding: 14px;
            border-radius: 22px;
            gap: 12px;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .sa-ax-h {
            flex-wrap: wrap;
            gap: 10px;
        }

        .sa-ax-av {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            font-size: 14px;
        }

        .sa-ax-m {
            flex: 1 1 calc(100% - 120px);
            min-width: 0;
        }

        .sa-ax-m b,
        .sa-ax-m span {
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
            word-break: break-word;
        }

        .sa-ax-m b { font-size: 16px; }
        .sa-ax-m span { font-size: 12.5px; }

        .sa-ax-status {
            margin-left: auto;
            max-width: 100%;
            font-size: 11px;
            padding: 5px 10px;
        }

        .sa-ax-tag {
            max-width: 100%;
            white-space: normal;
            padding: 6px 10px;
        }

        .sa-ax-tag span {
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
            word-break: break-word;
        }

        .sa-ax-meta span {
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
            word-break: break-word;
        }

        .sa-ax-k {
            grid-template-columns: 1fr;
            gap: 12px;
            padding: 12px;
            border-radius: 14px;
        }

        .sa-ax-k > div {
            padding: 0;
            align-items: center;
        }

        .sa-ax-k > div + div {
            border-left: 0;
            border-top: 1px solid rgba(15, 118, 110, 0.18);
            padding-top: 12px;
        }

        .sa-ax-k .date {
            font-size: 14px;
        }

        .sa-ax-k .fee {
            font-size: 18px;
            overflow: visible;
            word-break: break-word;
        }

        .sa-ax-acts button {
            height: 46px;
            font-size: 14px;
            padding: 0 14px;
        }

        .sa-pagination-bar {
            flex-wrap: wrap;
            gap: 12px;
            padding-top: 14px;
            border-top: 1px solid #EEE9DE;
            margin-top: 14px;
        }

        .sa-page-num {
            width: 40px;
            height: 40px;
            border-radius: 10px;
        }
    }
</style>

<div class="sa-appts-container" x-data="{ activeAppt: null }">

    <!-- Top Bar -->
    <div class="sa-appts-topbar">
        <div>
            <div class="sa-appts-badge">
                <svg style="width: 14px; height: 14px; color: #D4AF37;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <span>Appointments management</span>
            </div>
            <h1 class="sa-appts-title">Appointments</h1>
            <div class="sa-appts-subtitle">View consultations and AI-booked appointments across all firms and solo lawyers.</div>
        </div>

    </div>

    <!-- 4 Metric KPI Cards -->
    <div class="sa-appts-metrics">
        <div class="sa-appt-metric-card">
            <div class="sa-appt-metric-header">
                <div class="sa-appt-icon-wrap" style="background: #ECE5F6; color: #5B3D8C;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <div>
                    <div class="sa-appt-metric-label">Total appointments</div>
                    <div class="sa-appt-metric-val">{{ number_format($stats['total']) }}</div>
                </div>
            </div>
            <div class="sa-appt-metric-note">All workspaces</div>
            <svg class="sa-card-spline" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="0,22 20,16 40,12 60,17 80,9 100,4" fill="none" stroke="#8A5CF0" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </div>

        <div class="sa-appt-metric-card">
            <div class="sa-appt-metric-header">
                <div class="sa-appt-icon-wrap" style="background: #E3ECFB; color: #2A5BB5;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                </div>
                <div>
                    <div class="sa-appt-metric-label">AI booked calls</div>
                    <div class="sa-appt-metric-val">{{ number_format($stats['ai']) }}</div>
                </div>
            </div>
            <div class="sa-appt-metric-note is-gold">{{ $stats['ai_pct'] }}% of bookings</div>
            <svg class="sa-card-spline" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="0,22 20,16 40,12 60,17 80,9 100,4" fill="none" stroke="#2F6FE0" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </div>

        <div class="sa-appt-metric-card">
            <div class="sa-appt-metric-header">
                <div class="sa-appt-icon-wrap" style="background: #DCF3EC; color: #0A5A4D;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
                <div>
                    <div class="sa-appt-metric-label">Confirmed &amp; pending</div>
                    <div class="sa-appt-metric-val">{{ number_format($stats['upcoming']) }}</div>
                </div>
            </div>
            <div class="sa-appt-metric-note is-good">Active schedule</div>
            <svg class="sa-card-spline" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="0,22 20,16 40,12 60,17 80,9 100,4" fill="none" stroke="#14A06A" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </div>

        <div class="sa-appt-metric-card">
            <div class="sa-appt-metric-header">
                <div class="sa-appt-icon-wrap" style="background: #F8ECD0; color: #7A5513;">
                    <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </div>
                <div>
                    <div class="sa-appt-metric-label">Completed</div>
                    <div class="sa-appt-metric-val">{{ number_format($stats['completed']) }}</div>
                </div>
            </div>
            <div class="sa-appt-metric-note">${{ number_format($stats['fees'], 2) }} fees</div>
            <svg class="sa-card-spline" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="0,22 20,16 40,12 60,17 80,9 100,4" fill="none" stroke="#D4A017" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>

    <!-- Appointments Table Panel -->
    <div class="sa-appts-panel">
        @php
            $filterKeys = ['search', 'account_type', 'firm_id', 'lawyer_id', 'service_id', 'source', 'status', 'date_preset', 'date_from', 'date_to', 'sort'];
            $hasActiveFilters = collect($filterKeys)->contains(fn ($k) => filled(request($k)) && ! ($k === 'sort' && request($k) === 'latest'));
        @endphp

        <div class="sa-appts-panel-header">
            <div class="sa-appts-panel-title">
                <svg style="width: 20px; height: 20px; color: #0F172A;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <span>All Appointments</span>
                <span class="sa-count-pill">{{ $appointments->total() }} {{ \Illuminate\Support\Str::plural('result', $appointments->total()) }}</span>
            </div>

            @if($hasActiveFilters)
                <a href="{{ route('superadmin.appointments.index') }}" class="sa-reset-link">Clear all filters</a>
            @endif
        </div>

        <form method="GET" action="{{ route('superadmin.appointments.index') }}" class="sa-filter-bar">
            <div class="sa-search-wrap" style="flex: 1 1 220px; max-width: 280px;">
                <svg class="sa-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search appointment"
                    class="sa-search-input"
                    aria-label="Search appointment"
                >
            </div>

            <div class="sa-filter-grid">
                <select name="account_type" class="sa-select-pill" onchange="this.form.submit()" aria-label="Account type">
                    <option value="">All account types</option>
                    <option value="individual" {{ request('account_type') === 'individual' ? 'selected' : '' }}>Individual Lawyer</option>
                    <option value="firm" {{ request('account_type') === 'firm' ? 'selected' : '' }}>Law Firm</option>
                </select>

                <select name="status" class="sa-select-pill" onchange="this.form.submit()" aria-label="Status">
                    <option value="">All status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active (Pending &amp; Confirmed)</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="no_show" {{ request('status') === 'no_show' ? 'selected' : '' }}>No Show</option>
                    <option value="rescheduled" {{ request('status') === 'rescheduled' ? 'selected' : '' }}>Rescheduled</option>
                </select>

                <select name="source" class="sa-select-pill" onchange="this.form.submit()" aria-label="Source">
                    <option value="">All sources</option>
                    <option value="phone_ai" {{ request('source') === 'phone_ai' ? 'selected' : '' }}>AI Receptionist</option>
                    <option value="manual" {{ request('source') === 'manual' ? 'selected' : '' }}>Manual / Staff</option>
                </select>

                <select name="date_preset" class="sa-select-pill" onchange="this.form.submit()" aria-label="Date range">
                    <option value="">All dates</option>
                    <option value="today" {{ request('date_preset') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="tomorrow" {{ request('date_preset') === 'tomorrow' ? 'selected' : '' }}>Tomorrow</option>
                    <option value="upcoming" {{ request('date_preset') === 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                    <option value="this_week" {{ request('date_preset') === 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="this_month" {{ request('date_preset') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="past" {{ request('date_preset') === 'past' ? 'selected' : '' }}>Past</option>
                </select>
            </div>

            <select name="firm_id" class="sa-select-pill" onchange="this.form.submit()" aria-label="Workspace">
                <option value="">All workspaces</option>
                <option value="individual" {{ request('firm_id') === 'individual' ? 'selected' : '' }}>Individual Lawyers</option>
                @foreach($firms as $firmOption)
                    <option value="{{ $firmOption->id }}" {{ request('firm_id') == (string) $firmOption->id ? 'selected' : '' }}>
                        {{ $firmOption->firm_name }}
                    </option>
                @endforeach
            </select>

            <select name="lawyer_id" class="sa-select-pill" onchange="this.form.submit()" aria-label="Lawyer">
                <option value="">All lawyers</option>
                @foreach($lawyers as $lawyerOption)
                    @php
                        $isIndivL = ($lawyerOption->user?->isIndividual() ?? false) || ($lawyerOption->firm?->isIndividualAccount() ?? false);
                        $lawyerTag = $isIndivL ? 'Individual' : ($lawyerOption->firm?->firm_name ?: 'Firm');
                    @endphp
                    <option value="{{ $lawyerOption->id }}" {{ request('lawyer_id') == (string) $lawyerOption->id ? 'selected' : '' }}>
                        {{ $lawyerOption->displayName() }} ({{ $lawyerTag }})
                    </option>
                @endforeach
            </select>

            <select name="service_id" class="sa-select-pill" onchange="this.form.submit()" aria-label="Service">
                <option value="">All services</option>
                @foreach($services as $serviceOption)
                    @php
                        $svcTag = $serviceOption->firm?->isIndividualAccount() ? 'Individual' : ($serviceOption->firm?->firm_name ?: 'Workspace');
                    @endphp
                    <option value="{{ $serviceOption->id }}" {{ request('service_id') == (string) $serviceOption->id ? 'selected' : '' }}>
                        {{ $serviceOption->name }} ({{ $svcTag }})
                    </option>
                @endforeach
            </select>

            <div class="sa-filter-grid">
                <label class="sa-date-group" title="From date">
                    <span>From</span>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="sa-date-input" onchange="this.form.submit()">
                </label>

                <label class="sa-date-group" title="To date">
                    <span>To</span>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="sa-date-input" onchange="this.form.submit()">
                </label>
            </div>

            <select name="sort" class="sa-select-pill" onchange="this.form.submit()" aria-label="Sort order">
                <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Latest Scheduled</option>
                <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest Scheduled</option>
                <option value="newest_created" {{ request('sort') === 'newest_created' ? 'selected' : '' }}>Recently Booked</option>
                <option value="highest_fee" {{ request('sort') === 'highest_fee' ? 'selected' : '' }}>Highest Fee</option>
                <option value="lowest_fee" {{ request('sort') === 'lowest_fee' ? 'selected' : '' }}>Lowest Fee</option>
            </select>

            <button type="submit" class="sa-apply-btn">Filter</button>
        </form>

        {{-- Mobile appointment cards --}}
        <div class="sa-appts-mobile-list">
            @forelse($appointments as $appt)
                @php
                    $clientName = $appt->client?->name ?: ($appt->lead?->name ?: 'Unknown Caller');
                    $contactInfo = $appt->client?->phone ?: ($appt->lead?->phone ?: ($appt->client?->email ?: 'No contact'));
                    $initials = collect(explode(' ', $clientName))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
                    $lawyerName = $appt->lawyer?->displayName() ?: ($appt->lawyer?->user?->name ?: 'Unassigned');
                    $isIndivWorkspace = ! $appt->firm_id || ($appt->firm?->isIndividualAccount() ?? false) || ($appt->lawyer?->user?->isIndividual() ?? false);
                    $workspaceName = $isIndivWorkspace ? 'Individual Lawyer' : ($appt->firm->firm_name ?? 'Workspace');
                    $serviceName = $appt->service?->name ?: 'General Consultation';
                    $statusVal = $appt->status instanceof \App\Enums\AppointmentStatus ? $appt->status->value : (string) ($appt->status ?? 'pending');
                    $isAi = $appt->source === 'phone_ai';
                    $tz = $appt->firm?->resolvedTimezone() ?? config('app.timezone', 'UTC');
                    $startLocal = $appt->start_at ? $appt->start_at->copy()->timezone($tz) : null;
                    $dateOnly = $startLocal ? $startLocal->format('M d, Y') : '—';
                    $timeOnly = $startLocal ? $startLocal->format('h:i A') : '—';
                    $dateText = $startLocal ? $startLocal->format('M d, Y • h:i A') : '—';
                    $feeText = $appt->fee_amount !== null ? '$' . number_format((float) $appt->fee_amount, 2) : '—';
                    $statusLabel = str_replace('_', ' ', $statusVal);
                    $detailPayload = [
                        'client' => $clientName,
                        'contact' => $contactInfo,
                        'lawyer' => $lawyerName,
                        'workspace' => $workspaceName,
                        'service' => $serviceName,
                        'date' => $dateText,
                        'source' => $isAi ? 'AI Receptionist' : ucfirst((string) ($appt->source ?: 'Manual')),
                        'fee' => $feeText,
                        'status' => ucfirst($statusLabel),
                        'notes' => $appt->notes ?: 'No notes recorded.',
                        'summary' => $appt->case_summary ?: 'No case summary recorded.',
                    ];
                @endphp
                <article class="sa-ax">
                    <div class="sa-ax-h">
                        <div class="sa-ax-av">{{ strtoupper($initials ?: 'C') }}</div>
                        <div class="sa-ax-m">
                            <b>{{ $clientName }}</b>
                            <span>{{ $contactInfo }}</span>
                        </div>
                        <span class="sa-ax-status is-{{ $statusVal }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="sa-ax-tags">
                        <span class="sa-ax-tag {{ $isAi ? 'is-ai' : 'is-manual' }}">
                            @if($isAi)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.81.36 1.6.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c1.2.34 2 .57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            @endif
                            <span>{{ $isAi ? 'AI Call' : ucfirst((string) ($appt->source ?: 'Manual')) }}</span>
                        </span>
                        <span class="sa-ax-tag is-service">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3v18M5 8h14M7 8l-3 7h6zM17 8l-3 7h6z"/></svg>
                            <span>{{ $serviceName }}</span>
                        </span>
                    </div>

                    <div class="sa-ax-meta">
                        <div>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21c0-4 3-6 7-6s7 2 7 6"/></svg>
                            <span>{{ $lawyerName }}</span>
                        </div>
                        <div>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            <span>{{ $workspaceName }}</span>
                        </div>
                    </div>

                    <div class="sa-ax-k">
                        <div>
                            <div class="sa-ax-k-ic" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                            </div>
                            <div>
                                <small>DATE &amp; TIME</small>
                                <span class="date">{{ $dateOnly }}</span>
                                <span class="time">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    {{ $timeOnly }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <div class="sa-ax-k-ic" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                            </div>
                            <div>
                                <small>FEE</small>
                                <span class="fee">{{ $feeText }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="sa-ax-acts">
                        <button
                            type="button"
                            @click="activeAppt = {{ \Illuminate\Support\Js::from($detailPayload) }}"
                        >
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            View details
                            <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </article>
            @empty
                <div style="text-align:center;padding:24px;color:#94A3B8;">No appointments found matching your filters.</div>
            @endforelse
        </div>

        <div class="ui-table-wrap table-responsive">
            <table class="sa-appts-table table-as-cards">
                <thead>
                    <tr>
                        <th style="width: 44px;">#</th>
                        <th>Client / Caller</th>
                        <th>Lawyer</th>
                        <th>Workspace</th>
                        <th>Service</th>
                        <th>Date &amp; Time</th>
                        <th>Source</th>
                        <th>Fee</th>
                        <th>Status</th>
                        <th style="text-align: right; padding-right: 12px;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($appointments as $index => $appt)
                        @php
                            $clientName = $appt->client?->name ?: ($appt->lead?->name ?: 'Unknown Caller');
                            $contactInfo = $appt->client?->phone ?: ($appt->lead?->phone ?: ($appt->client?->email ?: '—'));
                            $initials = collect(explode(' ', $clientName))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
                            $lawyerName = $appt->lawyer?->displayName() ?: ($appt->lawyer?->user?->name ?: 'Unassigned');
                            $isIndivWorkspace = ! $appt->firm_id || ($appt->firm?->isIndividualAccount() ?? false) || ($appt->lawyer?->user?->isIndividual() ?? false);
                            $workspaceName = $isIndivWorkspace ? 'Individual Lawyer' : $appt->firm->firm_name;
                            $serviceName = $appt->service?->name ?: 'General Consultation';
                            $statusVal = $appt->status instanceof \App\Enums\AppointmentStatus ? $appt->status->value : (string) ($appt->status ?? 'pending');
                            $isAi = $appt->source === 'phone_ai';
                            $rowNum = ($appointments->currentPage() - 1) * $appointments->perPage() + $index + 1;
                            $tz = $appt->firm?->resolvedTimezone() ?? config('app.timezone', 'UTC');
                            $dateText = $appt->start_at ? $appt->start_at->copy()->timezone($tz)->format('M d, Y • h:i A') : '—';
                            $detailPayload = [
                                'client' => $clientName,
                                'contact' => $contactInfo,
                                'lawyer' => $lawyerName,
                                'workspace' => $workspaceName,
                                'service' => $serviceName,
                                'date' => $dateText,
                                'source' => $isAi ? 'AI Receptionist' : ucfirst((string) ($appt->source ?: 'Manual')),
                                'fee' => $appt->fee_amount !== null ? '$' . number_format((float) $appt->fee_amount, 2) : '—',
                                'status' => ucfirst(str_replace('_', ' ', $statusVal)),
                                'notes' => $appt->notes ?: 'No notes recorded.',
                                'summary' => $appt->case_summary ?: 'No case summary recorded.',
                            ];
                        @endphp
                        <tr>
                            <td data-label="#" style="color: #64748B; font-weight: 600;">{{ $rowNum }}</td>
                            <td data-label="Client">
                                <div class="sa-client-cell">
                                    <div class="sa-client-avatar">{{ strtoupper($initials ?: 'C') }}</div>
                                    <div>
                                        <div style="font-weight: 600; color: #0F172A;">{{ $clientName }}</div>
                                        <div style="font-size: 11.5px; color: #64748B;">{{ $contactInfo }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Lawyer" style="font-weight: 500; color: #0F172A;">{{ $lawyerName }}</td>
                            <td data-label="Workspace" style="color: #475569;">{{ $workspaceName }}</td>
                            <td data-label="Service" style="color: #475569;">{{ $serviceName }}</td>
                            <td data-label="Date &amp; Time" style="color: #64748B; white-space: nowrap;">{{ $dateText }}</td>
                            <td data-label="Source">
                                <span class="sa-source-badge {{ $isAi ? 'sa-source-ai' : 'sa-source-manual' }}">
                                    {{ $isAi ? 'AI Call' : ucfirst((string) ($appt->source ?: 'Manual')) }}
                                </span>
                            </td>
                            <td data-label="Fee" style="font-weight: 600; color: #0F172A;">
                                {{ $appt->fee_amount !== null ? '$' . number_format((float) $appt->fee_amount, 2) : '—' }}
                            </td>
                            <td data-label="Status">
                                <span class="sa-status-pill sa-status-{{ $statusVal }}">
                                    {{ str_replace('_', ' ', $statusVal) }}
                                </span>
                            </td>
                            <td data-label="Details" style="text-align: right; padding-right: 12px;">
                                <button
                                    type="button"
                                    class="sa-view-detail-btn"
                                    title="View appointment details"
                                    @click="activeAppt = {{ \Illuminate\Support\Js::from($detailPayload) }}"
                                >
                                    <svg style="width: 15px; height: 15px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 48px 16px; color: #64748B;">
                                No appointments found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($appointments->total() > 0)
            <div class="sa-pagination-bar">
                <div class="sa-pagination-info">
                    Showing {{ $appointments->firstItem() }}–{{ $appointments->lastItem() }} of {{ $appointments->total() }} appointments
                </div>

                @if($appointments->hasPages())
                    <div class="sa-pages-nav">
                        @if($appointments->onFirstPage())
                            <span class="sa-page-num" style="opacity: 0.45; cursor: default;">‹</span>
                        @else
                            <a href="{{ $appointments->previousPageUrl() }}" class="sa-page-num">‹</a>
                        @endif

                        @foreach($appointments->getUrlRange(max(1, $appointments->currentPage() - 2), min($appointments->lastPage(), $appointments->currentPage() + 2)) as $page => $url)
                            <a href="{{ $url }}" class="sa-page-num {{ $page === $appointments->currentPage() ? 'active' : '' }}">{{ $page }}</a>
                        @endforeach

                        @if($appointments->hasMorePages())
                            <a href="{{ $appointments->nextPageUrl() }}" class="sa-page-num">›</a>
                        @else
                            <span class="sa-page-num" style="opacity: 0.45; cursor: default;">›</span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Read-Only Appointment Details Modal -->
    <template x-if="activeAppt">
        <div
            style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px;"
            @click.self="activeAppt = null"
        >
            <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #EBE5DB; max-width: 540px; width: 100%; padding: 26px 28px; box-shadow: 0 24px 60px rgba(0,0,0,0.2);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <h3 style="font-family: 'Fraunces', Georgia, serif; font-size: 22px; font-weight: 700; color: #0F172A; margin: 0;">Appointment Details</h3>
                    <button type="button" @click="activeAppt = null" style="background: #F8F6F1; border: 0; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 18px; color: #475569;">&times;</button>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px; margin-bottom: 16px;">
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Client / Caller</span><strong x-text="activeAppt.client"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Contact</span><strong x-text="activeAppt.contact"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Lawyer</span><strong x-text="activeAppt.lawyer"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Workspace</span><strong x-text="activeAppt.workspace"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Service</span><strong x-text="activeAppt.service"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Date &amp; Time</span><strong x-text="activeAppt.date"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Source</span><strong x-text="activeAppt.source"></strong></div>
                    <div><span style="color: #64748B; display: block; font-size: 11px; text-transform: uppercase;">Status / Fee</span><strong><span x-text="activeAppt.status"></span> · <span x-text="activeAppt.fee"></span></strong></div>
                </div>

                <div style="background: #F8F6F1; border: 1px solid #EBE5DB; border-radius: 12px; padding: 12px 14px; font-size: 13px; margin-bottom: 10px;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748B; margin-bottom: 4px;">Case Summary</div>
                    <div style="color: #1E293B; white-space: pre-wrap;" x-text="activeAppt.summary"></div>
                </div>

                <div style="background: #F8F6F1; border: 1px solid #EBE5DB; border-radius: 12px; padding: 12px 14px; font-size: 13px;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748B; margin-bottom: 4px;">Notes</div>
                    <div style="color: #1E293B; white-space: pre-wrap;" x-text="activeAppt.notes"></div>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection
