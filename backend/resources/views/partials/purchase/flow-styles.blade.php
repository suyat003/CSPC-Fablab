{{--
    Styles for the purchase-order delivery pieces (ICTU #6): the Receive
    Delivery and Close windows, and the Deliveries card. Included once by the
    admin and staff PO pages. The windows follow the Cancel window's look.
--}}
<style>
    .po-flow-modal .modal-content { border-radius: 18px; }

    .po-flow-modal-header {
        background: linear-gradient(135deg, #05111a 0%, #0e2e45 100%);
        padding: 24px 24px 18px;
        text-align: center;
        position: relative;
    }

    .po-flow-modal-header::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255, 197, 8, 0.4), transparent);
    }

    .po-flow-modal-icon {
        width: 52px;
        height: 52px;
        margin: 0 auto 12px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }

    .po-flow-modal-icon.is-receive {
        background: rgba(25, 135, 84, 0.18);
        border: 1px solid rgba(25, 135, 84, 0.4);
        color: #6fdca7;
    }

    .po-flow-modal-icon.is-close {
        background: rgba(253, 126, 20, 0.16);
        border: 1px solid rgba(253, 126, 20, 0.4);
        color: #f9bd86;
    }

    .po-flow-modal .modal-body { background-color: #fff; }

    .po-flow-modal-footer {
        background-color: #fff;
        padding: 14px 24px 22px;
        display: flex;
        justify-content: center;
        gap: 10px;
        border-top: 1px solid rgba(0, 0, 0, 0.05);
    }

    .po-flow-keep-btn {
        background-color: #f1f4f8;
        border: 1px solid #e9ecef;
        color: #6c757d;
    }

    .po-flow-keep-btn:hover {
        background-color: #e9ecef;
        color: #0e2e45;
    }

    .po-flow-confirm-btn.is-receive {
        background-color: #198754;
        border: 1px solid #198754;
        color: #fff;
    }

    .po-flow-confirm-btn.is-receive:hover {
        background-color: #146c43;
        border-color: #146c43;
        color: #fff;
    }

    .po-flow-confirm-btn.is-close {
        background-color: #0e2e45;
        border: 1px solid #0e2e45;
        color: #fff;
    }

    .po-flow-confirm-btn.is-close:hover {
        background-color: #05111a;
        border-color: #05111a;
        color: #fff;
    }

    /* One line of the delivery: the item, then what arrived and its price. */
    .po-receive-line {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 0.85rem;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        background-color: #f8f9fa;
    }

    .po-receive-item {
        flex: 1 1 220px;
        min-width: 0;
        align-self: center;
    }

    .po-receive-inputs {
        display: flex;
        gap: 0.6rem;
        flex: 0 1 330px;
    }

    .po-receive-inputs > div {
        flex: 1 1 0;
        min-width: 0;
    }

    .po-receive-short {
        color: #b95900;
    }

    /* The Deliveries card: one block per delivery, oldest first. */
    .po-delivery + .po-delivery {
        margin-top: 0.85rem;
        padding-top: 0.85rem;
        border-top: 1px dashed #dee2e6;
    }

    .po-delivery-note {
        margin-top: 0.4rem;
        padding: 0.4rem 0.6rem;
        border-radius: 8px;
        background-color: #f8f9fa;
        color: #495057;
        font-size: 0.78rem;
    }

    .po-delivery-closed {
        margin-top: 0.85rem;
        padding: 0.5rem 0.65rem;
        border-radius: 8px;
        background-color: #fff3cd;
        color: #664d03;
        font-size: 0.78rem;
    }

    .po-received-cell .badge {
        font-size: 0.65rem;
    }

    @media (max-width: 575.98px) {
        .po-flow-modal .modal-dialog { margin: 0.5rem; }
        .po-flow-modal-header { padding: 18px 16px 14px; }
        .po-flow-modal-footer { padding: 12px 16px 16px; }
        .po-receive-inputs { flex-basis: 100%; }
    }

    @media print {
        .po-flow-modal { display: none !important; }
    }

    /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
    [data-bs-theme="dark"] .po-flow-modal .modal-body { background-color: var(--fl-surface); }
    [data-bs-theme="dark"] .po-flow-modal-footer { background-color: var(--fl-surface); border-top: 1px solid rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .po-flow-keep-btn { background-color: var(--fl-surface-2); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--fl-text-muted); }
    [data-bs-theme="dark"] .po-flow-keep-btn:hover { background-color: var(--fl-surface-3); color: #95c6e9; }
    [data-bs-theme="dark"] .po-flow-confirm-btn.is-close { background-color: #ffc508; border-color: #ffc508; color: #0e2e45; }
    [data-bs-theme="dark"] .po-flow-confirm-btn.is-close:hover { background-color: #e0ad00; border-color: #e0ad00; color: #0e2e45; }
    [data-bs-theme="dark"] .po-receive-line { border: 1px solid rgba(255, 255, 255, 0.1); background-color: var(--fl-surface-2); }
    [data-bs-theme="dark"] .po-receive-short { color: #f9bd86; }
    [data-bs-theme="dark"] .po-delivery + .po-delivery { border-top: 1px dashed rgba(255, 255, 255, 0.1); }
    [data-bs-theme="dark"] .po-delivery-note { background-color: var(--fl-surface-2); color: var(--fl-text-muted); }
    [data-bs-theme="dark"] .po-delivery-closed { background-color: #372f15; color: #f9dc86; }
</style>
