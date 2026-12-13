<style>
    .report-num {
        font-variant-numeric: tabular-nums;
    }

    .report-tab-bar {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #ece6da;
        padding: 4px;
        border-radius: 12px;
        border: 1px solid #dfd7c8;
    }

    .report-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 9px;
        font-size: 13.5px;
        font-weight: 600;
        color: #535e56;
        text-decoration: none;
        transition: background-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
    }

    .report-tab-pill:hover {
        color: #17221b;
        background: rgb(255 255 255 / 55%);
    }

    .report-tab-pill.active {
        background: #1e4433;
        color: #ffffff;
        box-shadow: 0 2px 8px rgb(20 58 40 / 20%);
    }

    .btn-report-export {
        background: #1e4433;
        color: #fff;
        border: 1px solid #1e4433;
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 13.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .btn-report-export:hover {
        background: #153325;
        border-color: #153325;
        color: #fff;
    }

    .btn-report-print {
        background: #ffffff;
        color: #17221b;
        border: 1px solid #d9d0c0;
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 13.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .btn-report-print:hover {
        background: #f4efe4;
        border-color: #c8beac;
    }

    .report-kpi-card {
        background: #ffffff !important;
        border: 1px solid #eae4d8 !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 16px rgb(24 36 28 / 4%) !important;
        padding: 18px 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .report-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex: 0 0 40px;
    }

    .report-kpi-value {
        font-size: 26px;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .report-section-card {
        background: #ffffff !important;
        border: 1px solid #eae4d8 !important;
        border-radius: 18px !important;
        box-shadow: 0 4px 18px rgb(24 36 28 / 4%) !important;
    }

    .report-donut-wrap {
        position: relative;
        width: 210px;
        height: 210px;
        margin: 0 auto;
    }

    .report-donut-svg {
        width: 100%;
        height: 100%;
        transform: rotate(-90deg);
        overflow: visible;
    }

    .report-donut-slice {
        transition: stroke-width 0.18s ease, opacity 0.18s ease;
        cursor: pointer;
    }

    .report-donut-slice.is-active {
        stroke-width: 13.5;
    }

    .report-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        pointer-events: none;
        padding: 0 24px;
    }

    .report-cat-row {
        padding: 10px 12px;
        border-radius: 12px;
        border: 1px solid #efeae0;
        background: #fdfbf7;
        transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
    }

    .report-cat-row:hover,
    .report-cat-row.is-active {
        background: #f5f0e5;
        border-color: #dcd3c1;
    }

    .report-progress-track {
        height: 7px;
        background: #ece6da;
        border-radius: 999px;
        overflow: hidden;
    }

    .report-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.35s ease;
    }

    .report-preset-pill {
        display: inline-flex;
        align-items: center;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        color: #4f5b53;
        background: #f4efe5;
        border: 1px solid #e3dacb;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .report-preset-pill:hover {
        background: #e9e1d2;
        color: #17221b;
    }

    .report-preset-pill.active {
        background: #1e4433;
        border-color: #1e4433;
        color: #ffffff;
    }

    .report-table thead th {
        background: #f7f4ed;
        color: #556159;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-bottom: 1px solid #e6dfd2;
        padding: 11px 14px;
    }

    .report-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #f2ede3;
        font-size: 13.5px;
    }

    .status-soft-paid {
        background: #e6f5ed;
        color: #15693b;
        border: 1px solid #c3e7d3;
    }

    .status-soft-partial {
        background: #fef3df;
        color: #9a5b08;
        border: 1px solid #f7dcab;
    }

    .status-soft-unpaid {
        background: #fdeaea;
        color: #b42318;
        border: 1px solid #f8c9c9;
    }

    .status-soft-neutral {
        background: #eef0ee;
        color: #4b5563;
        border: 1px solid #d7dcd8;
    }

    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        .sidebar,
        .main-content > header,
        .report-actions,
        .no-print,
        .pagination,
        .alert {
            display: none !important;
        }

        .app-shell {
            display: block !important;
        }

        .main-content,
        .workspace-body {
            padding: 0 !important;
            margin: 0 !important;
        }

        body {
            background: #fff !important;
            font-size: 11.5px;
        }

        .report-kpi-card,
        .report-section-card,
        .card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>
