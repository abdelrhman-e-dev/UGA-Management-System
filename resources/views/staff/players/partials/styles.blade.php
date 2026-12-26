<style>
    .staff-filters-grid {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto;
        gap: 12px;
        align-items: end;
    }

    .staff-filters label,
    .staff-field label {
        margin: 0 0 6px;
        font-size: 13px;
    }

    .staff-filters input[type="search"],
    .staff-filters select,
    .staff-field input,
    .staff-field select {
        width: 100%;
        min-height: 44px;
        padding: 10px 12px;
        border: 1px solid var(--uga-border);
        border-radius: 8px;
        font: inherit;
        color: var(--uga-text);
        background: var(--uga-surface);
    }

    .staff-filters input[type="search"]:focus,
    .staff-filters select:focus,
    .staff-field input:focus,
    .staff-field select:focus {
        outline: 2px solid var(--uga-focus);
        border-color: var(--uga-primary);
    }

    .staff-field input:disabled,
    .staff-field select:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        background: var(--uga-surface-muted);
    }

    .staff-filter-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 44px;
    }

    .staff-filter-actions button {
        min-height: 44px;
        padding: 10px 18px;
        white-space: nowrap;
    }

    .button-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        padding: 10px 18px;
        border-radius: 8px;
        background: var(--uga-primary);
        color: var(--uga-on-primary);
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .button-link:hover {
        background: var(--uga-primary-hover);
    }

    .button-link.secondary {
        border: 1px solid var(--uga-border);
        background: var(--uga-surface);
        color: var(--uga-text);
    }

    .button-link.secondary:hover {
        background: var(--uga-surface-muted);
    }

    .button-link.small {
        min-height: 36px;
        padding: 6px 12px;
        font-size: 13px;
    }

    .staff-table-card {
        padding: 0;
        overflow: hidden;
    }

    .staff-table-card td:first-child {
        font-weight: 600;
        white-space: normal;
    }

    .staff-table-card td:nth-child(2) {
        white-space: normal;
    }

    .staff-actions-cell {
        white-space: nowrap;
    }

    .phone-cell {
        direction: ltr;
        text-align: right;
        font-variant-numeric: tabular-nums;
        unicode-bidi: isolate;
    }

    .empty-state {
        padding: 32px 12px !important;
        text-align: center !important;
        color: var(--uga-muted);
    }

    .staff-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 14px 18px;
        border-top: 1px solid var(--uga-border);
    }

    .staff-pagination-summary {
        color: var(--uga-muted);
        font-size: 13px;
    }

    .staff-pagination-links {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .staff-pagination-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        min-height: 36px;
        padding: 0 10px;
        border: 1px solid var(--uga-border);
        border-radius: 8px;
        background: var(--uga-surface);
        color: var(--uga-text);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    a.staff-pagination-link:hover {
        background: var(--uga-primary-soft);
        color: var(--uga-primary);
    }

    .staff-pagination-link.is-active {
        border-color: var(--uga-primary);
        background: var(--uga-primary);
        color: var(--uga-on-primary);
    }

    .staff-pagination-link.is-disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .staff-pagination-ellipsis {
        padding: 0 4px;
        color: var(--uga-muted);
    }

    .staff-flash {
        margin: 0 0 16px;
        padding: 12px 14px;
        border: 1px solid var(--uga-success);
        border-radius: 10px;
        background: var(--uga-success-soft);
        color: var(--uga-success);
        font-weight: 600;
    }

    .staff-form-card {
        max-width: 780px;
    }

    .staff-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 18px;
    }

    .staff-field {
        min-width: 0;
    }

    .staff-field.full {
        grid-column: 1 / -1;
    }

    .staff-field .helper {
        margin: 6px 0 0;
        color: var(--uga-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .staff-error {
        margin: 6px 0 0;
        color: var(--uga-danger);
        font-size: 12px;
        font-weight: 600;
    }

    .required-mark {
        color: var(--uga-danger);
    }

    .staff-form-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 22px;
    }

    .staff-form-actions button {
        min-height: 44px;
        padding: 10px 18px;
    }

    @media (max-width: 760px) {
        .staff-filters-grid {
            grid-template-columns: 1fr 1fr;
        }

        .staff-search,
        .staff-filter-actions {
            grid-column: 1 / -1;
        }

        .staff-form-grid {
            grid-template-columns: 1fr;
        }

        .staff-field.full {
            grid-column: auto;
        }
    }

    @media (max-width: 520px) {
        .staff-filters-grid {
            grid-template-columns: 1fr;
        }

        .staff-search,
        .staff-filter-actions {
            grid-column: auto;
        }

        .staff-pagination {
            justify-content: center;
        }

        .staff-pagination-summary {
            width: 100%;
            text-align: center;
        }
    }

    @media print {
        .staff-table-card {
            border: 0;
        }

        .staff-table-card .table-wrap {
            overflow: visible;
        }

        .staff-table-card table {
            width: 100%;
        }

        .staff-actions-cell {
            display: none;
        }
    }
</style>
