<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183629">
    <title>@yield('page-title', 'Furniture Store') | FurnitureStore</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --fs-ink: #17221b;
            --fs-muted: #5c6860;
            --fs-forest: #1e4433;
            --fs-forest-hover: #163527;
            --fs-forest-dark: #11261c;
            --fs-cream: #e9d6ab;
            --fs-cream-tile: #f4eee3;
            --fs-canvas: #f5f1e8;
            --fs-card-bg: #fdfbf8;
            --fs-amber: #d9881e;
            --fs-amber-hover: #c37612;
            --fs-emerald: #1c9c5a;
            --fs-border: #e8e1d5;
            --fs-card-radius: 16px;
            --fs-shadow: 0 3px 14px rgb(24 36 28 / 5%);
        }

        body {
            background: var(--fs-canvas);
            color: var(--fs-ink);
            font-family: "Plus Jakarta Sans", "Noto Sans Khmer", ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .app-shell {
            min-height: 100vh;
            display: flex;
        }

        /* Mockup Dark Forest-Green Sidebar */
        .sidebar {
            width: 270px;
            flex: 0 0 270px;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            background: linear-gradient(180deg, #1f4534 0%, #163326 55%, #11271d 100%);
            padding: 22px 14px;
            z-index: 1030;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            flex: 1;
            min-width: 0;
            gap: 10px;
            padding: 2px 4px 18px;
            text-decoration: none;
            color: #fff;
        }

        .sidebar-brand-logo {
            display: block;
            width: 186px;
            max-width: 100%;
            height: auto;
            object-fit: contain;
            transition: opacity .18s ease, transform .18s ease;
        }

        .sidebar-brand:hover .sidebar-brand-logo {
            opacity: .94;
            transform: translateY(-1px);
        }

        .sidebar-brand-icon {
            display: none;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 11px;
            object-fit: contain;
            box-shadow: 0 4px 12px rgb(0 0 0 / 18%);
        }

        .sidebar-header {
            display: flex;
            align-items: flex-start;
            gap: 4px;
        }

        .sidebar-collapse-btn {
            display: grid;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            place-items: center;
            color: rgb(255 255 255 / 78%);
            background: rgb(255 255 255 / 8%);
            border: 1px solid rgb(255 255 255 / 12%);
            border-radius: 9px;
        }

        .sidebar-collapse-btn:hover,
        .sidebar-collapse-btn:focus-visible {
            color: #fff;
            background: rgb(255 255 255 / 16%);
        }

        .sidebar-nav {
            flex: 1 1 auto;
            padding-bottom: 14px;
        }

        .sidebar-section-label {
            display: block;
            margin: 16px 14px 6px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: rgb(233 214 171 / 55%);
        }

        .sidebar-section-label:first-child {
            margin-top: 4px;
        }

        .sidebar .nav-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgb(255 255 255 / 78%);
            padding: 10px 14px;
            border-radius: 11px;
            font-size: 14.5px;
            font-weight: 500;
            transition: background-color .18s ease, color .18s ease;
        }

        .sidebar .nav-link i {
            width: 18px;
            text-align: center;
            font-size: 16px;
            opacity: .85;
            transition: transform .18s ease, color .18s ease, opacity .18s ease;
        }

        .sidebar .nav-link:hover {
            background: rgb(255 255 255 / 8%);
            color: #fff;
        }

        .sidebar .nav-link:hover i {
            transform: translateX(2px);
            opacity: 1;
        }

        .sidebar .nav-link.active {
            background: linear-gradient(90deg, rgb(217 160 91 / 22%) 0%, rgb(217 160 91 / 6%) 100%);
            color: #fff;
            font-weight: 600;
        }

        .sidebar .nav-link.active::before {
            content: "";
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: #d9a05b;
            box-shadow: 0 0 10px rgb(217 160 91 / 55%);
        }

        .sidebar .nav-link.active i {
            color: #e9c27f;
            opacity: 1;
        }

        .sidebar-badge {
            margin-left: auto;
            min-width: 22px;
            height: 20px;
            padding: 0 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 20px;
            text-align: center;
        }

        .sidebar-badge-danger {
            background: #e5484d;
            color: #fff;
        }

        .sidebar-badge-warning {
            background: #e9b04f;
            color: #2b1d05;
        }

        .sidebar-sub-group {
            position: relative;
            margin-left: 23px;
            padding-left: 12px;
            border-left: 1px solid rgb(233 214 171 / 20%);
        }

        .sidebar .nav-sublink {
            font-size: 13.5px;
            padding: 8px 12px;
        }

        .sidebar .nav-sublink i {
            font-size: 13px;
        }

        .sidebar-user-card {
            margin-top: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 14px;
            background: rgb(255 255 255 / 6%);
            border: 1px solid rgb(233 214 171 / 18%);
        }

        .sidebar-user-link {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
        }

        .sidebar-user-link:hover .sidebar-user-name {
            color: #e9c27f;
        }

        .sidebar-user-avatar {
            position: relative;
            display: inline-flex;
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
        }

        .sidebar-user-avatar .profile-online-dot {
            border-color: #163326;
        }

        .sidebar-user-name {
            font-size: 13.5px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: color .15s ease;
        }

        .sidebar-user-role {
            font-size: 11.5px;
            color: rgb(233 214 171 / 75%);
        }

        .sidebar-logout-btn {
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            border: 1px solid rgb(255 255 255 / 12%);
            background: rgb(255 255 255 / 6%);
            color: rgb(255 255 255 / 80%);
            transition: background-color .15s ease, color .15s ease, border-color .15s ease;
        }

        .sidebar-logout-btn:hover,
        .sidebar-logout-btn:focus-visible {
            background: #e5484d;
            border-color: #e5484d;
            color: #fff;
        }

        .sidebar-tooltip {
            position: fixed;
            z-index: 1090;
            padding: 6px 10px;
            border-radius: 8px;
            background: #11261c;
            color: #fff;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            pointer-events: none;
            box-shadow: 0 8px 20px rgb(0 0 0 / 25%);
            border: 1px solid rgb(233 214 171 / 25%);
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity .12s ease, transform .12s ease;
        }

        .sidebar-tooltip.show {
            opacity: 1;
            transform: translateX(0);
        }

        @media (min-width: 992px) {
        .app-shell.sidebar-collapsed .sidebar {
            width: 82px;
            flex-basis: 82px;
            padding-right: 10px;
            padding-left: 10px;
        }

        .app-shell.sidebar-collapsed .sidebar-header {
            align-items: center;
            flex-direction: column;
            gap: 8px;
        }

        .app-shell.sidebar-collapsed .sidebar-brand {
            flex: 0 0 auto;
            justify-content: center;
            padding: 4px 0 6px;
        }

        .app-shell.sidebar-collapsed .sidebar-brand-logo,
        .app-shell.sidebar-collapsed .sidebar-brand-title,
        .app-shell.sidebar-collapsed .sidebar .nav-link span,
        .app-shell.sidebar-collapsed .sidebar-user-meta {
            display: none;
        }

        .app-shell.sidebar-collapsed .sidebar-brand-icon {
            display: block;
        }

        .app-shell.sidebar-collapsed .sidebar-section-label {
            margin: 12px auto 6px;
            width: 22px;
            height: 1px;
            overflow: hidden;
            text-indent: -999px;
            background: rgb(233 214 171 / 25%);
        }

        .app-shell.sidebar-collapsed .sidebar .nav-link {
            justify-content: center;
            gap: 0;
            padding: 11px 0;
        }

        .app-shell.sidebar-collapsed .sidebar .nav-link i {
            width: auto;
            font-size: 18px;
        }

        .app-shell.sidebar-collapsed .sidebar .nav-link .sidebar-badge {
            display: block;
            position: absolute;
            top: 3px;
            right: 8px;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            font-size: 9.5px;
            line-height: 17px;
        }

        .app-shell.sidebar-collapsed .sidebar-sub-group {
            margin-left: 0;
            padding-left: 0;
            border-left: 0;
        }

        .app-shell.sidebar-collapsed .sidebar-user-card {
            flex-direction: column;
            padding: 8px 4px;
        }

        .app-shell.sidebar-collapsed .sidebar-user-link {
            justify-content: center;
            flex: 0 0 auto;
        }
        }

        /* Main Workspace & Warm Header */
        .main-content {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: rgb(242 237 227 / 96%);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-bottom: 1px solid #e6dfd2;
            padding: 14px 28px;
            box-shadow: 0 2px 10px rgb(24 36 28 / 4%);
        }

        .workspace-body {
            padding: 22px 28px 36px;
            flex: 1;
        }

        .lang-box {
            display: inline-flex;
            align-items: center;
            background: #fdfbf8;
            border: 1px solid #dfd7c8;
            border-radius: 8px;
            padding: 3px 6px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .lang-box a {
            color: #6b746d;
            text-decoration: none;
            padding: 2px 7px;
            border-radius: 5px;
        }

        .lang-box a.active {
            color: var(--fs-ink);
            font-weight: 700;
            background: #ede6d8;
        }

        .lang-divider {
            color: #c8bfb0;
            font-weight: 400;
            user-select: none;
        }

        .topbar-profile {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: inherit;
            padding: 4px 8px 4px 4px;
            border-radius: 999px;
            transition: background-color 0.15s ease;
        }

        .topbar-profile:hover {
            background: rgb(30 68 51 / 7%);
            color: inherit;
        }

        .profile-avatar-wrap {
            position: relative;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
        }

        .profile-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2d5c46, #183528);
            color: var(--fs-cream);
            font-size: 13px;
            font-weight: 700;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgb(0 0 0 / 12%);
        }

        .profile-online-dot {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #22c55e;
            border: 2px solid #f2ede3;
        }

        .role-pill-badge {
            background: #8a8377;
            color: #fff;
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
        }

        /* Shared Mockup Card & Button System */
        .card {
            background: var(--fs-card-bg);
            border: 1px solid var(--fs-border) !important;
            border-radius: var(--fs-card-radius);
            box-shadow: var(--fs-shadow) !important;
        }

        .card-header {
            background: transparent !important;
            border-bottom: 0;
        }

        .btn-shift-dark {
            background: var(--fs-forest);
            color: #fff;
            border: 1.5px solid var(--fs-forest);
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 600;
        }

        .btn-shift-dark:hover {
            background: var(--fs-forest-hover);
            border-color: var(--fs-forest-hover);
            color: #fff;
        }

        .btn-history-outline {
            background: #fbf8f2;
            color: var(--fs-ink);
            border: 1.5px solid #35473d;
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 600;
        }

        .btn-history-outline:hover {
            background: #efe9dd;
            color: var(--fs-ink);
        }

        .btn-new-sale-amber {
            background: linear-gradient(180deg, #e5992b 0%, #cf7d15 100%);
            color: #fff;
            border: 1px solid #c57612;
            border-radius: 10px;
            padding: 9px 18px;
            font-size: 13.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .02em;
            box-shadow: 0 4px 12px rgb(212 128 22 / 28%);
        }

        .btn-new-sale-amber:hover {
            background: linear-gradient(180deg, #d88c1f 0%, #be700e 100%);
            color: #fff;
        }

        .scanner-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #2f5c44;
        }

        .scanner-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 3px rgb(34 197 94 / 20%);
        }

        /* Circular KPI Cards */
        .stat-card {
            background: var(--fs-cream-tile);
            border: 1px solid #e6dfd2;
            border-radius: 16px;
            padding: 18px 20px;
            height: 100%;
            box-shadow: var(--fs-shadow);
        }

        .stat-card-white {
            background: var(--fs-card-bg);
            border: 1px solid var(--fs-border);
            border-radius: 16px;
            padding: 18px 20px;
            height: 100%;
            box-shadow: var(--fs-shadow);
        }

        .stat-circle {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 20px;
        }

        .stat-circle-purple {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 55%, #ec9f3c 100%);
        }

        .stat-circle-green {
            background: linear-gradient(135deg, #22b567 0%, #158046 100%);
        }

        .stat-circle-amber {
            background: linear-gradient(135deg, #e59426 0%, #c97310 100%);
        }

        .stat-circle-forest {
            background: linear-gradient(135deg, #2b5e47 0%, #183829 100%);
        }

        .stat-label {
            font-size: 13px;
            font-weight: 600;
            color: #2e3831;
            margin-bottom: 2px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -.025em;
            line-height: 1.15;
            color: #111914;
            font-variant-numeric: tabular-nums;
        }

        .trend-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            background: #dcf5e6;
            color: #157f46;
            font-size: 12px;
            font-weight: 700;
        }

        .summary-strip {
            background: #f3ede2;
            border-radius: 12px;
            padding: 16px 20px;
        }

        .low-stock-banner {
            background: #f6ead8;
            border: 1px solid #ebd7b8;
            border-radius: 15px;
            padding: 14px 18px;
            box-shadow: var(--fs-shadow);
        }

        .table > thead > tr > th {
            background: #f3eee4;
            color: #2b362f;
            font-size: 12px;
            font-weight: 700;
            padding: 10px 12px;
            border-bottom: 1px solid #e6dfd2;
            white-space: nowrap;
        }

        .table > tbody > tr > td {
            padding: 11px 12px;
            border-bottom-color: #efeae0;
            font-size: 13px;
            background: transparent;
        }

        .pill-completed {
            background: #1d8356;
            color: #fff;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
        }

        .pill-pending {
            background: #d89022;
            color: #fff;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
        }

        .pill-unpaid {
            background: #c53939;
            color: #fff;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
        }

        .customer-mini-avatar {
            display: inline-flex;
            width: 24px;
            height: 24px;
            flex: 0 0 24px;
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            background: #e5dccb;
            color: #263d30;
            font-size: 10.5px;
            font-weight: 700;
        }

        .btn-sell-outline {
            background: #faf7f1;
            color: #1f4433;
            border: 1px solid #c5cbbd;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 600;
            padding: 5px 11px;
        }

        .btn-sell-outline:hover {
            background: #1f4433;
            border-color: #1f4433;
            color: #fff;
        }

        .empty-state {
            padding: 24px 14px;
            text-align: center;
        }

        .empty-state-icon {
            display: inline-flex;
            width: 42px;
            height: 42px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #f2ece0;
            color: #7b7467;
            font-size: 16px;
            margin-bottom: 8px;
        }

        @media (max-width: 991.98px) {
            .sidebar-collapse-btn {
                display: none;
            }

            .sidebar {
                position: fixed;
                left: -288px;
                transition: left .24s ease;
            }
            .sidebar.show-mobile {
                left: 0;
                box-shadow: 0 20px 60px rgb(0 0 0 / 35%);
            }
            .sidebar-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                background: rgb(15 25 20 / 45%);
                z-index: 1025;
            }
            .sidebar-backdrop.show {
                display: block;
            }
            .topbar { padding: 12px 16px; }
            .workspace-body { padding: 18px 16px 32px; }
        }

        .toast-stack {
            position: fixed;
            top: 78px;
            right: 20px;
            z-index: 1080;
            display: flex;
            flex-direction: column;
            gap: 10px;
            width: min(360px, calc(100vw - 32px));
            pointer-events: none;
        }

        .flash-toast {
            pointer-events: auto;
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 12px 14px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid #e6dfd2;
            border-left: 4px solid var(--fs-emerald);
            box-shadow: 0 12px 30px rgb(20 34 26 / 14%);
            color: var(--fs-ink);
            font-size: 13.5px;
            line-height: 1.45;
            animation: toastSlideIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            transition: opacity 0.25s ease, transform 0.25s ease;
        }

        .flash-toast.flash-toast-error {
            border-left-color: #dc3545;
        }

        .flash-toast.is-hiding {
            opacity: 0;
            transform: translateX(20px);
        }

        .flash-toast-icon {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            flex: 0 0 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            background: #e7f6ee;
            color: #166534;
            margin-top: 1px;
        }

        .flash-toast.flash-toast-error .flash-toast-icon {
            background: #fdecec;
            color: #b91c1c;
        }

        .flash-toast-close {
            margin-left: auto;
            padding: 4px;
            font-size: 11px;
            opacity: 0.55;
            flex-shrink: 0;
        }

        .flash-toast-close:hover {
            opacity: 1;
        }

        .notif-bell-btn {
            position: relative;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid #dfd7c8;
            background: #fdfbf8;
            color: var(--fs-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .notif-bell-btn:hover {
            background: #ede6d8;
            border-color: #cfc5b3;
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc3545;
            color: #fff;
            font-size: 10.5px;
            font-weight: 700;
            line-height: 19px;
            text-align: center;
            border: 2px solid #f2ede3;
        }

        .notif-dropdown-menu {
            width: min(360px, calc(100vw - 24px));
            border-radius: 14px;
            border: 1px solid #e6dfd2;
            box-shadow: 0 16px 36px rgb(20 34 26 / 14%);
            overflow: hidden;
            margin-top: 8px !important;
        }

        .notif-list-scroll {
            max-height: 360px;
            overflow-y: auto;
        }

        .notif-item {
            width: 100%;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 14px;
            border: 0;
            border-bottom: 1px solid #f1ece3;
            background: #ffffff;
            color: var(--fs-ink);
            transition: background-color 0.14s ease;
        }

        .notif-item:hover {
            background: #f8f5ee;
        }

        .notif-item.is-unread {
            background: #f4f8f5;
        }

        .notif-item.is-unread:hover {
            background: #eaf3ed;
        }

        .notif-item-icon {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            flex: 0 0 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e6f4ec;
            color: var(--fs-forest);
            font-size: 13px;
            margin-top: 1px;
        }

        .notif-item-title {
            font-size: 13px;
            font-weight: 600;
            line-height: 1.35;
            color: var(--fs-ink);
        }

        .notif-item-meta {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            color: var(--fs-muted);
            margin-top: 2px;
        }

        .notif-unread-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--fs-emerald);
            flex: 0 0 8px;
            margin-top: 6px;
        }

        @keyframes toastSlideIn {
            from {
                opacity: 0;
                transform: translateX(24px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $currentUser = auth()->user();
        $sidebarRoleLabel = $currentUser->isAdmin() ? __('dashboard.role_admin') : __('dashboard.role_cashier');

        $sidebarLowStockCount = 0;
        $sidebarSalesDueCount = 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                $sidebarLowStockCount = \App\Models\Product::query()->lowStock()->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) {
                $sidebarSalesDueQuery = \App\Models\Order::query()->whereIn('status', ['partial', 'unpaid']);
                if ($currentUser->hasRole('cashier')) {
                    $sidebarSalesDueQuery->where('user_id', $currentUser->id);
                }
                $sidebarSalesDueCount = $sidebarSalesDueQuery->count();
            }
        } catch (\Throwable $sidebarCountError) {
            report($sidebarCountError);
        }
        $formatSidebarBadge = static fn (int $count): string => $count > 99 ? '99+' : (string) $count;
    @endphp
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <div class="app-shell">
        <aside id="appSidebar" class="sidebar text-white">
            <div class="sidebar-header">
                <a href="{{ route('showroom.index') }}" class="sidebar-brand" title="FurnitureStore">
                    <img src="{{ asset('images/brand-logo-light.png') }}?v=2" alt="FurnitureStore" class="sidebar-brand-logo">
                    <img src="{{ asset('images/brand-mark.png') }}?v=2" alt="FurnitureStore" class="sidebar-brand-icon">
                    <span class="visually-hidden sidebar-brand-title">FurnitureStore</span>
                </a>
                <button id="sidebarCollapseBtn" type="button" class="sidebar-collapse-btn" aria-label="Collapse navigation" aria-expanded="true" title="Collapse navigation">
                    <i class="fa-solid fa-angles-left" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="nav nav-pills flex-column gap-1 sidebar-nav">
                <span class="sidebar-section-label">{{ __('dashboard.nav_group_main') }}</span>
                <a href="{{ route('showroom.index') }}" class="nav-link {{ request()->routeIs('showroom.index') || request()->routeIs('showroom.show') ? 'active' : '' }}">
                    <i class="fa-solid fa-compass" aria-hidden="true"></i>
                    <span>{{ __('dashboard.nav_dashboard') }}</span>
                </a>
                <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                    <span>{{ __('dashboard.nav_sales') }}</span>
                    @if ($sidebarSalesDueCount > 0)
                        <b class="sidebar-badge sidebar-badge-warning" title="{{ __('dashboard.nav_badge_sales_due', ['count' => $sidebarSalesDueCount]) }}">{{ $formatSidebarBadge($sidebarSalesDueCount) }}</b>
                    @endif
                </a>
                <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                    <span>{{ __('dashboard.nav_customers') }}</span>
                </a>
                @if ($currentUser->hasRole('cashier'))
                    <a href="{{ route('cashier.shifts.index') }}" class="nav-link {{ request()->routeIs('cashier.shifts.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-cash-register" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_cashier_shift') }}</span>
                    </a>
                @endif

                <span class="sidebar-section-label">{{ __('dashboard.nav_group_inventory') }}</span>
                <a href="{{ route('showroom.inventory') }}" class="nav-link {{ request()->routeIs('showroom.inventory') ? 'active' : '' }}">
                    <i class="fa-solid fa-warehouse" aria-hidden="true"></i>
                    <span>{{ __('dashboard.nav_inventory') }}</span>
                    @if ($sidebarLowStockCount > 0)
                        <b class="sidebar-badge sidebar-badge-danger" title="{{ __('dashboard.nav_badge_low_stock', ['count' => $sidebarLowStockCount]) }}">{{ $formatSidebarBadge($sidebarLowStockCount) }}</b>
                    @endif
                </a>
                @if ($currentUser->hasRole('admin', 'cashier'))
                    <a href="{{ route('stock-movements.index') }}" class="nav-link {{ request()->routeIs('stock-movements.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-arrows-left-right" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_stock_movements') }}</span>
                    </a>
                @endif
                @if ($currentUser->hasRole('admin'))
                    <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-tags" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_categories') }}</span>
                    </a>

                    <span class="sidebar-section-label">{{ __('dashboard.nav_group_purchasing') }}</span>
                    <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-truck-field" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_suppliers') }}</span>
                    </a>
                    <a href="{{ route('purchases.index') }}" class="nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-dolly" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_purchases') }}</span>
                    </a>
                @endif

                @if ($currentUser->hasRole('admin', 'cashier'))
                    <span class="sidebar-section-label">{{ __('dashboard.nav_group_insights') }}</span>
                    <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_reports') }}</span>
                    </a>
                    <div class="sidebar-sub-group">
                        <a href="{{ route('reports.sales') }}" class="nav-link nav-sublink {{ request()->routeIs('reports.sales') ? 'active' : '' }}">
                            <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                            <span>{{ __('dashboard.nav_sales_report') }}</span>
                        </a>
                    </div>
                @endif

                @if ($currentUser->hasRole('admin'))
                    <span class="sidebar-section-label">{{ __('dashboard.nav_group_settings') }}</span>
                    <a href="{{ route('staff.index') }}" class="nav-link {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                        <span>{{ __('dashboard.nav_staff_2fa') }}</span>
                    </a>
                @endif
            </nav>

            <div class="sidebar-user-card">
                <a href="{{ route('account.edit') }}" class="sidebar-user-link" title="{{ __('dashboard.nav_account') }}" aria-label="{{ __('dashboard.nav_account') }}">
                    <span class="sidebar-user-avatar">
                        @include('partials.user-avatar', ['user' => $currentUser, 'size' => 36])
                        <span class="profile-online-dot" aria-hidden="true"></span>
                    </span>
                    <span class="sidebar-user-meta min-w-0 lh-sm">
                        <span class="sidebar-user-name d-block">{{ $currentUser->name }}</span>
                        <span class="sidebar-user-role d-block">{{ $sidebarRoleLabel }} · {{ __('dashboard.nav_account') }}</span>
                    </span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="sidebar-logout-btn" title="{{ __('dashboard.nav_logout') }}" aria-label="{{ __('dashboard.nav_logout') }}">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-2">
                    <button id="mobileMenuBtn"
                            type="button"
                            class="btn btn-sm btn-outline-secondary d-lg-none"
                            aria-label="Toggle navigation">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <h1 class="h5 mb-0 fw-bold" style="font-size: 19px;">@yield('page-title', __('dashboard.nav_dashboard'))</h1>
                </div>

                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="small text-secondary fw-medium">{{ __('dashboard.language') }}</span>
                        <nav class="lang-box" aria-label="{{ __('auth_ui.language_switcher_label') }}">
                            <a href="{{ route('locale.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
                            <span class="lang-divider">|</span>
                            <a href="{{ route('locale.switch', 'km') }}" lang="km" class="{{ app()->getLocale() === 'km' ? 'active' : '' }}">KH</a>
                        </nav>
                    </div>

                    @if ($currentUser->isAdmin())
                        @include('partials.notification-bell')
                    @endif

                    @php
                        $localizedRole = $currentUser->isAdmin() ? __('dashboard.role_admin') : __('dashboard.role_cashier');
                    @endphp
                    <a href="{{ route('account.edit') }}" class="topbar-profile" title="{{ __('dashboard.title_account') }}">
                        <div class="profile-avatar-wrap">
                            @include('partials.user-avatar', ['user' => $currentUser, 'size' => 38])
                            <span class="profile-online-dot" aria-hidden="true"></span>
                        </div>
                        <div class="lh-sm d-none d-sm-block">
                            <div class="fw-bold" style="font-size: 13.5px;">{{ $currentUser->name }}</div>
                            <div class="text-muted" style="font-size: 11.5px;">
                                <i class="fa-solid fa-user me-1" style="font-size: 10px;" aria-hidden="true"></i>{{ $localizedRole }}
                            </div>
                        </div>
                        <span class="role-pill-badge">{{ $localizedRole }}</span>
                    </a>
                </div>
            </header>

            <div class="workspace-body">
                <div class="toast-stack no-print" id="globalToastStack" aria-live="polite" aria-atomic="true">
                    @if (session('success'))
                        <div class="flash-toast" role="alert" data-auto-dismiss="4500">
                            <span class="flash-toast-icon" aria-hidden="true">
                                <i class="fa-solid fa-check"></i>
                            </span>
                            <div class="fw-medium">{{ session('success') }}</div>
                            <button type="button" class="btn-close flash-toast-close" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="flash-toast flash-toast-error" role="alert" data-auto-dismiss="6000">
                            <span class="flash-toast-icon" aria-hidden="true">
                                <i class="fa-solid fa-exclamation"></i>
                            </span>
                            <div class="fw-medium">{{ session('error') }}</div>
                            <button type="button" class="btn-close flash-toast-close" aria-label="Close"></button>
                        </div>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const menuBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.getElementById('appSidebar');
            const appShell = document.querySelector('.app-shell');
            const collapseBtn = document.getElementById('sidebarCollapseBtn');
            const backdrop = document.getElementById('sidebarBackdrop');
            const updateCollapseButton = (collapsed) => {
                if (!collapseBtn) return;
                const label = collapsed ? 'Expand navigation' : 'Collapse navigation';
                collapseBtn.setAttribute('aria-label', label);
                collapseBtn.setAttribute('title', label);
                collapseBtn.setAttribute('aria-expanded', String(!collapsed));
                collapseBtn.innerHTML = `<i class="fa-solid ${collapsed ? 'fa-angles-right' : 'fa-angles-left'}" aria-hidden="true"></i>`;
            };
            const desktopLayout = window.matchMedia('(min-width: 992px)');
            const sidebarTooltip = document.createElement('div');
            sidebarTooltip.className = 'sidebar-tooltip';
            sidebarTooltip.setAttribute('role', 'tooltip');
            document.body.appendChild(sidebarTooltip);
            const hideSidebarTooltip = () => sidebarTooltip.classList.remove('show');

            sidebar?.querySelectorAll('.nav-link, .sidebar-user-link, .sidebar-logout-btn').forEach((link) => {
                const label = link.getAttribute('aria-label') || link.querySelector('span')?.textContent.trim() || '';
                if (!label) return;
                link.setAttribute('aria-label', label);
                link.dataset.tooltip = label;
                link.removeAttribute('title');

                link.addEventListener('mouseenter', () => {
                    if (!appShell?.classList.contains('sidebar-collapsed')) return;
                    const rect = link.getBoundingClientRect();
                    sidebarTooltip.textContent = link.dataset.tooltip;
                    sidebarTooltip.style.left = `${rect.right + 10}px`;
                    sidebarTooltip.style.top = `${rect.top + rect.height / 2 - 14}px`;
                    sidebarTooltip.classList.add('show');
                });
                link.addEventListener('mouseleave', hideSidebarTooltip);
                link.addEventListener('focus', () => link.dispatchEvent(new Event('mouseenter')));
                link.addEventListener('blur', hideSidebarTooltip);
            });
            sidebar?.addEventListener('scroll', hideSidebarTooltip, { passive: true });
            const syncCollapsedState = () => {
                const collapsed = desktopLayout.matches && localStorage.getItem('furniture-sidebar-collapsed') === 'true';
                appShell?.classList.toggle('sidebar-collapsed', collapsed);
                updateCollapseButton(collapsed);
            };
            syncCollapsedState();
            desktopLayout.addEventListener('change', syncCollapsedState);
            collapseBtn?.addEventListener('click', () => {
                if (!desktopLayout.matches) return;
                const collapsed = appShell?.classList.toggle('sidebar-collapsed') ?? false;
                localStorage.setItem('furniture-sidebar-collapsed', String(collapsed));
                updateCollapseButton(collapsed);
            });
            const closeMenu = () => {
                sidebar?.classList.remove('show-mobile');
                backdrop?.classList.remove('show');
            };
            menuBtn?.addEventListener('click', () => {
                sidebar?.classList.toggle('show-mobile');
                backdrop?.classList.toggle('show');
            });
            backdrop?.addEventListener('click', closeMenu);

            document.querySelectorAll('.flash-toast').forEach((toast) => {
                const dismiss = () => {
                    if (toast.classList.contains('is-hiding')) return;
                    toast.classList.add('is-hiding');
                    window.setTimeout(() => toast.remove(), 260);
                };

                toast.querySelector('.flash-toast-close')?.addEventListener('click', dismiss);

                const delay = Number(toast.getAttribute('data-auto-dismiss') || 4500);
                let timer = window.setTimeout(dismiss, delay);
                toast.addEventListener('mouseenter', () => window.clearTimeout(timer));
                toast.addEventListener('mouseleave', () => {
                    timer = window.setTimeout(dismiss, 2000);
                });
            });

            const notifRoot = document.getElementById('adminNotifDropdown');
            if (notifRoot) {
                const pollUrl = notifRoot.dataset.pollUrl;
                const readAllUrl = notifRoot.dataset.readAllUrl;
                const csrfToken = notifRoot.dataset.csrf || '';
                const emptyText = notifRoot.dataset.emptyText || 'No notifications yet.';
                const badgeEl = document.getElementById('notifUnreadBadge');
                const markAllBtn = document.getElementById('notifMarkAllReadBtn');
                const listEl = document.getElementById('notifListContainer');
                const toastStack = document.getElementById('globalToastStack');

                let seenIds = new Set();
                try {
                    const parsed = JSON.parse(notifRoot.dataset.initialIds || '[]');
                    if (Array.isArray(parsed)) parsed.forEach((id) => seenIds.add(String(id)));
                } catch (e) {}

                const showLiveSaleToast = (item) => {
                    if (!toastStack) return;
                    const toast = document.createElement('div');
                    toast.className = 'flash-toast';
                    toast.setAttribute('role', 'alert');

                    const iconWrap = document.createElement('span');
                    iconWrap.className = 'flash-toast-icon';
                    iconWrap.innerHTML = '<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>';

                    const bodyWrap = document.createElement('div');
                    bodyWrap.className = 'min-w-0 flex-grow-1';
                    const link = document.createElement('a');
                    link.href = item.url || '#';
                    link.className = 'fw-semibold text-decoration-none text-dark d-block';
                    link.textContent = item.message || '';
                    const sub = document.createElement('div');
                    sub.className = 'small text-muted';
                    sub.textContent = item.customer_name || '';
                    bodyWrap.appendChild(link);
                    bodyWrap.appendChild(sub);

                    const closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'btn-close flash-toast-close';
                    closeBtn.setAttribute('aria-label', 'Close');

                    toast.appendChild(iconWrap);
                    toast.appendChild(bodyWrap);
                    toast.appendChild(closeBtn);
                    toastStack.appendChild(toast);

                    const dismiss = () => {
                        if (toast.classList.contains('is-hiding')) return;
                        toast.classList.add('is-hiding');
                        window.setTimeout(() => toast.remove(), 260);
                    };
                    closeBtn.addEventListener('click', dismiss);
                    window.setTimeout(dismiss, 6000);
                };

                const renderNotifications = (payload) => {
                    const count = Number(payload.unread_count || 0);
                    if (badgeEl) {
                        badgeEl.textContent = count > 99 ? '99+' : String(count);
                        badgeEl.classList.toggle('d-none', count <= 0);
                    }
                    if (markAllBtn) {
                        markAllBtn.classList.toggle('d-none', count <= 0);
                    }
                    if (!listEl) return;

                    const items = Array.isArray(payload.notifications) ? payload.notifications : [];
                    listEl.innerHTML = '';

                    if (items.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'text-center text-muted small py-4 px-3';
                        empty.textContent = emptyText;
                        listEl.appendChild(empty);
                        return;
                    }

                    items.forEach((item) => {
                        const id = String(item.id);
                        if (!seenIds.has(id)) {
                            seenIds.add(id);
                            if (!item.read) {
                                showLiveSaleToast(item);
                            }
                        }

                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = item.read_url || '#';
                        form.className = 'm-0';

                        const csrfInput = document.createElement('input');
                        csrfInput.type = 'hidden';
                        csrfInput.name = '_token';
                        csrfInput.value = csrfToken;
                        form.appendChild(csrfInput);

                        const btn = document.createElement('button');
                        btn.type = 'submit';
                        btn.className = 'notif-item' + (item.read ? '' : ' is-unread');

                        const icon = document.createElement('span');
                        icon.className = 'notif-item-icon';
                        icon.innerHTML = '<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>';

                        const textWrap = document.createElement('div');
                        textWrap.className = 'min-w-0 flex-grow-1 text-start';
                        const title = document.createElement('div');
                        title.className = 'notif-item-title';
                        title.textContent = item.message || '';
                        const meta = document.createElement('div');
                        meta.className = 'notif-item-meta';
                        meta.textContent = `${item.customer_name || ''} · ${item.time_ago || ''}`;
                        textWrap.appendChild(title);
                        textWrap.appendChild(meta);

                        btn.appendChild(icon);
                        btn.appendChild(textWrap);

                        if (!item.read) {
                            const dot = document.createElement('span');
                            dot.className = 'notif-unread-dot';
                            btn.appendChild(dot);
                        }

                        form.appendChild(btn);
                        listEl.appendChild(form);
                    });
                };

                const pollNotifications = async () => {
                    if (!pollUrl || document.hidden) return;
                    try {
                        const res = await fetch(pollUrl, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (res.ok) {
                            renderNotifications(await res.json());
                        }
                    } catch (e) {}
                };

                markAllBtn?.addEventListener('click', async () => {
                    if (!readAllUrl) return;
                    try {
                        const res = await fetch(readAllUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (res.ok) {
                            pollNotifications();
                        }
                    } catch (e) {}
                });

                window.setInterval(pollNotifications, 15000);
            }

            const paginationScrollKey = 'furniture-pagination-scroll';
            try {
                const savedPosition = JSON.parse(sessionStorage.getItem(paginationScrollKey) || 'null');
                if (savedPosition?.url === window.location.href && Number.isFinite(savedPosition.scrollY)) {
                    sessionStorage.removeItem(paginationScrollKey);
                    window.addEventListener('load', () => {
                        requestAnimationFrame(() => window.scrollTo(0, savedPosition.scrollY));
                    }, { once: true });
                }
            } catch (error) {
                // Continue without scroll restoration when session storage is unavailable.
            }

            document.addEventListener('click', (event) => {
                const link = event.target.closest('.pagination a, .customer-pagination-links a.page-link');
                if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

                const destination = new URL(link.href, window.location.href);
                if (destination.origin !== window.location.origin) return;

                window.setTimeout(() => {
                    if (event.defaultPrevented) return;
                    try {
                        sessionStorage.setItem(paginationScrollKey, JSON.stringify({
                            url: destination.href,
                            scrollY: window.scrollY,
                        }));
                    } catch (error) {
                        // Keep pagination usable when session storage is unavailable.
                    }
                }, 0);
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
