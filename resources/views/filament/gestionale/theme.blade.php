{{--
    Look of the physiotherapy panel (/gestionale): dark sidebar, light content,
    indigo accents, dark table headers and coloured modal headers.
    Plain CSS on top of Filament's own classes, so no Tailwind build is needed.
--}}
<style>
    :root {
        --gest-sidebar-bg: #1f2937;
        --gest-sidebar-active-bg: #111827;
        --gest-sidebar-text: #e5e7eb;
        --gest-sidebar-muted: #9ca3af;
        --gest-content-bg: #f3f4f6;
        --gest-table-head-bg: #1f2937;
        --gest-accent: #4f46e5;
    }

    /* ---------- Content area ---------- */
    .fi-body { background-color: var(--gest-content-bg); }

    /* Full-width white band behind the page title, with a line under it */
    .fi-page-header-main-ctn > .fi-header {
        position: relative;
        isolation: isolate;
        padding-bottom: calc(var(--spacing) * 8);
        margin-bottom: calc(var(--spacing) * 0);
    }
    .fi-page-header-main-ctn > .fi-header::before {
        content: '';
        position: absolute;
        z-index: -1;
        inset: calc(var(--spacing) * -8) -100vw 0 -100vw;
        background: #fff;
        border-bottom: 1px solid #e5e7eb;
    }
    .fi-main-ctn { overflow-x: clip; }

    /* Mobile (no top bar): the menu button (three lines) is part of the white band of the title,
       with some space under it, instead of sitting on the top edge of the band. */
    .fi-layout-sidebar-toggle-btn-ctn { background: #fff; padding-bottom: calc(var(--spacing) * 3); }

    /* ---------- Calendar: hover tooltip of an event (resources/js/gestionale-calendar.js) ---------- */
    .gest-event-tooltip { position: fixed; z-index: 60; display: none; max-width: 20rem; padding: 0.6rem 0.85rem; border-radius: 0.5rem; background: #f0f0fe; box-shadow: 0 4px 14px rgb(17 24 39 / .12); color: #374151; font-size: 0.875rem; line-height: 1.45; pointer-events: none; }
    .gest-event-tooltip-open { display: block; }
    .gest-event-tooltip::before { content: ""; position: absolute; top: var(--arrow-top, 22px); left: -7px; translate: 0 -50%; border: 7px solid transparent; border-left: 0; border-right-color: #1f2937; }
    .gest-event-tooltip-left::before { left: auto; right: -7px; border-right: 0; border-left: 7px solid #1f2937; }
    .gest-event-tooltip-heading { font-weight: 700; color: #111827; }
    .gest-event-tooltip-time { font-size: 0.95rem; color: #1f2937; }
    .gest-event-tooltip-calendar { display: flex; align-items: center; gap: 0.35rem; margin-top: 0.15rem; }
    .gest-event-tooltip-calendar svg { width: 1rem; height: 1rem; flex: none; }
    .gest-event-tooltip-meta { margin-top: 0.15rem; color: #4b5563; }

    /* ---------- Sidebar ---------- */
    .fi-sidebar,
    .fi-sidebar.fi-sidebar-open { background-color: var(--gest-sidebar-bg) !important; }
    .fi-sidebar-header { background-color: var(--gest-sidebar-bg); box-shadow: none; border-bottom: 0; }
    .fi-sidebar .fi-logo { color: #fff; }
    /* Clock icon right of "Gestionale fisioterapia" (Reminders / Scheduled messages). */
    .gest-reminders-button { display: inline-flex; align-items: center; justify-content: center; flex: none; width: 2rem; height: 2rem; margin-inline-start: 0.5rem; border-radius: 0.5rem; color: var(--gest-sidebar-text); transition: background-color 0.15s, color 0.15s; }
    /* A page title with an "i" and its tooltip (Reminders). */
    .gest-heading-info { display: inline-flex; align-items: center; gap: 0.5rem; }
    .gest-heading-info-icon { display: inline-flex; color: #9ca3af; cursor: help; }
    .gest-heading-info-icon:hover, .gest-heading-info-icon:focus { color: var(--gest-accent); outline: none; }
    .gest-heading-info-icon .gest-icon { width: 1.25rem; height: 1.25rem; }
    .gest-reminders-button:hover,
    .gest-reminders-button-active { background-color: rgb(255 255 255 / 0.12); color: #fff; }
    .gest-reminders-icon { width: 1.4rem; height: 1.4rem; }
    .fi-sidebar-nav { padding-inline: 0; padding-top: calc(var(--spacing) * 2); }
    .fi-sidebar-group-label { color: var(--gest-sidebar-muted); }

    .fi-sidebar-item-btn { border-radius: 0; padding-inline: calc(var(--spacing) * 5); padding-block: calc(var(--spacing) * 3); }
    .fi-sidebar-item-label { color: var(--gest-sidebar-text); font-size: 0.95rem; }
    .fi-sidebar-item-btn > .fi-icon { color: var(--gest-sidebar-text); }

    .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover,
    .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:focus-visible { background-color: rgb(255 255 255 / .06); }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: var(--gest-sidebar-active-bg);
        box-shadow: inset 3px 0 0 var(--gest-accent);
    }
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon { color: #fff; }

    /* Search field and user menu at the bottom of the sidebar */
    .fi-sidebar-footer { border-color: rgb(255 255 255 / .1) !important; }
    .fi-sidebar .fi-user-menu-trigger,
    .fi-sidebar .fi-user-menu-trigger-text { color: var(--gest-sidebar-text); }
    .fi-sidebar .fi-user-menu-trigger:hover { background-color: rgb(255 255 255 / .06); }
    .fi-sidebar .fi-user-menu-trigger .fi-icon { color: var(--gest-sidebar-muted); }
    .fi-sidebar .fi-icon-btn { color: var(--gest-sidebar-muted); }

    /* Mobile: button that opens the sidebar */
    .fi-layout-sidebar-toggle-btn-ctn { background-color: #fff; border-bottom: 1px solid #e5e7eb; }

    /* ---------- Tables: dark header row ---------- */
    .fi-ta-table > thead > tr { background-color: var(--gest-table-head-bg); }
    .fi-ta-table > thead .fi-ta-header-cell,
    .fi-ta-table > thead .fi-ta-header-cell button,
    .fi-ta-table > thead .fi-ta-header-cell .fi-icon {
        color: #fff;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-size: 0.8rem;
    }
    .fi-ta-table > thead .fi-checkbox-input { background-color: #fff; }
    .fi-ta-table > thead th:first-child { border-top-left-radius: var(--radius-xl); }
    .fi-ta-table > thead th:last-child { border-top-right-radius: var(--radius-xl); }

    /* "1 selezionato · Deseleziona · Archivia selezionati" bar */
    .fi-ta-ctn .fi-ta-selection-indicator {
        background-color: var(--gest-table-head-bg);
        border-color: var(--gest-table-head-bg);
        color: #fff;
    }
    .fi-ta-ctn .fi-ta-selection-indicator,
    .fi-ta-ctn .fi-ta-selection-indicator * { color: #fff; }
    .fi-ta-ctn .fi-ta-selection-indicator .fi-link { text-decoration: underline; }

    /* Toolbar: wide search field on the left, "Filtri" button on the right */
    .fi-ta-ctn .fi-ta-header-toolbar > div:last-of-type { flex: 1; margin-inline-start: 0; }
    .fi-ta-ctn .fi-ta-header-toolbar .fi-ta-search-field { flex: 1; }
    .fi-ta-ctn .fi-ta-header-toolbar .fi-ta-search-field .fi-input-wrp { max-width: none; }

    /* ---------- Modals ---------- */
    /* Form modals: indigo header band with white title */
    .fi-modal-window:not(.fi-align-center) > .fi-modal-header {
        background-color: var(--gest-accent);
        padding-block: calc(var(--spacing) * 5);
        border-top-left-radius: var(--radius-xl);
        border-top-right-radius: var(--radius-xl);
    }
    .fi-modal-window:not(.fi-align-center) > .fi-modal-header .fi-modal-heading { color: #fff; font-size: 1.25rem; }
    .fi-modal-window:not(.fi-align-center) > .fi-modal-header .fi-modal-description { color: #e0e7ff; }
    .fi-modal-window:not(.fi-align-center) > .fi-modal-header .fi-modal-close-btn,
    .fi-modal-window:not(.fi-align-center) > .fi-modal-header .fi-modal-close-btn .fi-icon { color: #fff; }
    .fi-modal-window:not(.fi-align-center) > .fi-modal-header + .fi-modal-content { padding-top: calc(var(--spacing) * 6); }

    /* "(opzionale)" next to the label of optional fields */
    .gest-optional { color: #6b7280; font-weight: 400; }
    /* Listino prezzi › Visibilità: the badge is a button (as "Published" of the posts). */
    .gest-visibility-toggle .fi-badge { cursor: pointer; }
    .gest-visibility-toggle .fi-badge:hover { opacity: 0.75; }

    /* Confirmation modals: indigo title */
    .fi-modal-window.fi-align-center .fi-modal-heading { color: var(--gest-accent); font-size: 1.25rem; }

    /* Form sections inside modals: small uppercase headings, no boxes */
    .fi-modal .fi-section { box-shadow: none; --tw-ring-shadow: 0 0 #0000; background: transparent; }
    .fi-modal .fi-section-header { padding-inline: 0; }
    .fi-modal .fi-section-content-ctn { border-top: 0; }
    .fi-modal .fi-section-content { padding-inline: 0; }
    .fi-modal .fi-section-header-heading { text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.8rem; font-weight: 700; }
    .fi-modal .fi-section + .fi-section { border-top: 1px solid #e5e7eb; padding-top: calc(var(--spacing) * 2); }
    /* ---------- Dark page sections (patient form and page) ---------- */
    /* Rounded header instead of overflow: hidden, which would cut off the select menus */
    .gest-dark-section > .fi-section > .fi-section-header { border-top-left-radius: var(--radius-xl); border-top-right-radius: var(--radius-xl); }
    .gest-dark-section > .fi-section.fi-collapsed > .fi-section-header { border-bottom-left-radius: var(--radius-xl); border-bottom-right-radius: var(--radius-xl); }
    .gest-dark-section > .fi-section > .fi-section-header { background: var(--gest-sidebar-bg); padding: 1.1rem 1.5rem; }
    .gest-dark-section > .fi-section > .fi-section-header > .fi-icon,
    .gest-dark-section > .fi-section > .fi-section-header .fi-section-header-heading { color: #fff; }
    .gest-dark-section > .fi-section > .fi-section-header .fi-section-header-heading { font-size: 1.2rem; font-weight: 500; }
    .gest-dark-section > .fi-section > .fi-section-header .fi-section-header-text-ctn { display: grid; grid-template-columns: minmax(10rem, 30%) 1fr; align-items: center; gap: 1rem; }
    .gest-dark-section > .fi-section > .fi-section-header .fi-section-header-description { color: #9ca3af; margin: 0; }
    .gest-dark-section > .fi-section > .fi-section-header .fi-section-collapse-btn,
    .gest-dark-section > .fi-section > .fi-section-header .fi-section-collapse-btn .fi-icon { color: #fff; }
    .gest-dark-section > .fi-section > .fi-section-header .gest-section-header-link,
    .gest-dark-section > .fi-section > .fi-section-header .gest-section-header-link .fi-icon { color: #fff; }
    .gest-dark-section > .fi-section > .fi-section-content-ctn { border-top: 0; }
    .gest-dark-section > .fi-section > .fi-section-content-ctn > .fi-section-content { padding: 1.5rem 2.5rem 2rem; }
    .gest-divided { border-top: 4px solid #e5e7eb; padding-top: 1.25rem; }
    .gest-representatives .fi-fo-repeater-item { border: 1px solid #e5e7eb; box-shadow: none; }
    .gest-dark-section .fi-empty-state { padding-block: 1rem 1.5rem; }
    .gest-representative-summary { color: #6b7280; font-size: 0.875rem; }

    /* Modal with a dark header and the main button on the right (representatives) */
    .fi-modal-window.gest-dark-modal > .fi-modal-header { background-color: #1f2937; }
    .fi-modal-window.gest-dark-modal .fi-modal-footer { border-top: 1px solid #e5e7eb; background: #f9fafb; padding-top: 1rem; border-bottom-left-radius: var(--radius-xl); border-bottom-right-radius: var(--radius-xl); }
    .fi-modal-window.gest-dark-modal .fi-modal-footer-actions { flex-direction: row-reverse; justify-content: space-between; width: 100%; }
    .fi-modal-window.gest-dark-modal .fi-section-header-heading { text-transform: none; letter-spacing: normal; font-size: 1.05rem; }

    /* ---------- Patient list ---------- */
    .gest-patient-cell { display: flex; align-items: center; gap: 0.9rem; }
    .gest-patient-name { font-weight: 500; color: #111827; }
    .gest-patient-email { color: #6b7280; font-size: 0.875rem; }
    .gest-status-dot { flex: none; width: 0.85rem; height: 0.85rem; border-radius: 9999px; }
    .gest-status-dot-on { background: #4ade80; }
    .gest-status-dot-off { background: #d1d5db; }
    .gest-status-select { max-width: 10rem; min-height: 2.25rem; }

    /* ---------- Accounting page ---------- */
    .gest-accounting { display: flex; flex-direction: column; gap: 1.25rem; }
    .gest-accounting-cards { display: grid; grid-template-columns: minmax(16rem, 2fr) 4fr; gap: 1rem; }
    @media (max-width: 64rem) { .gest-accounting-cards { grid-template-columns: 1fr; } }
    .gest-month-card { background: linear-gradient(135deg, #111827, #374151); color: #fff; border-radius: var(--radius-xl); display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2rem 1rem; text-align: center; }
    .gest-month-card-title { font-size: 1.35rem; font-weight: 700; }
    .gest-month-card-amount { font-size: 2.5rem; font-weight: 800; margin: 0.5rem 0; }
    .gest-month-card-note { color: #e5e7eb; }
    .gest-info-card { background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; padding: 1.5rem; }
    .gest-info-card-header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
    .gest-info-card-header h2 { font-size: 1.15rem; font-weight: 700; color: #111827; }
    .gest-info-card-tools { display: flex; align-items: center; gap: 0.5rem; }
    .gest-accent { color: var(--gest-accent); }
    .gest-outline-select { border-color: var(--gest-accent); color: var(--gest-accent); max-width: 7rem; }
    .gest-outline-btn { display: inline-flex; align-items: center; gap: 0.4rem; border: 1px solid var(--gest-accent); color: var(--gest-accent); border-radius: 0.5rem; padding: 0.35rem 0.75rem; font-size: 0.875rem; }
    .gest-outline-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .gest-info-card-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
    .gest-figure-title { font-weight: 700; font-size: 1.05rem; color: #111827; }
    .gest-figure-sub { color: #6b7280; font-size: 0.875rem; }
    .gest-figure { font-size: 1.9rem; font-weight: 800; margin: 0.35rem 0; }
    .gest-figure-indigo { color: var(--gest-accent); }
    .gest-figure-green { color: #16a34a; }
    .gest-figure-red { color: #dc2626; }
    .gest-tabs { display: flex; gap: 0.6rem; flex-wrap: wrap; }
    .gest-tab { background: #e5e7eb; color: #374151; border-radius: 0.5rem; padding: 0.45rem 0.9rem; font-weight: 600; font-size: 0.95rem; }
    .gest-tab:hover { background: #d1d5db; }
    .gest-tab-active, .gest-tab-active:hover { background: var(--gest-accent); color: #fff; }
    /* Contabilità, "Tasse" */
    .gest-tax { display: flex; flex-direction: column; gap: 1rem; }
    .gest-tax-hidden .gest-tax-amount { filter: blur(0.45rem); user-select: none; }
    .gest-tax-notice { background: #fffbeb; border: 1px solid #fcd34d; color: #78350f; border-radius: 0.5rem; padding: 0.75rem 1rem; font-size: 0.9rem; line-height: 1.5; }
    .gest-tax-columns { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; align-items: start; }
    @media (max-width: 64rem) { .gest-tax-columns { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 40rem) { .gest-tax .gest-info-card-grid { grid-template-columns: 1fr; } .gest-tax .gest-info-card { padding: 1rem; } }
    .gest-tax-table { width: 100%; font-size: 0.92rem; color: #374151; border-collapse: collapse; font-variant-numeric: tabular-nums; }
    .gest-tax-table th, .gest-tax-table td { padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6; text-align: left; vertical-align: top; font-weight: 400; }
    .gest-tax-table th + th, .gest-tax-table td { text-align: right; white-space: nowrap; padding-left: 0.75rem; }
    .gest-tax-table thead th { font-weight: 600; color: #6b7280; font-size: 0.82rem; }
    .gest-tax-table .gest-tax-total > * { font-weight: 700; color: #111827; border-bottom: 0; }
    .gest-tax-table small { display: block; color: #6b7280; }
    .gest-tax-bar { height: 0.6rem; border-radius: 1rem; background: #e5e7eb; overflow: hidden; margin: 0.6rem 0; }
    .gest-tax-bar > div { height: 100%; background: #16a34a; }
    .gest-tax-bar > .gest-tax-bar-over { background: #dc2626; }
    .gest-tax-foot { color: #6b7280; font-size: 0.85rem; line-height: 1.5; }
    /* Contabilità, "Sedute da saldare" */
    .gest-unpaid { background: #fff; border-radius: 0.25rem; box-shadow: 0 1px 3px #0000001a; overflow: visible; }
    .gest-unpaid-head, .gest-unpaid-row { display: grid; grid-template-columns: 2fr 2fr 1.4fr; align-items: center; padding: 0 1rem; }
    .gest-unpaid-head { min-height: 2.6rem; background: #1f2937; color: #fff; font-weight: 600; font-size: 0.9rem; border-radius: 0.25rem 0.25rem 0 0; }
    .gest-unpaid-sort { position: relative; justify-self: end; }
    .gest-unpaid-filter { display: inline-flex; padding: 0.3rem; border-radius: 0.3rem; color: #fff; }
    .gest-unpaid-filter:hover { background: #374151; }
    .gest-unpaid-sort-menu { position: absolute; top: calc(100% + 0.35rem); right: 0; z-index: 20; width: 18rem; padding: 0.6rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; background: #fff; box-shadow: 0 10px 25px #0000001f; color: #111827; font-weight: 400; }
    .gest-unpaid-sort-menu label { display: block; margin-bottom: 0.35rem; font-size: 0.8rem; font-weight: 600; }
    .gest-unpaid-sort-menu select, .gest-unpaid-paid select, .gest-unpaid-footer select { border: 1px solid #d1d5db; border-radius: 0.3rem; background-color: #fff; padding: 0.15rem 1.8rem 0.15rem 0.4rem; font-size: 0.8rem; }
    .gest-unpaid-sort-menu select { width: 100%; }
    .gest-unpaid-patient { border-bottom: 1px solid #e5e7eb; }
    .gest-unpaid-row { min-height: 3.6rem; font-size: 0.9rem; color: #111827; }
    .gest-unpaid-name { display: flex; align-items: center; gap: 0.6rem; }
    .gest-unpaid-amount { font-weight: 500; }
    .gest-unpaid-amount small { font-size: 0.7rem; font-weight: 400; }
    .gest-unpaid-toggle-cell { justify-self: start; }
    .gest-unpaid-toggle { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.15rem 0.45rem; border-radius: 0.2rem; background: #1f2937; color: #fff; font-size: 0.8rem; }
    .gest-unpaid-toggle-open { background: none; color: #111827; }
    .gest-unpaid-sessions { padding: 0 1rem 0.6rem; }
    .gest-unpaid-only { display: inline-flex; align-items: center; gap: 0.4rem; margin: 0 0 0.6rem; font-size: 0.75rem; color: #374151; }
    .gest-unpaid-only input { accent-color: var(--gest-accent); }
    .gest-unpaid-session { display: grid; grid-template-columns: 2fr 1fr 1.6fr; align-items: center; padding: 0.55rem 0.7rem; border-bottom: 1px solid #d1d5db; background: #f6f7f9; font-size: 0.8rem; }
    .gest-unpaid-session-title { color: var(--gest-accent); font-weight: 600; }
    .gest-unpaid-session-date { margin-top: 0.1rem; padding-left: 0.4rem; border-left: 2px double #6b7280; font-weight: 600; color: #111827; }
    .gest-unpaid-paid { display: inline-flex; align-items: center; gap: 0.4rem; justify-self: end; margin-right: 1.5rem; }
    .gest-unpaid-price { justify-self: start; }
    .gest-unpaid-none { display: block; color: #6b7280; }
    .gest-unpaid-empty { padding: 2.5rem 1rem; text-align: center; color: #6b7280; font-size: 0.9rem; }
    .gest-unpaid-empty-icon { width: 2.5rem; height: 2.5rem; margin: 0 auto 0.5rem; color: #16a34a; }
    .gest-unpaid-empty-title { font-weight: 600; color: #111827; }
    .gest-unpaid-footer { display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.5rem; font-size: 0.8rem; color: #111827; }
    .gest-unpaid-footer label { display: inline-flex; align-items: center; gap: 0.5rem; }
    .gest-unpaid-pages { display: flex; align-items: center; gap: 0.25rem; }
    .gest-unpaid-pages button { padding: 0.15rem 0.45rem; border-radius: 0.2rem; color: #6b7280; }
    .gest-unpaid-pages button:disabled { color: #d1d5db; cursor: default; }
    .gest-unpaid-pages .gest-unpaid-page-current { background: #5b8fd9; color: #fff; }
    .gest-wip-box { background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; padding: 3rem 1rem; text-align: center; }
    .gest-wip-icon { width: 3rem; height: 3rem; margin: 0 auto 0.75rem; color: var(--gest-accent); }
    .gest-wip-title { font-size: 1.25rem; font-weight: 700; color: #111827; }
    .gest-wip-text { margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280; }
    /* A box with a link that opens in another window (Schede di valutazione > Test ortopedici). */
    .gest-link-box { background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; padding: 3rem 1rem; text-align: center; }
    .gest-link-box-btn { display: inline-flex; align-items: center; gap: 0.4rem; margin-top: 1rem; padding: 0.55rem 1rem; border-radius: 0.5rem; background: var(--gest-accent, #4f46e5); color: #fff; font-size: 0.9rem; font-weight: 600; }
    .gest-link-box-btn:hover { filter: brightness(0.92); }
    .gest-wip-icon { width: 2.5rem; height: 2.5rem; margin: 0 auto 0.75rem; color: #9ca3af; }
    .gest-wip-title { font-weight: 700; font-size: 1.1rem; color: #111827; }
    .gest-wip-text { color: #6b7280; }

    /* ---------- Contabilità > Spese ---------- */
    .gest-add-square { display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; flex-shrink: 0; border-radius: 0.5rem; background: #1f2937; color: #fff; }
    .gest-add-square:hover { background: #111827; }
    .gest-add-square .gest-icon { width: 1.25rem; height: 1.25rem; }
    .gest-empty-expenses { display: flex; flex-direction: column; align-items: center; gap: 1rem; padding: 2rem 1rem 2.5rem; text-align: center; }
    .gest-empty-expenses h3 { font-size: 1.4rem; font-weight: 700; color: #111827; }
    .gest-empty-expenses p { font-size: 1.1rem; color: #374151; }
    .gest-empty-illustration { width: 15rem; max-width: 100%; }
    .gest-day-button { padding: 0.1rem 0.5rem !important; font-weight: 500 !important; }

    /* ---------- Modulistica ---------- */
    .gest-forms { display: flex; flex-direction: column; gap: 1rem; }
    /* Lists with search and filters as separate boxes above the table: Prenotazioni online, Pazienti,
       Listino prezzi, Schede di valutazione, Modulistica, Contabilità, Registro accessi, Esercizi. */
    .gest-bookings { display: flex; flex-direction: column; gap: 0.75rem; }
    :is(.gest-bookings, .gest-forms, .gest-accounting, .gest-exercises, .fi-resource-list-records-page:is(.fi-resource-pazienti, .fi-resource-listino-prezzi, .fi-resource-registro-accessi)) {
        & .fi-ta-ctn { background: transparent; box-shadow: none; --tw-ring-shadow: 0 0 #0000; border: 0; }
        & .fi-ta-header-ctn, & .fi-ta-header-toolbar { padding: 0; border: 0; background: transparent; }
        & .fi-ta-header-toolbar { display: flex; align-items: stretch; gap: 0; margin: 0 0 0.75rem; }
        /* Bulk actions ("Azioni", shown only with a selection): the margin keeps no gap when they are hidden. */
        & .fi-ta-header-toolbar > .fi-ta-actions > * { margin-right: 0.6rem; }
        & .fi-ta-header-toolbar > :last-child { display: flex; align-items: stretch; gap: 0.6rem; flex: 1; margin: 0; padding: 0; }
        /* Filter and column buttons next to the search. */
        & .fi-ta-header-toolbar > :last-child > .fi-dropdown { margin: 0; padding: 0; flex: 0 0 2.75rem; }
        & .fi-ta-search-field { margin: 0; padding: 0; }
        /* "Filtri attivi": same space below as above. */
        & .fi-ta-filter-indicators { margin-bottom: 0.75rem; border-radius: 0.5rem; }
        & .fi-ta-search-field { flex: 1; max-width: none; }
        & .fi-ta-search-field .fi-input-wrp { background: #fff; min-height: 2.75rem; align-items: center; }
        & .fi-ta-filters-dropdown .fi-icon-btn-badge-ctn { display: none; }
        & .fi-ta-header-toolbar > :last-child > .fi-dropdown:has(.fi-dropdown-trigger > .fi-btn) { flex: 0 0 auto; }
        & .fi-ta-filters-dropdown .fi-dropdown-trigger > .fi-btn { height: 2.75rem; background: #fff; }
        & .fi-ta-header-toolbar > :last-child > .fi-dropdown > .fi-dropdown-trigger > .fi-icon-btn { margin: 0; width: 2.75rem; height: 2.75rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; color: #111827; }
        & .gest-status-select { background-color: #fff; min-width: 8.5rem; height: 2.75rem; }
        & .fi-ta-content-ctn, & .fi-ta-empty-state { background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; overflow: hidden; }
        /* A table wider than the screen (mobile) scrolls from left to right, as in Filament: it was cut off. */
        & .fi-ta-content-ctn { overflow-x: auto; overflow-y: hidden; }
        & .fi-ta-main:has(.fi-ta-empty-state) .fi-ta-content-ctn { display: none; }
    }
    .gest-bookings .fi-ta-header-toolbar > .fi-ta-actions { display: none; }
    .fi-resource-pazienti.fi-resource-list-records-page .fi-header-subheading,
    .fi-resource-clienti-rsa.fi-resource-list-records-page .fi-header-subheading { font-size: 0.8rem; margin-top: 0.15rem; }
    .gest-bookings .gest-cell-link:hover { text-decoration: underline; text-underline-offset: 3px; color: var(--primary-600); }

    /* Patient page tabs */
    /* Patient page header: "Paziente", status, labels, name, birth date; actions on the right */
    .gest-patient-eyebrow { display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.4rem; font-size: 0.8rem; font-weight: 400; color: #374151; }
    .gest-patient-pill-wrap { position: relative; display: inline-flex; }
    .gest-patient-status, .gest-patient-tags { display: inline-flex; align-items: center; gap: 0.15rem; padding: 0 0.35rem; border-radius: 0.25rem; font-size: 0.7rem; line-height: 1.25rem; }
    .gest-patient-status { background: #dcfce7; color: #15803d; }
    .gest-patient-status-archived { background: #e5e7eb; color: #4b5563; }
    .gest-patient-tags { background: #ede9fe; color: var(--gest-accent); }
    .gest-patient-pill-menu { position: absolute; top: calc(100% + 0.3rem); left: 0; z-index: 30; display: flex; flex-direction: column; min-width: 9rem; padding: 0.25rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; background: #fff; box-shadow: 0 10px 25px #0000001f; }
    .gest-patient-pill-menu button { padding: 0.3rem 0.5rem; border-radius: 0.3rem; text-align: left; font-size: 0.8rem; color: #111827; }
    .gest-patient-pill-menu button:hover:not(:disabled) { background: #f3f4f6; }
    .gest-patient-pill-current { color: var(--gest-accent) !important; font-weight: 600; }
    .gest-patient-pill-note { min-width: 14rem; padding: 0.5rem 0.6rem; font-size: 0.8rem; color: #4b5563; }
    /* Etichette paziente (patient-heading). */
    .gest-labels-pop { position: absolute; top: calc(100% + 0.3rem); left: 0; z-index: 30; display: flex; flex-direction: column; gap: 0.6rem; width: 21rem; max-width: calc(100vw - 2rem); padding: 0.9rem 1rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; background: #fff; box-shadow: 0 10px 25px #0000001f; font-size: 0.85rem; font-weight: 400; color: #111827; }
    .gest-labels-head { display: flex; align-items: center; justify-content: space-between; }
    .gest-labels-title { font-size: 1.05rem; font-weight: 700; }
    .gest-labels-more { position: relative; display: inline-flex; }
    .gest-labels-kebab { display: inline-flex; padding: 0.2rem; border-radius: 0.3rem; color: #6b7280; }
    .gest-labels-kebab:hover { background: #f3f4f6; color: #111827; }
    .gest-labels-menu { position: absolute; top: calc(100% + 0.2rem); right: 0; z-index: 31; display: flex; flex-direction: column; min-width: 11rem; padding: 0.25rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; background: #fff; box-shadow: 0 10px 25px #0000001f; }
    .gest-labels-menu a { padding: 0.45rem 0.6rem; border-radius: 0.3rem; font-size: 0.85rem; color: #111827; white-space: nowrap; }
    .gest-labels-menu a:hover { background: #f3f4f6; }
    .gest-labels-list { display: flex; flex-direction: column; gap: 0.35rem; padding-bottom: 0.75rem; border-bottom: 1px solid #e5e7eb; }
    .gest-labels-empty { padding: 0.6rem; border-radius: 0.4rem; background: #f3f4f6; text-align: center; color: #4b5563; }
    .gest-label-chip { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.35rem 0.6rem; border-radius: 0.4rem; background: #ede9fe; color: var(--gest-accent); font-weight: 500; overflow-wrap: anywhere; }
    .gest-label-chip button { display: inline-flex; flex-shrink: 0; border-radius: 0.25rem; color: var(--gest-accent); }
    .gest-label-chip button:hover { background: #ddd6fe; }
    .gest-labels-add { display: flex; gap: 0.5rem; }
    .gest-labels-add input { flex: 1; min-width: 0; padding: 0.45rem 0.7rem; border: 1px solid #d1d5db; border-radius: 0.45rem; background: #fff; font-size: 0.85rem; }
    .gest-labels-add input:focus { outline: none; border-color: var(--gest-accent); box-shadow: 0 0 0 1px var(--gest-accent); }
    .gest-labels-add button { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; border-radius: 0.45rem; background: var(--gest-accent); color: #fff; }
    .gest-labels-add button:disabled { opacity: 0.45; cursor: default; }
    .gest-labels-kebab .gest-icon, .gest-labels-add .gest-icon { width: 1.15rem; height: 1.15rem; }
    .gest-label-chip .gest-icon-xs { color: inherit; }
    .gest-patient-name { display: flex; align-items: center; gap: 0.5rem; font-weight: 700; }
    .gest-patient-warning { position: relative; display: inline-flex; color: #ca8a04; cursor: pointer; outline: none; }
    .gest-patient-warning::after { content: attr(data-tip); position: absolute; top: calc(100% + 0.45rem); left: 50%; z-index: 30; transform: translateX(-50%); width: max-content; max-width: 22rem; padding: 0.4rem 0.65rem; border-radius: 0.35rem; background: #374151; color: #fff; font-size: 0.8rem; font-weight: 500; line-height: 1.4; white-space: pre-line; text-align: left; box-shadow: 0 4px 12px #00000033; opacity: 0; visibility: hidden; pointer-events: none; transition: opacity 0.12s; }
    .gest-patient-warning:hover::after, .gest-patient-warning:focus-visible::after { opacity: 1; visibility: visible; }
    .gest-patient-warning .gest-icon { width: 1.2rem; height: 1.2rem; }
    .gest-patient-birth { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.85rem; color: #4b5563; }
    .gest-patient-birth .gest-icon { width: 0.9rem; height: 0.9rem; }
    .gest-patient-birth + .gest-patient-birth { margin-left: 1.1rem; }
    /* "Generali": "Elimina paziente" right under "Aggiorna dati paziente", as a red underlined link. */
    .gest-patient-delete-row { margin-top: -0.85rem; }
    /* A scale filled in by the physiotherapist (PatientScaleEditor) */
    .gest-scale-page { max-width: 52rem; margin: 0 auto; }
    .gest-scale-page-head { margin-bottom: 1rem; }
    .gest-scale-page-head h1 { margin: 0.2rem 0 0; font-size: 1.5rem; font-weight: 700; color: #111827; }
    .gest-scale-page .gest-sheet-preview { padding: 1.25rem 1.75rem 1.75rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; background: #fff; }
    .gest-patient-delete-link { text-decoration: underline; text-underline-offset: 2px; font-weight: 400; }
    .fi-resource-pazienti.fi-resource-view-record-page .fi-header-heading { font-size: 1.5rem; font-weight: 700; }
    .fi-resource-pazienti.fi-resource-view-record-page .fi-header-actions-ctn .fi-ac { flex-wrap: wrap; justify-content: flex-end; gap: 0.35rem; max-width: 22rem; }
    .fi-resource-pazienti.fi-resource-view-record-page .fi-header-actions-ctn .gest-patient-back { order: 10; flex-basis: 100%; justify-content: flex-end; }
    /* Mobile: some space above "Indietro" of the patient page. */
    @media (max-width: 640px) {
        .fi-resource-pazienti.fi-resource-view-record-page .fi-header-actions-ctn .gest-patient-back { margin-top: 0.75rem; }
    }
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-invoice-btn,
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-more-btn { background: #1f2937 !important; color: #fff !important; box-shadow: none; }
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-invoice-btn:hover,
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-more-btn:hover { background: #374151 !important; }
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-invoice-btn .fi-icon,
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-more-btn .fi-icon { color: #fff !important; }
    .fi-resource-pazienti.fi-resource-view-record-page .gest-patient-more-btn { padding-inline: 0.5rem; }
    /* Contabilità: the dark ⋮ next to "Nuova fattura" */
    .gest-accounting-more-btn { background: #1f2937 !important; color: #fff !important; box-shadow: none; padding-inline: 0.5rem; }
    .gest-accounting-more-btn:hover { background: #374151 !important; }
    .gest-accounting-more-btn .fi-icon { color: #fff !important; }
    /* Its menu above the summary boxes ("Statistiche"). */
    .fi-header:has(.gest-accounting-more-btn) { position: relative; z-index: 30; }
    /* Calendario: "Giornate RSA" below the calendar, on the right; the days as read-only blocks. */
    .gest-calendar-below { display: flex; justify-content: flex-end; margin-top: 1rem; }
    .fc .gest-event-rsa { cursor: pointer; opacity: 0.9; background-image: repeating-linear-gradient(135deg, rgba(255,255,255,0.12) 0 6px, transparent 6px 12px); }
    .fc .gest-event-rsa .fc-event-title, .fc .gest-event-rsa .fc-event-time { color: #fff; }
    .gest-rsa-dot { display: inline-block; width: 0.65rem; height: 0.65rem; border-radius: 999px; margin-right: 0.45rem; vertical-align: middle; }
    .gest-rsa-hours-wrap { display: flex; align-items: flex-end; height: 100%; }
    .gest-rsa-hours { font-weight: 600; color: #374151; padding-bottom: 0.55rem; }
    .gest-rsa-summary h2, .gest-rsa-days-title { font-size: 1.1rem; font-weight: 700; color: #111827; margin-bottom: 0.75rem; }
    .gest-rsa-summary-table { background: #fff; border-radius: 0.75rem; box-shadow: 0 1px 2px rgba(0,0,0,0.06); overflow-x: auto; }
    .gest-rsa-summary-table table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    .gest-rsa-summary-table th { background: #1f2937; color: #fff; text-align: left; padding: 0.7rem 1rem; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .gest-rsa-summary-table td { padding: 0.7rem 1rem; border-top: 1px solid #f3f4f6; color: #111827; vertical-align: middle; }
    .gest-rsa-summary-table .num { text-align: right; white-space: nowrap; }
    .gest-rsa-summary-table .actions { text-align: right; white-space: nowrap; }
    .gest-rsa-to-bill { font-weight: 700; color: #b45309 !important; }
    .gest-rsa-summary-hours { margin-left: 0.35rem; font-weight: 400; color: #6b7280; font-size: 0.8rem; }
    .gest-rsa-billed { font-size: 0.8rem; color: #15803d; background: #f0fdf4; border-radius: 999px; padding: 0.15rem 0.6rem; }
    /* Nuova fattura made out to an RSA: "Come compilare la fattura per una RSA" */
    .gest-rsa-help { border: 1px solid #c7d2fe; background: #eef2ff; border-radius: 0.6rem; padding: 0.75rem 1rem; color: #1e1b4b; }
    .gest-rsa-help summary { cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 0.4rem; }
    .gest-rsa-help-icon { width: 1.2rem; height: 1.2rem; color: var(--primary-600); }
    .gest-rsa-help-body { margin-top: 0.75rem; font-size: 0.9rem; line-height: 1.5; display: flex; flex-direction: column; gap: 0.5rem; }
    .gest-rsa-help-body ol { list-style: decimal; padding-left: 1.25rem; }
    .gest-rsa-help-body ul { list-style: disc; padding-left: 1.25rem; }
    /* "Fattura elettronica": the recipient below the general fields of Nuova fattura */
    .gest-einvoice-fields { border-top: 1px solid #e5e7eb; padding-top: 1.5rem; margin-top: 0.5rem; }
    /* "Esporta documenti contabili" (accounting-export-modal) */
    .gest-export-modal .fi-modal-window { overflow: hidden; }
    .gest-export-modal .fi-modal-window:not(.fi-align-center) > .fi-modal-header { background: #1f2937; padding-block: 1.25rem; }
    .gest-export-modal .fi-modal-heading { color: #fff; font-size: 1.25rem; }
    .gest-export-modal .fi-modal-close-btn, .gest-export-modal .fi-modal-close-btn .fi-icon { color: #fff !important; }
    .gest-export-modal .fi-modal-window:not(.fi-align-center) > .fi-modal-header + .fi-modal-content, .gest-export-modal .fi-modal-content { padding: 0; }
    .gest-export-modal .fi-modal-footer { background: #f9fafb; border-top: 1px solid #f3f4f6; padding-block: 1rem; }
    .gest-export-tabs { display: flex; gap: 0.5rem; border-bottom: 1px solid #e5e7eb; padding-inline: 1.5rem; }
    .gest-export-tabs button { padding: 0.9rem 1.25rem 0.75rem; font-weight: 500; color: #6b7280; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    .gest-export-tabs button.is-active { color: var(--primary-600); border-bottom-color: var(--primary-600); }
    .gest-export-body { display: flex; flex-direction: column; gap: 1.5rem; padding: 1.5rem; }
    .gest-export-label { display: block; font-size: 0.875rem; font-weight: 500; color: #111827; margin-bottom: 0.5rem; }
    .gest-export-required { color: #dc2626; }
    .gest-export-choices { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .gest-export-choice { display: flex; align-items: center; gap: 0.85rem; padding: 1rem 1.25rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; cursor: pointer; }
    .gest-export-choice.is-selected { border: 2px solid var(--primary-600); background: #f5f5ff; padding: calc(1rem - 1px) calc(1.25rem - 1px); }
    .gest-export-choice input, .gest-export-format input { accent-color: var(--primary-600); width: 1.1rem; height: 1.1rem; flex: none; }
    .gest-export-choice-title { display: block; font-weight: 600; color: #111827; }
    .gest-export-choice-text { display: block; font-size: 0.875rem; color: #6b7280; }
    .gest-export-section { display: flex; align-items: center; gap: 1rem; font-size: 0.8rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: #6b7280; margin-bottom: 0.75rem; }
    .gest-export-line { flex: 1; height: 1px; background: #e5e7eb; }
    .gest-export-presets { display: flex; gap: 0.5rem; text-transform: none; letter-spacing: 0; }
    .gest-export-presets button { padding: 0.4rem 0.85rem; border-radius: 0.5rem; background: #eef0ff; color: var(--primary-600); font-size: 0.9rem; font-weight: 500; }
    .gest-export-presets button.is-active { background: var(--primary-600); color: #fff; }
    .gest-export-dates { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .gest-export-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.85rem; font-size: 0.95rem; color: #111827; background: #fff; }
    .gest-export-input:focus { outline: 2px solid var(--primary-600); outline-offset: -1px; }
    .gest-export-error { display: block; color: #dc2626; font-size: 0.8rem; margin-top: 0.35rem; }
    .gest-export-formats { display: flex; flex-direction: column; gap: 0.75rem; }
    .gest-export-format { display: flex; align-items: center; gap: 0.85rem; padding: 0.85rem 1.1rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; cursor: pointer; }
    .gest-export-format.is-selected { border-color: var(--primary-600); background: #f7f7ff; }
    .gest-export-format.is-disabled { opacity: 0.5; cursor: not-allowed; }
    .gest-export-format-name { font-weight: 600; color: #111827; min-width: 3rem; }
    .gest-export-format-text { flex: 1; color: #4b5563; font-size: 0.9rem; }
    .gest-export-format-ext { font-size: 0.8rem; color: #4b5563; background: #f3f4f6; border-radius: 0.35rem; padding: 0.15rem 0.5rem; }
    .gest-export-footer { display: flex; justify-content: space-between; align-items: center; }
    .gest-export-request { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 0.85rem 1.1rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; }
    .gest-export-request-title { font-weight: 600; color: #111827; }
    .gest-export-request-text { font-size: 0.85rem; color: #6b7280; }
    .gest-export-request-status { display: flex; align-items: center; gap: 0.75rem; flex: none; }
    .gest-export-request-count { font-size: 0.85rem; color: #4b5563; }
    .gest-export-badge { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; padding: 0.2rem 0.6rem; border-radius: 999px; background: #f3f4f6; color: #4b5563; }
    .gest-export-badge.is-pending { background: #eef0ff; color: var(--primary-600); }
    .gest-export-badge.is-failed { background: #fef2f2; color: #b91c1c; }
    .gest-export-empty { text-align: center; color: #6b7280; padding: 1.5rem 0; }
    .gest-export-note { font-size: 0.8rem; color: #9ca3af; }
    @media (max-width: 640px) { .gest-export-choices, .gest-export-dates { grid-template-columns: 1fr; } .gest-export-section { flex-wrap: wrap; } }
    /* "Appuntamenti" tab of the patient page */
    .gest-pa { display: flex; flex-direction: column; gap: 0.9rem; max-width: 58rem; margin: 0 auto; width: 100%; }
    .gest-pa-bar { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
    .gest-pa-switch { display: inline-flex; padding: 0.2rem; border-radius: 0.4rem; background: #e5e7eb; }
    .gest-pa-switch button { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.65rem; border-radius: 0.3rem; font-size: 0.85rem; color: #4b5563; }
    .gest-pa-switch .gest-pa-switch-on { background: #fff; color: #111827; font-weight: 600; box-shadow: 0 1px 2px #0000001a; }
    .gest-pa-count { display: inline-block; min-width: 1.3rem; padding: 0 0.35rem; border-radius: 999px; background: #e5e7eb; font-size: 0.7rem; font-weight: 600; color: #374151; text-align: center; }
    .gest-pa-tools { display: flex; gap: 0.3rem; }
    /* Calendario / Reminder / Stampa, with "Attiva reminder automatici" under them. */
    .gest-pa-tools-wrap { display: flex; flex-direction: column; align-items: flex-end; gap: 0.4rem; }
    .gest-pa-auto-reminder { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; color: #374151; cursor: pointer; }
    .gest-pa-auto-reminder-off { color: #9ca3af; cursor: not-allowed; }
    .gest-pa-auto-reminder-row { display: inline-flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; }
    .gest-pa-reminder-channel { font-size: 0.8125rem; padding: 0.15rem 1.75rem 0.15rem 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem; background-color: #fff; color: #374151; }
    .gest-pa-reminder-channel:disabled { opacity: 0.6; cursor: not-allowed; }
    .dark .gest-pa-reminder-channel { background-color: rgb(255 255 255 / 0.05); border-color: rgb(255 255 255 / 0.15); color: #e5e7eb; }
    .gest-pa-auto-reminder-row .gest-heading-info-icon .gest-icon { width: 1.05rem; height: 1.05rem; }
    .gest-pa-auto-reminder small { color: #9ca3af; }
    .gest-pa-reminder-which { margin: 0.6rem 0 0.4rem; }
    .gest-pa-reminder-which button:disabled { cursor: progress; }
    .gest-pa-reminder-buttons .gest-dy-send-btn .gest-icon { width: 16px; height: 16px; }
    .gest-pa-tool { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.5rem; line-height: 1; border-radius: 0.3rem; background: #fff; color: var(--gest-accent); font-size: 0.85rem; font-weight: 500; }
    .gest-pa-tool:hover { background: #eef2ff; }
    .gest-pa-tool .gest-icon { flex: none; width: 16px; height: 16px; }
    .gest-pa-wa { flex: none; width: 20px; height: 20px; color: #22c55e; }
    .gest-pa-tool-off { color: #a5a3d9; cursor: not-allowed; background: #f3f4f6; }
    .gest-pa-card { overflow: hidden; border-radius: 0.5rem; background: #fff; box-shadow: 0 1px 3px #0000001a; }
    .gest-pa-card-head { display: flex; justify-content: space-between; align-items: center; padding: 0.7rem 1rem; border-bottom: 1px solid #e5e7eb; background: #f9fafb; }
    .gest-pa-card-head h3 { display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; font-weight: 600; color: #111827; }
    .gest-pa-unpaid { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.8rem; font-weight: 600; color: #111827; }
    .gest-pa-unpaid .gest-icon-xs { color: #6b7280; }
    .gest-pa-empty { padding: 1.6rem 1rem; text-align: center; color: #4b5563; font-size: 0.9rem; }
    .gest-pa-row { display: grid; grid-template-columns: 13rem 1fr auto; align-items: center; gap: 1rem; padding: 0.65rem 1rem; border-bottom: 1px solid #f3f4f6; font-size: 0.85rem; }
    .gest-pa-row:last-child { border-bottom: 0; }
    .gest-pa-when { display: flex; flex-direction: column; color: #4b5563; }
    .gest-pa-day { font-weight: 600; color: #111827; }
    .gest-pa-what { display: flex; flex-wrap: wrap; align-items: center; gap: 0.4rem; }
    .gest-pa-title { font-weight: 600; color: var(--gest-accent); }
    .gest-pa-badge { padding: 0 0.4rem; border-radius: 0.25rem; background: #ede9fe; color: var(--gest-accent); font-size: 0.7rem; }
    .gest-pa-status { padding: 0 0.4rem; border-radius: 0.25rem; background: #f3f4f6; color: #4b5563; font-size: 0.7rem; }
    .gest-pa-money { display: flex; align-items: center; gap: 1rem; white-space: nowrap; }
    .gest-pa-paid { display: inline-flex; align-items: center; gap: 0.35rem; }
    .gest-pa-paid select { border: 1px solid #d1d5db; border-radius: 0.3rem; padding: 0.1rem 1.7rem 0.1rem 0.4rem; font-size: 0.8rem; }
    .gest-pa-dialog-backdrop { position: fixed; inset: 0; z-index: 40; display: flex; align-items: center; justify-content: center; padding: 1rem; background: #11182780; }
    .gest-pa-reminder { width: 100%; max-width: 29rem; padding: 0.9rem 0.8rem 0.6rem; border-radius: 0.5rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-pa-reminder-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.7rem; }
    .gest-pa-reminder-head h2 { font-size: 1.05rem; font-weight: 700; color: #111827; }
    .gest-pa-reminder-note { margin-bottom: 0.6rem; padding: 0.5rem 0.6rem; border-radius: 0.3rem; background: #fef3c7; color: #92400e; font-size: 0.8rem; }
    .gest-pa-reminder-option { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem; padding: 0.55rem 0.6rem; border-radius: 0.3rem; background: #f3f4f6; color: #111827; font-size: 0.85rem; }
    .gest-pa-reminder-option:hover { background: #e5e7eb; }
    .gest-pa-reminder-option-off, .gest-pa-reminder-option-off:hover { background: #f9fafb; color: #9ca3af; cursor: not-allowed; }
    .gest-pa-reminder-foot { display: flex; justify-content: flex-end; padding-top: 0.2rem; }
    .gest-pa-reminder-foot button { padding: 0.35rem 0.6rem; font-weight: 600; font-size: 0.85rem; color: #374151; }
    .gest-pa-packages { background: #f3f4f6; padding: 0 0.6rem 0.6rem; }
    .gest-pa-packages-head { margin: 0 -0.6rem 0.6rem; background: #f3f4f6; border-bottom: 0; }
    .gest-pa-package-empty { padding: 1.6rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #fff; text-align: center; }
    .gest-pa-package-empty strong { display: block; margin-bottom: 0.4rem; color: #111827; }
    .gest-pa-package-empty p { max-width: 25rem; margin: 0 auto; font-size: 0.8rem; color: #6b7280; }
    .gest-pk { margin-bottom: 0.6rem; padding: 0.8rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #fff; }
    .gest-pk-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
    .gest-pk-title { display: flex; align-items: baseline; flex-wrap: wrap; gap: 0.6rem; }
    .gest-pk-title strong { font-size: 0.95rem; color: #111827; }
    .gest-pk-title span, .gest-pk-tools > span:first-child { font-size: 0.8rem; color: #6b7280; }
    .gest-pk-tools { display: flex; align-items: center; gap: 0.4rem; }
    .gest-pk-icon-btn { display: inline-flex; padding: 0.2rem; border-radius: 0.3rem; color: #4b5563; }
    .gest-pk-icon-btn:hover { background: #f3f4f6; }
    .gest-pk-flip { transform: rotate(180deg); }
    .gest-pk-menu-wrap { position: relative; }
    .gest-pk-menu { position: absolute; top: calc(100% + 0.25rem); right: 0; z-index: 20; min-width: 11rem; padding: 0.25rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; background: #fff; box-shadow: 0 10px 25px #0000001f; }
    .gest-pk-menu button { display: flex; align-items: center; gap: 0.5rem; width: 100%; padding: 0.4rem 0.5rem; border-radius: 0.3rem; color: #b91c1c; font-size: 0.85rem; }
    .gest-pk-menu button:hover { background: #fef2f2; }
    .gest-pk-tabs { display: flex; gap: 1.2rem; margin: 0.8rem 0 0; border-bottom: 1px solid #e5e7eb; }
    .gest-pk-tabs button { padding: 0.3rem 0 0.45rem; border-bottom: 2px solid transparent; font-size: 0.85rem; color: #4b5563; }
    .gest-pk-tabs .gest-pk-tab-on { border-color: var(--gest-accent); color: var(--gest-accent); font-weight: 600; }
    .gest-pk-legend { display: flex; justify-content: space-between; padding: 0.45rem 0.5rem; background: #f9fafb; font-size: 0.8rem; color: #374151; }
    .gest-pk-keys { display: flex; gap: 0.9rem; font-size: 0.7rem; }
    .gest-pk-keys span { display: inline-flex; align-items: center; gap: 0.25rem; }
    .gest-pk-box { display: inline-block; width: 0.8rem; height: 0.8rem; border: 1px solid #9ca3af; border-radius: 0.1rem; background: #fff; }
    .gest-pk-box.gest-pk-used { border-color: var(--gest-accent); background: var(--gest-accent); }
    .gest-pk-box.gest-pk-planned { border-color: var(--gest-accent); background: #ede9fe; }
    .gest-pk-item { display: grid; grid-template-columns: 9rem 1fr auto 3rem; align-items: center; gap: 1rem; padding: 0.7rem 0.5rem; border-bottom: 1px solid #e5e7eb; font-size: 0.85rem; }
    .gest-pk-item .gest-pk-box { width: 1rem; height: 1rem; }
    .gest-pk-boxes { display: flex; flex-wrap: wrap; gap: 0.2rem; }
    .gest-pk-of { color: #6b7280; }
    .gest-pk-total { display: flex; justify-content: space-between; padding: 0.7rem 0.5rem 0.1rem; font-size: 0.85rem; color: #374151; }
    .gest-pk-session { display: grid; grid-template-columns: 11rem 1fr auto auto auto; align-items: center; gap: 0.8rem; padding: 0.5rem; border-bottom: 1px solid #f3f4f6; font-size: 0.85rem; }
    .gest-pk-state { padding: 0 0.4rem; border-radius: 0.25rem; background: #f3f4f6; color: #4b5563; font-size: 0.7rem; }
    .gest-pk-state-used { background: #ede9fe; color: var(--gest-accent); }
    .gest-pk-state-paid { background: #dcfce7; color: #15803d; }
    .gest-pk-none { padding: 0.8rem 0.5rem; font-size: 0.8rem; color: #6b7280; }
    .gest-pk-candidates { margin-top: 0.6rem; }
    .gest-pk-candidates-title { display: block; padding: 0.4rem 0.5rem; background: #f9fafb; font-size: 0.8rem; font-weight: 600; color: #374151; }
    .gest-link-btn { color: var(--gest-accent); font-size: 0.8rem; font-weight: 600; }
    .gest-pkd { width: 100%; max-width: 32rem; overflow: hidden; border-radius: 0.6rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-pkd-head { display: flex; justify-content: space-between; align-items: center; padding: 0.9rem 1rem; border-bottom: 1px solid #e5e7eb; }
    .gest-pkd-head h2 { font-size: 1.05rem; font-weight: 700; color: #111827; }
    .gest-pkd-back { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.85rem; color: #374151; }
    .gest-pkd-body { padding: 0.9rem 1rem; }
    .gest-pkd-label { display: block; margin-bottom: 0.3rem; font-size: 0.75rem; color: #374151; }
    .gest-pkd-input { width: 100%; padding: 0.45rem 0.6rem; border: 2px solid var(--gest-accent); border-radius: 0.4rem; font-size: 0.9rem; }
    .gest-pkd-input.gest-pkd-invalid { border-color: #b91c1c; }
    .gest-pkd-results { display: flex; flex-direction: column; margin-top: 0.5rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; }
    .gest-pkd-results button { display: flex; justify-content: space-between; align-items: center; padding: 0.55rem 0.7rem; border-bottom: 1px solid #f3f4f6; text-align: left; font-size: 0.85rem; color: #111827; }
    .gest-pkd-results button:last-child { border-bottom: 0; }
    .gest-pkd-results button:hover { background: #f9fafb; }
    .gest-pkd-results small { color: #6b7280; }
    .gest-pkd-results .gest-pkd-new { color: var(--gest-accent); font-weight: 600; }
    .gest-pkd-grid { display: grid; grid-template-columns: 1fr 3.3rem 6.2rem 5rem 1.4rem; align-items: start; gap: 0.4rem; margin-top: 0.45rem; }
    .gest-pkd-grid-head { margin-top: 0.8rem; font-size: 0.7rem; color: #374151; }
    .gest-pkd-grid select, .gest-pkd-grid input { width: 100%; padding: 0.4rem 0.45rem; border: 1px solid #d1d5db; border-radius: 0.4rem; font-size: 0.85rem; }
    .gest-pkd-grid select { padding-right: 1.8rem; }
    .gest-pkd-grid .gest-num { text-align: right; align-self: center; font-size: 0.85rem; }
    .gest-pkd-grid > .gest-pk-icon-btn { align-self: center; }
    .gest-pkd-grid-head .gest-num { font-size: inherit; }
    .gest-pkd-grid input[type=number] { appearance: textfield; -moz-appearance: textfield; }
    .gest-pkd-grid input[type=number]::-webkit-inner-spin-button, .gest-pkd-grid input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    .gest-pkd-price { display: flex; flex-direction: column; gap: 0.15rem; }
    .gest-pkd-price small { font-size: 0.65rem; color: #6b7280; }
    .gest-pkd-money { position: relative; }
    .gest-pkd-money input { padding-right: 1.3rem; text-align: right; }
    .gest-pkd-money i { position: absolute; right: 0.45rem; top: 50%; transform: translateY(-50%); font-style: normal; font-size: 0.8rem; color: #9ca3af; }
    .gest-pkd-add { margin-top: 0.6rem; color: var(--gest-accent); font-size: 0.8rem; font-weight: 600; }
    .gest-pkd-error { margin-top: 0.3rem; color: #b91c1c; font-size: 0.75rem; }
    .gest-pkd-foot { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 0.75rem 1rem; border-top: 1px solid #e5e7eb; background: #f9fafb; font-size: 0.85rem; }
    .gest-pkd-actions { display: flex; align-items: center; gap: 0.9rem; }
    .gest-pkd-missing { color: #6b7280; }
    .gest-pkd-cancel { font-weight: 600; color: #374151; }
    /* "Valutazioni" tab of the patient page */
    .gest-ev { display: grid; grid-template-columns: minmax(0, 1fr) 24rem; gap: 1rem; align-items: start; max-width: 74rem; margin: 0 auto; width: 100%; }
    .gest-ev-main { min-height: 34rem; padding: 1rem 1.1rem; border-radius: 0.75rem; background: #fff; box-shadow: 0 1px 3px #0000001a; }
    .gest-ev-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 0.6rem; border-bottom: 1px solid #e5e7eb; }
    .gest-ev-head h2 { font-size: 1.5rem; font-weight: 700; color: #111827; }
    .gest-ev-meta { display: flex; flex-wrap: nowrap; white-space: nowrap; align-items: center; gap: 0.35rem; margin-top: 0.2rem; font-size: 0.75rem; color: #9ca3af; }
    .gest-ev-meta strong { font-weight: 500; color: #111827; }
    .gest-ev-sep { width: 1px; height: 0.9rem; margin: 0 0.5rem; background: #d1d5db; }
    /* A long title wraps: the buttons keep their size and stay inside the box. */
    .gest-ev-head > :first-child { min-width: 0; overflow-wrap: anywhere; }
    .gest-ev-actions { display: flex; gap: 0.35rem; flex-shrink: 0; white-space: nowrap; }
    .gest-ev-btn { display: inline-flex; align-items: center; gap: 0.35rem; height: 2.2rem; padding: 0 0.6rem; border: 1px solid var(--gest-accent); border-radius: 0.45rem; background: #fff; color: var(--gest-accent); font-size: 0.9rem; font-weight: 500; }
    /* "Cosa valuta" and "Popolazione" of the Scale di valutazione: wide enough to read in a few lines. */
    .gest-scale-col-text { min-width: 9rem; }
    .gest-ev-btn-primary { background: var(--gest-accent); color: #fff; }
    .gest-ev-btn:hover { background: #eef2ff; }
    .gest-ev-btn-icon { justify-content: center; width: 2.2rem; padding: 0; }
    .gest-ev-btn .gest-icon { width: 18px; height: 18px; }
    .gest-ev-body.gest-sheet-preview { max-width: none; margin: 0; padding: 0.75rem 0 0; box-shadow: none; font-size: 0.95rem; }
    .gest-ev-body h1 { font-size: 1.6rem; font-weight: 700; margin: 0.6rem 0 0.4rem; }
    .gest-ev-body h2 { font-size: 1.45rem; }
    .gest-ev-body ul { list-style: disc; padding-left: 1.5rem; }
    .gest-ev-body ol { list-style: decimal; padding-left: 1.5rem; }
    .gest-ev-side { display: flex; flex-direction: column; gap: 1rem; }
    .gest-ev-card { padding: 0.9rem 0.8rem; border-radius: 0.75rem; background: #fff; box-shadow: 0 1px 3px #0000001a; }
    .gest-ev-card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.7rem; }
    .gest-ev-card-head h3 { font-size: 1rem; font-weight: 700; color: #111827; }
    .gest-ev-card-tools { display: flex; gap: 0.4rem; }
    .gest-ev-search { width: 100%; margin-bottom: 0.6rem; padding: 0.45rem 0.7rem; border: 1px solid #d1d5db; border-radius: 0.4rem; font-size: 0.85rem; }
    .gest-ev-list { display: flex; flex-direction: column; gap: 0.4rem; }
    .gest-ev-item { display: flex; flex-direction: column; gap: 0.25rem; width: 100%; padding: 0.5rem 0.7rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; text-align: left; }
    .gest-ev-item:hover { background: #f9fafb; }
    .gest-ev-item strong { padding-left: 0.45rem; border-left: 3px solid #d1d5db; font-size: 0.9rem; color: #111827; }
    .gest-ev-item-on, .gest-ev-item-on:hover { border-color: #c7d2fe; background: #eef2ff; }
    .gest-ev-item-on strong { border-left-color: #16a34a; }
    .gest-ev-item-meta { display: flex; align-items: center; gap: 0.3rem; font-size: 0.75rem; color: #6b7280; }
    .gest-ev-item-meta .gest-icon-xs { margin-left: 0.5rem; }
    .gest-ev-none { padding: 0.6rem 0.2rem; font-size: 0.8rem; color: #6b7280; }
    .gest-ev-bodychart { display: block; width: 100%; height: auto; }
    .gest-ev-bodychart-missing { padding: 2.5rem 1rem; border: 1px dashed #d1d5db; border-radius: 0.5rem; text-align: center; font-size: 0.8rem; color: #6b7280; }
    .gest-bc-thumb { display: block; width: 100%; height: auto; }
    .gest-bc-backdrop { z-index: 45; }
    .gest-bc { display: flex; flex-direction: column; width: 100%; max-width: 62rem; overflow: visible; border-radius: 0.4rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-bc-toolbar { display: flex; align-items: center; gap: 0.6rem; padding: 0.35rem 0.6rem; border-radius: 0.4rem 0.4rem 0 0; background: #f3f4f6; }
    .gest-bc-toolbar > button, .gest-bc-pal-wrap > button { display: inline-flex; align-items: center; justify-content: center; width: 2.4rem; height: 2.4rem; border-radius: 0.3rem; color: #111827; }
    .gest-bc-toolbar > button:hover, .gest-bc-pal-wrap > button:hover { background: #e5e7eb; }
    .gest-bc-toolbar .gest-bc-on { color: var(--gest-accent); background: #e5e7eb; }
    .gest-bc-toolbar > button:disabled { color: #9ca3af; background: none; cursor: default; }
    .gest-bc-ico { width: 24px; height: 24px; }
    .gest-bc-t { font-size: 1.4rem; font-weight: 800; line-height: 1; }
    .gest-bc-pal-wrap { position: relative; }
    .gest-bc-palette { position: absolute; top: calc(100% + 0.3rem); left: -1rem; z-index: 10; width: 12.5rem; padding: 0.6rem 0.8rem 0.9rem; border-radius: 0.3rem; background: #fff; box-shadow: 0 8px 24px #00000038; text-align: center; }
    .gest-bc-palette p { margin: 0.4rem 0 0.6rem; font-size: 0.9rem; color: #111827; }
    .gest-bc-palette p:not(:first-child) { padding-top: 0.6rem; border-top: 1px solid #a78bfa; }
    .gest-bc-widths { display: flex; justify-content: space-around; align-items: center; margin-bottom: 0.5rem; }
    .gest-bc-widths button { display: inline-flex; align-items: center; justify-content: center; width: 2.2rem; height: 2.2rem; border-radius: 999px; }
    .gest-bc-widths button.gest-bc-on { background: #ede9fe; }
    .gest-bc-widths i { display: block; border-radius: 999px; }
    .gest-bc-colors { display: grid; grid-template-columns: repeat(3, 1.7rem); justify-content: space-around; gap: 0.7rem 0; margin-bottom: 0.5rem; }
    .gest-bc-colors button { width: 1.7rem; height: 1.7rem; border: 1px solid #9ca3af; border-radius: 999px; }
    .gest-bc-colors button.gest-bc-on { box-shadow: 0 0 0 2px #fff inset, 0 0 0 3px #111827 inset; }
    .gest-bc-palette input[type=range] { width: 80%; accent-color: var(--gest-accent); }
    .gest-bc-canvas { position: relative; padding: 0.5rem 1rem; touch-action: none; }
    .gest-bc-svg { display: block; width: 100%; height: auto; user-select: none; }
    .gest-bc-tool-brush .gest-bc-svg { cursor: crosshair; }
    .gest-bc-tool-text .gest-bc-svg { cursor: text; }
    .gest-bc-tool-select .gest-bc-svg { cursor: default; }
    .gest-bc-text-input { position: absolute; margin: -1.1rem 0 0 1rem; padding: 0 0.2rem; border: 1px solid #d1d5db; background: #fff; font-family: Georgia, serif; font-size: 1rem; width: 12rem; }
    .gest-bc-foot { display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.6rem 0.6rem 1.2rem; }
    .gest-bc-back { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 1rem; color: #374151; }
    .gest-ev-chooser { display: flex; flex-direction: column; width: 100%; max-width: 32rem; max-height: 92vh; border-radius: 0.6rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-ev-chooser-head { display: flex; justify-content: space-between; align-items: flex-start; padding: 1.2rem 1.5rem 0.5rem; }
    .gest-ev-chooser-head h2 { font-size: 1.2rem; font-weight: 600; color: #111827; }
    .gest-ev-chooser-head p { font-size: 0.85rem; color: #6b7280; }
    .gest-ev-chooser-head button { color: #4b5563; }
    .gest-ev-chooser-head .gest-icon { width: 22px; height: 22px; }
    .gest-ev-chooser-tools { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; padding: 0.5rem 1.5rem; }
    .gest-ev-chooser-tools .gest-pa-switch button { white-space: nowrap; }
    .gest-ev-chooser-tools .gest-ev-sort { white-space: nowrap; }
    .gest-ev-chooser-tools .gest-ev-sort select { max-width: 8rem; }
    .gest-ev-chooser-search { display: flex; align-items: center; gap: 0.5rem; flex: 1; padding: 0 0.8rem; border: 1px solid #d1d5db; border-radius: 0.5rem; color: #6b7280; }
    .gest-ev-chooser-search input { flex: 1; height: 2.6rem; border: 0; padding: 0; font-size: 0.9rem; background: transparent; }
    .gest-ev-chooser-search input:focus { outline: none; box-shadow: none; }
    /* "Invia questionario": "Invia per email" / "Invia su WhatsApp", on mobile just "Email" / "WhatsApp". */
    .gest-ev-mobile-only { display: none; }
    /* Mobile, "Invia questionario": the filter Sottocategoria under the search (it went off the screen),
       and the buttons Invia per email / su WhatsApp without their icons, to save space. */
    @media (max-width: 640px) {
        .gest-ev-questionnaire-tools { flex-wrap: wrap; }
        .gest-ev-questionnaire-tools .gest-ev-chooser-search { flex-basis: 100%; }
        .gest-ev-questionnaire-tools > * { min-width: 0; max-width: 100%; }
        /* "Sottocategoria:" on one line, the dropdown on the line below, as wide as the popup. */
        .gest-ev-questionnaire-tools .gest-ev-sort { flex-basis: 100%; flex-direction: column; align-items: stretch; gap: 0.3rem; white-space: normal; }
        .gest-ev-questionnaire-tools .gest-ev-sort select { width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box; text-overflow: ellipsis; }
        .gest-ev-send-icon { display: none !important; }
        .gest-ev-questionnaire-subtitle { display: none !important; }
        .gest-ev-desktop-only { display: none; }
        .gest-ev-mobile-only { display: inline; }
    }
    .gest-ev-sort { display: flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; color: #4b5563; }
    .gest-ev-sort select { padding: 0.4rem 2rem 0.4rem 0.6rem; border: 1px solid #d1d5db; border-radius: 0.45rem; font-size: 0.85rem; color: #111827; }
    .gest-ev-sheets { display: flex; flex-direction: column; gap: 0.2rem; min-height: 21rem; padding: 0.25rem 1.5rem 0.6rem; overflow-y: auto; }
    .gest-ev-sheet { display: flex; align-items: center; gap: 0.8rem; padding: 0.55rem 0.6rem; border: 1px solid transparent; border-radius: 0.5rem; color: #6b7280; }
    .gest-ev-sheet:hover { background: #f9fafb; }
    .gest-ev-sheet-default, .gest-ev-sheet-default:hover { border-color: #c7d2fe; background: #eef2ff; }
    .gest-ev-sheet-icon { display: inline-flex; padding: 0.35rem; border-radius: 0.4rem; background: #f3f4f6; color: #4b5563; }
    .gest-ev-sheet-default .gest-ev-sheet-icon { background: #e0e7ff; color: var(--gest-accent); }
    .gest-ev-sheet-text { display: flex; flex-direction: column; flex: 1; min-width: 0; }
    .gest-ev-sheet-text strong { display: flex; align-items: center; gap: 0.5rem; font-size: 0.95rem; font-weight: 600; color: #111827; }
    .gest-ev-sheet-text small { font-size: 0.75rem; color: #6b7280; }
    .gest-ev-badge { display: inline-flex; align-items: center; gap: 0.2rem; padding: 0.05rem 0.45rem; border-radius: 999px; background: #e0e7ff; color: var(--gest-accent); font-size: 0.7rem; font-weight: 500; }
    .gest-ev-sheets > button.gest-ev-sheet { width: 100%; text-align: left; }
    .gest-ev-sheet-check { color: var(--gest-accent); flex-shrink: 0; }
    /* "Invia questionario": three dots next to each sheet, with "Descrizione scala". */
    .gest-ev-sheet-row { display: flex; align-items: center; gap: 0.25rem; }
    .gest-ev-sheet-row > .gest-ev-sheet { flex: 1; min-width: 0; text-align: left; }
    .gest-ev-sheet-more { position: relative; flex: none; }
    .gest-ev-sheet-more-btn { display: inline-flex; padding: 0.4rem; border-radius: 0.4rem; color: #6b7280; }
    .gest-ev-sheet-more-btn:hover, .gest-ev-sheet-more-btn[aria-expanded="true"] { background: #f3f4f6; color: #111827; }
    .gest-ev-sheet-menu { position: absolute; right: 0; top: calc(100% + 0.25rem); z-index: 10; min-width: 12rem; padding: 0.25rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #fff; box-shadow: 0 10px 25px #0000001f; }
    .gest-ev-sheet-menu button { display: flex; align-items: center; gap: 0.5rem; width: 100%; padding: 0.5rem 0.6rem; border-radius: 0.35rem; font-size: 0.875rem; color: #374151; text-align: left; }
    .gest-ev-sheet-menu button:hover { background: #f3f4f6; }
    .gest-ev-description-backdrop { z-index: 45; }
    /* Scheda paziente › Allegati. */
    .gest-pat { display: flex; flex-direction: column; gap: 0.75rem; }
    .gest-pat-head h2 { margin: 0; font-size: 1.6rem; font-weight: 700; line-height: 1.2; color: var(--gest-accent, #4f46e5); }
    .gest-pat-head p { margin: 0.15rem 0 0; font-size: 0.8rem; color: #6b7280; }
    .gest-pat-drop { position: relative; display: flex; flex-direction: column; align-items: center; gap: 0.35rem; padding: 1.5rem 1rem 1.75rem; border: 2px dashed #d1d5db; border-radius: 0.5rem; background: #fff; cursor: pointer; text-align: center; transition: border-color 0.15s, background 0.15s; }
    .gest-pat-drop:hover, .gest-pat-drop:focus-within { border-color: var(--gest-accent, #4f46e5); background: #fafaff; }
    .gest-pat-drop-busy { cursor: wait; opacity: 0.75; }
    .gest-pat-input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .gest-pat-cloud { width: 3.25rem; height: 3.25rem; color: #d1d5db; }
    .gest-pat-cta { font-size: 1rem; font-weight: 500; color: var(--gest-accent, #4f46e5); }
    .gest-pat-hint { font-size: 0.75rem; color: #6b7280; }
    .gest-pat-error { margin: 0; font-size: 0.85rem; color: #dc2626; }
    .gest-pat-list { display: flex; flex-direction: column; gap: 0.4rem; }
    .gest-pat-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #fff; }
    .gest-pat-icon { display: inline-grid; place-items: center; flex: none; width: 2.25rem; height: 2.25rem; border-radius: 0.4rem; background: #eef2ff; color: var(--gest-accent, #4f46e5); }
    .gest-pat-icon-pdf { background: #fef2f2; color: #dc2626; }
    .gest-pat-name { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 0.1rem; text-align: left; }
    .gest-pat-name strong { overflow: hidden; font-size: 0.9rem; color: #111827; text-overflow: ellipsis; white-space: nowrap; }
    .gest-pat-name:hover strong { color: var(--gest-accent, #4f46e5); text-decoration: underline; }
    .gest-pat-name small { font-size: 0.75rem; color: #6b7280; }
    .gest-pat-none { font-size: 0.875rem; color: #6b7280; }
    /* Allegati › the files chosen, before "Carica". */
    .gest-pat-staged { padding: 1rem 1rem 1.25rem; border-radius: 0.5rem; background: #fff; box-shadow: 0 1px 3px #0000001a; }
    .gest-pat-staged-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
    .gest-pat-staged-head h3 { margin: 0; font-size: 1rem; font-weight: 700; color: #111827; }
    .gest-pat-staged-head p { margin: 0.35rem 0 0; font-size: 0.875rem; color: #4b5563; }
    .gest-pat-staged-buttons { display: flex; flex: none; gap: 0.5rem; }
    .gest-pat-save { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.9rem; border-radius: 0.375rem; background: var(--gest-accent, #4f46e5); color: #fff; font-size: 0.875rem; font-weight: 500; }
    .gest-pat-save:hover { filter: brightness(0.92); }
    .gest-pat-save:disabled { opacity: 0.6; cursor: wait; }
    .gest-pat-cancel { padding: 0.45rem 0.9rem; border: 1px solid #d1d5db; border-radius: 0.375rem; background: #fff; color: #374151; font-size: 0.875rem; font-weight: 500; }
    .gest-pat-cancel:hover { background: #f9fafb; }
    .gest-pat-staged-list { display: flex; flex-direction: column; gap: 1rem; }
    .gest-pat-staged-item { display: flex; align-items: flex-start; gap: 1rem; }
    .gest-pat-staged-icon { display: flex; flex: none; justify-content: center; width: 7.5rem; color: var(--gest-accent, #4f46e5); }
    .gest-pat-staged-svg { width: 2.75rem; height: 2.75rem; }
    .gest-pat-staged-text { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 0.4rem; }
    .gest-pat-staged-name { width: 100%; padding: 0.4rem 0.5rem; border: 1px solid transparent; border-radius: 0.25rem; background: #f3f4f6; font-size: 1rem; color: #111827; }
    .gest-pat-staged-name:hover { border-color: #e5e7eb; }
    .gest-pat-staged-name:focus { outline: none; border-color: var(--gest-accent, #4f46e5); background: #fff; box-shadow: 0 0 0 1px var(--gest-accent, #4f46e5); }
    .gest-pat-staged-text small { font-size: 0.85rem; color: #9ca3af; }
    .gest-pat-staged-remove { flex: none; margin-top: 0.35rem; padding: 0.2rem; border-radius: 0.25rem; color: #d1d5db; }
    .gest-pat-staged-remove:hover { color: #dc2626; background: #fef2f2; }
    /* Valutazioni: three dots next to each evaluation, with "Cancella valutazione". */
    .gest-ev-item-row { display: flex; align-items: flex-start; gap: 0.25rem; }
    .gest-ev-item-row > .gest-ev-item { flex: 1; min-width: 0; }
    .gest-ev-item-row > .gest-ev-sheet-more { margin-top: 0.35rem; }
    .gest-ev-sheet-menu button.gest-ev-menu-danger { color: #dc2626; }
    .gest-ev-sheet-menu button.gest-ev-menu-danger:hover { background: #fef2f2; }
    /* "Invia questionario" › "Anteprima del messaggio". */
    .gest-ev-chooser-step { display: contents; }
    .gest-ev-message { display: flex; flex-direction: column; gap: 0.4rem; padding: 0.5rem 1.5rem 0.75rem; overflow-y: auto; }
    .gest-ev-message-sheet { display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.4rem; font-size: 0.85rem; font-weight: 600; color: var(--gest-accent); }
    .gest-ev-message label { font-size: 0.85rem; font-weight: 600; color: #374151; }
    .gest-ev-message-field { display: flex; flex-direction: column; gap: 0.4rem; margin-bottom: 0.4rem; }
    .gest-ev-message select { width: 100%; padding: 0.5rem 2rem 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.45rem; font-size: 0.9rem; background-color: #fff; }
    .gest-ev-message select:focus { outline: none; border-color: var(--gest-accent); box-shadow: 0 0 0 2px #c7d2fe; }
    .gest-ev-message input[type="text"] { width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.45rem; font-size: 0.9rem; }
    .gest-ev-message input[type="text"]:focus { outline: none; border-color: var(--gest-accent); box-shadow: 0 0 0 2px #c7d2fe; }
    .gest-ev-message textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.45rem; font-size: 0.9rem; line-height: 1.45; resize: vertical; }
    .gest-ev-message textarea:focus { outline: none; border-color: var(--gest-accent); box-shadow: 0 0 0 2px #c7d2fe; }
    .gest-ev-message-count { align-self: flex-end; font-size: 0.75rem; color: #9ca3af; }
    .gest-ev-message-auto { padding: 0.6rem 0.75rem; border-radius: 0.45rem; background: #f3f4f6; font-size: 0.8rem; color: #4b5563; white-space: pre-line; }
    .gest-ev-message-auto strong { display: block; margin-bottom: 0.2rem; color: #374151; }
    .gest-ev-message-privacy { font-size: 0.75rem; color: #6b7280; }
    .gest-ev-description { display: flex; flex-direction: column; width: 100%; max-width: 42rem; max-height: 88vh; border-radius: 0.6rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-ev-description-body { padding: 1.5rem; overflow-y: auto; }
    /* Violet title band, as the "Descrizione scala" modal of the Scale di valutazione. */
    .gest-ev-description-head { align-items: center; padding: 1.25rem 1.5rem; border-top-left-radius: 0.6rem; border-top-right-radius: 0.6rem; background: var(--gest-accent); }
    .gest-ev-description-head h2 { font-size: 1.25rem; color: #fff; }
    .gest-ev-description-head button { color: #fff; }
    .gest-ev-chooser-buttons { display: flex; justify-content: flex-end; gap: 0.5rem; padding: 0.7rem 1.5rem 1rem; }
    .gest-ev-chooser-buttons .gest-hours-btn, .gest-ev-chooser-buttons .gest-hours-btn-light { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.55rem 1.2rem; }
    .gest-ev-chooser-buttons .gest-hours-btn:disabled { opacity: 0.5; cursor: default; }
    .gest-ev-chooser-buttons .gest-ev-btn-whatsapp { background: #16a34a; }
    .gest-ev-chooser-buttons .gest-ev-btn-whatsapp img { width: 18px; height: 18px; }
    .gest-ev-chooser-note { margin: 0 1.5rem; padding: 0.55rem 0.75rem; border-radius: 0.4rem; background: #fffbeb; color: #92400e; font-size: 0.8rem; }
    .gest-ev-chooser-foot { display: flex; justify-content: space-between; align-items: center; padding: 0.7rem 1.5rem; border-top: 1px solid #e5e7eb; font-size: 0.85rem; color: #4b5563; }
    .gest-ev-pager { display: flex; gap: 0.4rem; }
    .gest-ev-pager button { display: inline-flex; padding: 0.4rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; color: #111827; }
    .gest-ev-pager button:disabled { color: #d1d5db; cursor: default; }
    @media (max-width: 64rem) { .gest-ev { grid-template-columns: 1fr; } }
    /* "Diario trattamenti" tab of the patient page */
    .gest-dy { max-width: 46rem; margin: 0 auto; width: 100%; }
    .gest-dy-card { padding: 1rem 1.1rem 1.1rem; border-radius: 0.75rem; background: #fff; box-shadow: 0 1px 3px #0000001a; }
    .gest-dy-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.8rem; }
    .gest-dy-head h2 { font-size: 1.15rem; font-weight: 700; color: #111827; }
    .gest-dy-new { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.55rem; border: 1px solid var(--gest-accent); border-radius: 0.4rem; color: var(--gest-accent); font-size: 0.85rem; font-weight: 600; }
    .gest-dy-new:hover { background: #eef2ff; }
    .gest-dy-new:disabled { opacity: 0.5; cursor: default; }
    .gest-dy-new .gest-icon { width: 16px; height: 16px; }
    .gest-dy-empty { display: flex; flex-direction: column; align-items: center; gap: 0.35rem; padding: 2rem 1rem; border: 1px dashed #d1d5db; border-radius: 0.5rem; background: #f9fafb; text-align: center; }
    .gest-dy-empty strong { font-size: 0.9rem; color: #111827; }
    .gest-dy-empty p { margin-bottom: 0.5rem; font-size: 0.75rem; color: #6b7280; }
    .gest-dy-timeline { position: relative; display: flex; flex-direction: column; gap: 1rem; padding-left: 1.6rem; }
    .gest-dy-timeline::before { content: ""; position: absolute; left: 0.3rem; top: 0.9rem; bottom: 0.4rem; width: 1px; background: #c7d2fe; }
    .gest-dy-item { position: relative; }
    .gest-dy-item::before { content: ""; position: absolute; left: -1.6rem; top: 0.85rem; width: 0.65rem; height: 0.65rem; border: 2px solid #fff; border-radius: 999px; background: #111827; box-shadow: 0 0 0 1px #9ca3af; }
    .gest-dy-note { padding: 0.8rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; }
    .gest-dy-note-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 0.5rem; }
    .gest-dy-note-head h3 { display: flex; align-items: center; gap: 0.45rem; font-size: 1rem; font-weight: 700; color: #111827; }
    .gest-dy-number { padding: 0.05rem 0.4rem; border-radius: 999px; background: #f3f4f6; font-size: 0.7rem; font-weight: 600; color: #4b5563; }
    .gest-dy-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.3rem; font-size: 0.75rem; color: #6b7280; }
    .gest-dy-avatar { display: inline-flex; align-items: center; justify-content: center; width: 1.15rem; height: 1.15rem; border-radius: 999px; background: #65a30d; color: #fff; font-size: 0.55rem; font-weight: 700; }
    .gest-dy-actions { position: relative; display: flex; gap: 0.35rem; }
    .gest-dy-btn { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.55rem; border: 1px solid #e5e7eb; border-radius: 0.35rem; background: #fff; font-size: 0.75rem; font-weight: 600; color: #111827; }
    .gest-dy-btn:hover { background: #f9fafb; }
    .gest-dy-btn-icon { padding: 0.3rem; }
    .gest-dy-btn .gest-icon { width: 16px; height: 16px; color: #4b5563; }
    .gest-dy-menu { position: absolute; top: calc(100% + 0.3rem); right: 0; z-index: 20; min-width: 12rem; padding: 0.3rem 0; border-radius: 0.4rem; background: #fff; box-shadow: 0 10px 25px #00000029; }
    .gest-dy-menu button { display: flex; align-items: center; gap: 0.75rem; width: 100%; padding: 0.55rem 1rem; font-size: 0.85rem; color: #111827; }
    .gest-dy-menu button:hover:not(:disabled) { background: #f3f4f6; }
    .gest-dy-menu button:disabled { opacity: 0.45; cursor: not-allowed; }
    .gest-dy-menu .gest-icon { width: 20px; height: 20px; color: #374151; }
    .gest-dy-body { font-size: 1rem; line-height: 1.35; color: #374151; overflow-wrap: anywhere; }
    .gest-dy-body h1 { font-size: 1.5rem; font-weight: 700; margin: 0.4rem 0; }
    .gest-dy-body h2 { font-size: 1.25rem; font-weight: 700; margin: 0.35rem 0; }
    .gest-dy-body h3 { font-size: 1.1rem; font-weight: 600; margin: 0.3rem 0; }
    .gest-dy-body ul { list-style: disc; padding-left: 1.5rem; }
    .gest-dy-body ol { list-style: decimal; padding-left: 1.5rem; }
    .gest-dy-body a { color: var(--gest-accent); text-decoration: underline; }
    .gest-dy-body blockquote { margin-left: 2rem; }
    /* Sections of a treatment: a colored bar and icon each (as in the editor). */
    [data-section="reasoning_hypothesis"] { --gest-section: #7c3aed; }
    [data-section="body"] { --gest-section: #2563eb; }
    [data-section="reasoning_response"] { --gest-section: #0d9488; }
    [data-section="home_exercises"] { --gest-section: #d97706; }
    [data-section="reasoning_next"] { --gest-section: #9333ea; }
    .gest-dy-fields { display: flex; flex-direction: column; gap: 0.6rem; }
    .gest-dy-field { padding: 0.6rem 0.9rem 0.7rem; border-left: 3px solid var(--gest-section); border-radius: 0.4rem; background: #f9fafb; }
    .gest-dy-field h4 { display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.2rem; font-size: 0.95rem; font-weight: 700; color: #111827; }
    .gest-dy-field h4 .gest-icon, .gest-dy-section-label .gest-icon { width: 18px; height: 18px; flex-shrink: 0; color: var(--gest-section); }
    .gest-dy-field .gest-dy-body { padding-left: 1.6rem; font-size: 0.95rem; }
    .gest-dy-sections { display: flex; flex-direction: column; }
    .gest-dy-section { border-left: 3px solid var(--gest-section); }
    .gest-dy-section + .gest-dy-section { border-top: 1px solid #e5e7eb; }
    .gest-dy-section-label { display: flex; align-items: baseline; flex-wrap: wrap; gap: 0.45rem; padding: 0.6rem 0.9rem 0; font-size: 0.95rem; font-weight: 700; color: #111827; }
    .gest-dy-section-label .gest-icon { align-self: center; }
    .gest-dy-section-label small { font-size: 0.75rem; font-weight: 400; color: #9ca3af; }
    .gest-dy-sections .gest-dy-area { padding-left: 2.5rem; }
    .gest-dy-sections .gest-dy-area { min-height: 4.5rem; padding-top: 0.35rem; }
    .gest-dy-sections [data-note-field="body"] { min-height: 9rem; }
    .gest-dy-editor { padding: 0.6rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; background: #f9fafb; }
    .gest-dy-timeline + .gest-dy-editor, .gest-dy-editor + .gest-dy-timeline { margin-top: 1rem; }
    .gest-dy-editor-head { display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem; }
    .gest-dy-editor-title { display: inline-flex; align-items: center; gap: 0.3rem; font-weight: 700; color: #111827; }
    .gest-dy-editor-title .gest-icon-xs { color: var(--gest-accent); }
    .gest-dy-date { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.2rem 0.5rem; border: 1px solid #d1d5db; border-radius: 0.35rem; background: #fff; color: #6b7280; }
    /* Generali: "Chiedi dati al paziente" right next to "Aggiorna dati paziente" (the row spreads its buttons). */
    .gest-patient-data-btn { margin-inline-start: auto; }
    .gest-dy-send-options { display: flex; flex-direction: column; gap: 0.5rem; margin: 0.75rem 0; }
    .gest-dy-send-options button { display: flex; align-items: center; gap: 0.75rem; padding: 0.7rem 0.8rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #fff; text-align: left; color: #111827; }
    .gest-dy-send-options button:hover:not(:disabled) { border-color: var(--gest-accent); background: #f5f3ff; }
    .gest-dy-send-options button:disabled { opacity: 0.5; cursor: not-allowed; }
    .gest-dy-confirm.gest-dy-send { width: min(38rem, calc(100vw - 2rem)); max-width: none; text-align: left; }
    .gest-dy-send .gest-dy-confirm-buttons { justify-content: flex-end; }
    .gest-dy-send-loading { display: flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; color: #4b5563; }
    .gest-dy-send-message { display: flex; flex-direction: column; gap: 0.6rem; margin: 0.5rem 0 0.75rem; }
    .gest-dy-send-message > p { margin: 0; font-size: 0.85rem; color: #4b5563; overflow-wrap: anywhere; }
    .gest-dy-send-field { display: flex; flex-direction: column; gap: 0.3rem; font-size: 0.85rem; font-weight: 600; color: #374151; }
    .gest-dy-send-field input, .gest-dy-send-field textarea { width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.45rem; font-size: 0.9rem; font-weight: 400; line-height: 1.45; color: #111827; }
    .gest-dy-send-field textarea { resize: vertical; max-height: 55vh; }
    .gest-dy-send-field input:focus, .gest-dy-send-field textarea:focus { outline: none; border-color: var(--gest-accent); box-shadow: 0 0 0 2px #c7d2fe; }
    .gest-dy-send-count { align-self: flex-end; font-size: 0.75rem; color: #6b7280; }
    .gest-dy-send-over { color: #b91c1c; font-weight: 600; }
    .gest-dy-send-btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.5rem 1rem; border-radius: 0.45rem; background: var(--gest-accent); color: #fff; font-size: 0.875rem; font-weight: 600; }
    .gest-dy-send-btn-whatsapp { background: #16a34a; }
    .gest-dy-send-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .gest-dy-send-options .gest-icon { flex: none; width: 1.25rem; height: 1.25rem; color: var(--gest-accent); }
    .gest-dy-send-options img { flex: none; }
    .gest-dy-send-options span { display: flex; flex-direction: column; }
    .gest-dy-send-options small { font-size: 0.8rem; color: #6b7280; overflow-wrap: anywhere; }
    .gest-dy-date { position: relative; }
    .gest-dy-date input { width: 6.2rem; border: 0; padding: 0; font-size: 0.85rem; color: #111827; background: transparent; }
    .gest-dy-date-icon { display: inline-flex; padding: 0; color: #6b7280; }
    .gest-dy-date-icon:hover { color: var(--gest-accent); }
    /* The calendar of the browser, opened by the icon: invisible, under the field. */
    .gest-dy-date .gest-dy-date-picker { position: absolute; left: 0; bottom: 0; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .gest-dy-date input:focus { outline: none; box-shadow: none; }
    .gest-dy-editor-buttons { display: flex; align-items: center; gap: 0.75rem; margin-left: auto; }
    .gest-dy-cancel { font-size: 0.85rem; font-weight: 600; color: #374151; }
    .gest-dy-error { font-size: 0.75rem; color: #b91c1c; }
    .gest-dy-frame { overflow: visible; border: 1px solid #d1d5db; border-radius: 0.4rem; background: #fff; }
    /* Sticky: stays at the top of the window while writing a long treatment. */
    .gest-dy-toolbar { position: sticky; top: 0; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; border-bottom: 1px solid #e5e7eb; border-radius: 0.4rem 0.4rem 0 0; background: #fff; }
    .gest-dy-toolbar.gest-dy-stuck { border-radius: 0; box-shadow: 0 2px 6px #0000001f; }
    .gest-dy-group { display: flex; align-items: center; gap: 0; padding: 0.25rem 0.1rem; border-right: 1px solid #e5e7eb; }
    .gest-dy-group:last-child { border-right: 0; }
    .gest-dy-toolbar button { display: inline-flex; align-items: center; justify-content: center; gap: 0.1rem; min-width: 1.6rem; height: 1.8rem; padding: 0 0.2rem; border-radius: 0.3rem; color: #374151; font-size: 0.95rem; }
    .gest-dy-toolbar button:hover, .gest-dy-toolbar .gest-dy-on { background: #eef2ff; color: var(--gest-accent); }
    .gest-dy-toolbar .gest-icon { width: 16px; height: 16px; }
    .gest-dy-toolbar .gest-icon-xs { width: 12px; height: 12px; color: #6b7280; }
    .gest-dy-toolbar select { height: 1.8rem; padding: 0 1.3rem 0 0.35rem; background-position: right 0.2rem center; border: 0; background-color: transparent; font-size: 0.85rem; color: #374151; }
    .gest-dy-toolbar select:focus { box-shadow: none; outline: 1px solid #c7d2fe; }
    .gest-dy-toolbar select:not(.gest-dy-size) { width: 7.6rem; }
    .gest-dy-toolbar .gest-dy-size { width: 5rem; }
    .gest-dy-letter { font-weight: 700; text-decoration: underline 2px; }
    .gest-dy-clear { text-decoration: none; font-style: italic; }
    .gest-dy-clear sub { font-size: 0.6rem; }
    .gest-dy-pop { position: relative; }
    .gest-dy-popmenu { position: absolute; top: calc(100% + 0.25rem); left: 0; z-index: 30; display: flex; flex-direction: column; min-width: 7rem; padding: 0.25rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; background: #fff; box-shadow: 0 10px 25px #0000001f; }
    .gest-dy-popmenu button { justify-content: flex-start; width: 100%; font-size: 0.8rem; }
    .gest-dy-swatches { flex-direction: row; flex-wrap: wrap; gap: 0.3rem; width: 9.5rem; min-width: 0; }
    .gest-dy-swatches button { width: 1.5rem; min-width: 1.5rem; height: 1.5rem; border: 1px solid #0000001a; }
    .gest-dy-swatches .gest-dy-nocolor { background: #fff; color: #6b7280; }
    .gest-dy-area { min-height: 13rem; padding: 0.75rem 0.9rem; outline: none; }
    .gest-dy-confirm { width: 100%; max-width: 28rem; padding: 1.4rem 1.5rem 1.2rem; border-radius: 0.4rem; background: #fff; text-align: center; box-shadow: 0 20px 40px #0000004d; }
    .gest-dy-confirm h2 { margin-bottom: 0.5rem; font-size: 1.2rem; font-weight: 700; color: var(--gest-accent); }
    .gest-dy-confirm p { margin-bottom: 1rem; color: #111827; }
    .gest-dy-confirm-buttons { display: flex; justify-content: center; gap: 0.5rem; }
    .gest-dy-confirm-buttons button { padding: 0.45rem 0.6rem; border-radius: 0.3rem; font-weight: 500; letter-spacing: 0.03em; }
    .gest-dy-confirm-cancel { color: #111827; }
    .gest-dy-confirm-cancel:hover { background: #f3f4f6; }
    .gest-dy-confirm-ok { background: var(--gest-accent); color: #fff; }
    .gest-dy-modal { width: 100%; max-width: 38rem; overflow: hidden; border-radius: 0.4rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-dy-modal-dark { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 1.2rem; background: #1f2937; color: #fff; }
    .gest-dy-modal-dark small { display: block; font-size: 0.65rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #d1d5db; }
    .gest-dy-modal-dark h2 { font-size: 1.05rem; font-weight: 700; }
    .gest-dy-modal-dark button { color: #fff; }
    .gest-dy-modal-empty { padding: 2rem 1rem; border-bottom: 1px solid #e5e7eb; text-align: center; font-size: 0.85rem; color: #4b5563; }
    .gest-dy-modal-foot { display: flex; justify-content: flex-end; padding: 0.8rem 1rem; }
    .gest-dy-modal-foot button { padding: 0.4rem 0.75rem; border-radius: 0.3rem; color: var(--gest-accent); font-size: 0.85rem; font-weight: 500; box-shadow: 0 1px 3px #0000001a; }
    .gest-dy-share { width: 100%; max-width: 42rem; overflow: hidden; border-radius: 0.5rem; background: #fff; box-shadow: 0 20px 40px #0000004d; }
    .gest-dy-share-head { display: flex; justify-content: space-between; align-items: flex-start; padding: 1rem 1.2rem 0.8rem; border-bottom: 1px solid #e5e7eb; }
    .gest-dy-share-head small { font-size: 0.65rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--gest-accent); }
    .gest-dy-share-head h2 { font-size: 1.05rem; font-weight: 700; color: #111827; }
    .gest-dy-share-head h2 span { margin-left: 0.3rem; font-size: 0.75rem; font-weight: 400; color: #6b7280; }
    .gest-dy-share-head p { font-size: 0.75rem; color: #6b7280; }
    .gest-dy-share-head button { color: #6b7280; }
    .gest-dy-share-head .gest-icon { width: 22px; height: 22px; }
    .gest-dy-share-body { display: grid; grid-template-columns: 10.5rem 1fr; min-height: 9.5rem; }
    .gest-dy-share-body nav { display: flex; flex-direction: column; gap: 0.25rem; padding: 0.75rem 0.6rem; border-right: 1px solid #e5e7eb; }
    .gest-dy-share-body nav button { display: flex; align-items: center; gap: 0.6rem; padding: 0.4rem 0.6rem; border: 2px solid transparent; border-radius: 0.4rem; font-size: 0.85rem; color: #374151; text-align: left; }
    .gest-dy-share-body nav button:hover { background: #f9fafb; }
    .gest-dy-share-body nav .gest-icon { width: 16px; height: 16px; color: #4b5563; }
    .gest-dy-share-body nav .gest-dy-share-on { border-color: var(--gest-accent); background: #ede9fe; color: var(--gest-accent); }
    .gest-dy-share-body nav .gest-dy-share-on .gest-icon { color: var(--gest-accent); }
    .gest-dy-share-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.6rem; padding: 1.5rem; text-align: center; font-size: 0.8rem; color: #4b5563; }
    .gest-dy-share-empty span { display: inline-flex; padding: 0.55rem; border-radius: 0.5rem; background: #f3f4f6; color: #6b7280; }
    .gest-dy-share-empty .gest-icon { width: 20px; height: 20px; }
    /* "Fatture" tab of the patient page */
    .gest-patient-invoices { display: flex; flex-direction: column; align-items: center; gap: 1rem; max-width: 58rem; margin: 0 auto; padding: 1.75rem 1.5rem 2rem; border-radius: 0.4rem; background: #fff; box-shadow: 0 1px 3px #0000001a; text-align: center; }
    .gest-patient-invoices h3 { font-size: 1.3rem; font-weight: 700; color: #111827; }
    .gest-patient-invoices-lead { margin-top: -0.6rem; font-size: 1.05rem; color: #374151; }
    .gest-patient-invoices-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; text-align: left; }
    .gest-patient-invoices-table th { padding: 0.55rem 0.75rem; background: #1f2937; color: #fff; font-weight: 600; }
    .gest-patient-invoices-table td { padding: 0.6rem 0.75rem; border-bottom: 1px solid #e5e7eb; color: #374151; }
    .gest-patient-invoices-table .gest-num { text-align: right; }
    .gest-patient-invoices-table .gest-strong { font-weight: 600; color: #111827; }
    .gest-patient-invoices-type { padding: 0.1rem 0.5rem; border-radius: 0.3rem; background: #f3f4f6; font-size: 0.75rem; }
    .gest-patient-invoices-state { padding: 0.1rem 0.5rem; border-radius: 0.3rem; background: #fee2e2; color: #b91c1c; font-size: 0.75rem; font-weight: 600; }
    .gest-patient-invoices-state.gest-ok { background: #dcfce7; color: #15803d; }
    .gest-patient-invoices .gest-link { color: var(--gest-accent); font-weight: 600; }
    .gest-sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .gest-patient-tabs { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .gest-patient-tab { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.5rem 1rem; border-radius: 0.4rem; background: #e5e7eb; color: #374151; font-size: 0.875rem; font-weight: 500; }
    .gest-patient-tab:hover { background: #d1d5db; }
    .gest-patient-tab .gest-icon { width: 1rem; height: 1rem; }
    .gest-patient-tab-active, .gest-patient-tab-active:hover { background: var(--gest-accent); color: #fff; font-weight: 600; }

    /* Patient page > Consensi */
    .gest-pc { max-width: 58rem; width: 100%; margin: 0 auto; display: flex; flex-direction: column; gap: 1rem; }
    .gest-pc-alert { display: flex; gap: 0.75rem; align-items: flex-start; padding: 0.85rem 1rem; border: 1px solid #fde68a; background: #fefce8; border-radius: 0.5rem; color: #92400e; font-size: 0.8rem; }
    .gest-pc-alert-icon { width: 1.25rem; height: 1.25rem; color: #d97706; flex: none; margin-top: 0.1rem; }
    .gest-pc-alert-title { font-weight: 600; font-size: 0.875rem; }
    .gest-pc-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: -0.5rem; }
    .gest-pc-head h2 { font-size: 1.05rem; font-weight: 700; color: #111827; }
    .gest-pc-menu { display: inline-flex; padding: 0.2rem; border-radius: 0.3rem; background: #fff; color: var(--gest-accent); box-shadow: 0 1px 2px #0000001a; }
    .gest-pc-none { background: #fff; border-radius: 0.5rem; padding: 1.5rem; text-align: center; color: #6b7280; font-size: 0.875rem; }
    .gest-pc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(16rem, 1fr)); gap: 0.75rem; }
    .gest-pc-card { background: #fff; border-radius: 0.4rem; box-shadow: 0 1px 3px #0000001a; border-top: 4px solid #9ca3af; padding: 0.85rem 0.9rem; display: flex; flex-direction: column; gap: 0.55rem; }
    .gest-pc-card-missing { border-top-color: #ef4444; }
    .gest-pc-card-granted { border-top-color: #22c55e; }
    .gest-pc-card-top { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .gest-pc-name { display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600; font-size: 0.875rem; color: #111827; text-align: left; }
    .gest-pc-info { width: 1rem; height: 1rem; color: #111827; flex: none; }
    .gest-pc-check { width: 1rem; height: 1rem; border-radius: 0.2rem; border-color: #6b7280; cursor: pointer; color: #22c55e; }
    .gest-pc-badges { display: flex; flex-wrap: wrap; gap: 0.35rem; }
    .gest-pc-badge { font-size: 0.68rem; font-weight: 500; padding: 0.1rem 0.5rem; border-radius: 999px; border: 1px solid #d1d5db; color: #6b7280; }
    .gest-pc-badge-required { border-color: #fca5a5; background: #fef2f2; color: #dc2626; font-weight: 600; }
    .gest-pc-badge-granted { border-color: #86efac; background: #f0fdf4; color: #16a34a; font-weight: 600; }
    .gest-pc-badge-revoked { border-color: #a5b4fc; background: #eef2ff; color: #4f46e5; }
    .gest-pc-dates { font-size: 0.7rem; color: #9ca3af; }
    /* Scheda paziente > Genera modulistica: "Genera o firma un modulo". */
    .gest-fp-search { display: flex; align-items: center; gap: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.5rem 0.75rem; color: #9ca3af; }
    .gest-fp-search:focus-within { border-color: var(--gest-accent, #4f46e5); box-shadow: 0 0 0 1px var(--gest-accent, #4f46e5); }
    .gest-fp-search input { flex: 1; border: 0; outline: 0; padding: 0; font-size: 0.95rem; color: #111827; background: transparent; box-shadow: none; }
    .gest-fp-list { margin-top: 0.75rem; }
    .gest-fp-group { margin: 0.9rem 0 0.35rem; font-size: 0.75rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; color: #6b7280; }
    .gest-fp-row { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.55rem 0; }
    .gest-fp-row-off { color: #9ca3af; }
    .gest-fp-check { display: flex; align-items: center; gap: 0.75rem; flex: 1; min-width: 0; font-size: 0.95rem; color: inherit; cursor: pointer; }
    .gest-fp-check input { width: 1.1rem; height: 1.1rem; border-radius: 0.25rem; accent-color: var(--gest-accent, #4f46e5); flex: none; }
    .gest-fp-check em { font-size: 0.8rem; }
    .gest-fp-eye { flex: none; color: #6b7280; }
    .gest-fp-eye:hover { color: var(--gest-accent, #4f46e5); }
    .gest-fp-eye .gest-icon { width: 1.35rem; height: 1.35rem; }
    .gest-fp-empty { padding: 1rem 0; color: #6b7280; font-size: 0.9rem; }
    .gest-fp-pages { display: flex; justify-content: space-between; align-items: center; margin: 0.75rem -1.5rem 0; padding: 0.9rem 1.5rem; border-top: 1px solid #e5e7eb; font-size: 0.9rem; color: #374151; }
    .gest-fp-pages button { color: #374151; }
    .gest-fp-pages button:disabled { color: #9ca3af; cursor: default; }
    .gest-fp-foot { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin: 0 -1.5rem -1.5rem; padding: 1rem 1.5rem; border-top: 1px solid #e5e7eb; font-size: 0.9rem; color: #374151; }
    .gest-fp-buttons { display: flex; gap: 0.5rem; }
    /* Consensi > Documenti firmati (firma elettronica semplice). */
    .gest-pc-signed { background: #fff; border-radius: 0.5rem; box-shadow: 0 1px 3px #0000001a; padding: 1rem 1.25rem; }
    .gest-pc-signed-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 0.5rem; }
    .gest-pc-signed-head h3 { font-size: 1rem; font-weight: 600; color: #111827; }
    .gest-pc-signed-list { display: flex; flex-direction: column; }
    .gest-pc-signed-row { display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 0; border-top: 1px solid #f3f4f6; }
    .gest-pc-signed-icon { width: 1.5rem; height: 1.5rem; flex: none; color: #16a34a; }
    .gest-pc-signed-text { flex: 1; min-width: 0; }
    .gest-pc-signed-name { font-size: 0.9rem; font-weight: 500; color: #111827; }
    .gest-pc-signed-meta { font-size: 0.8rem; color: #6b7280; }
    .gest-pc-signed-download { display: inline-flex; align-items: center; gap: 0.3rem; flex: none; font-size: 0.85rem; font-weight: 500; color: var(--gest-accent, #4f46e5); }
    .gest-pc-signed-download:hover { text-decoration: underline; }
    .gest-pc-signed-row .gest-pc-signed-download + .gest-pc-signed-download { margin-left: 0.75rem; }
    .gest-pc-signed-buttons, .gest-pc-sign-buttons { display: flex; flex-wrap: wrap; gap: 0.5rem; justify-content: center; }
    .gest-pc-pending { border-left: 4px solid #f59e0b; }
    .gest-pc-pending-icon { color: #f59e0b; }
    .gest-pc-signed-cancel { flex: none; font-size: 0.85rem; font-weight: 500; color: #dc2626; }
    .gest-pc-signed-cancel:hover { text-decoration: underline; }
    /* Firma documenti: the text to read and the box to sign in. */
    /* Each document in its own scrolling box, with its title above. */
    .gest-sign-text { font-size: 0.9rem; line-height: 1.5; color: #111827; }
    .gest-sign-doc + .gest-sign-doc { margin-top: 1.25rem; }
    .gest-sign-doc-body { max-height: 40vh; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem 1.25rem; background: #fafafa; }
    .gest-sign-doc-title { font-size: 1rem; font-weight: 600; margin-bottom: 0.5rem; }
    .gest-sign-doc-body p, .gest-sign-doc-body ul, .gest-sign-doc-body ol { margin-bottom: 0.6rem; }
    .gest-sign-doc-body ul { list-style: disc; padding-left: 1.25rem; }
    .gest-sign-doc-body ol { list-style: decimal; padding-left: 1.25rem; }
    .gest-sign-doc-body h1, .gest-sign-doc-body h2, .gest-sign-doc-body h3 { font-weight: 600; margin-bottom: 0.5rem; }
    .gest-sign-text-empty { color: #6b7280; }
    .gest-sign-pad-box { position: relative; border: 2px dashed #c7d2fe; border-radius: 0.75rem; background: #fff; }
    .gest-sign-pad-canvas { display: block; width: 100%; height: auto; aspect-ratio: 3 / 1; touch-action: none; cursor: crosshair; position: relative; z-index: 1; }
    .gest-sign-pad-line { position: absolute; left: 8%; right: 8%; bottom: 24%; border-bottom: 1px solid #9ca3af; pointer-events: none; }
    .gest-sign-pad-hint { position: absolute; left: 0; right: 0; top: 40%; text-align: center; color: #9ca3af; font-size: 0.95rem; pointer-events: none; }
    .gest-sign-pad-tools { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 0.5rem; font-size: 0.8rem; color: #6b7280; }
    .gest-sign-pad-clear { flex: none; font-weight: 500; color: #dc2626; }
    .gest-pc-sign { background: #fff; border-radius: 0.5rem; box-shadow: 0 1px 3px #0000001a; padding: 2rem 1rem; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 0.35rem; }
    .gest-pc-sign h3 { font-size: 1.35rem; font-weight: 700; color: #111827; }
    .gest-pc-sign h3, .gest-pc-signed-head h3 { display: inline-flex; align-items: center; gap: 0.35rem; }
    .gest-pc-sign-info { display: inline-flex; color: var(--gest-accent, #4f46e5); }
    .gest-pc-sign-info .gest-icon { width: 1.15rem; height: 1.15rem; }
    .gest-pc-sign-lead { font-size: 1.05rem; color: #1f2937; }
    .gest-pc-sign-sub { font-size: 0.85rem; color: #374151; }
    .gest-pc-sign-art { width: 13rem; margin: 1.25rem 0 1.5rem; }
    .gest-consent-details { font-size: 0.875rem; color: #374151; line-height: 1.55; }

    /* Modulistica > Impostazioni consensi */
    .gest-consents { max-width: 68rem; margin-inline: auto; width: 100%; }
    .gest-consents .fi-ta-header { padding-inline: 0; background: transparent; }
    .gest-consents .fi-ta-ctn { background: transparent; box-shadow: none; --tw-ring-shadow: 0 0 #0000; }
    .gest-consents .fi-ta-content { background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; overflow: hidden; }
    .gest-consent-modal .gest-consent-box > .fi-section { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.75rem; }
    .gest-consent-modal .gest-consent-box > .fi-section > .fi-section-header { padding: 0.9rem 1rem 0.4rem; }
    .gest-consent-modal .gest-consent-box > .fi-section > .fi-section-header .fi-section-header-heading { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #111827; }
    .gest-consent-modal .gest-consent-box > .fi-section.fi-collapsed > .fi-section-header { padding-bottom: 0.9rem; }
    .gest-consent-modal .gest-consent-box > .fi-section > .fi-section-content-ctn > .fi-section-content { padding: 0.4rem 1rem 1rem; }
    .gest-consent-modal .gest-consent-toggles .fi-section-content .fi-sc { gap: 0.75rem; }
    .gest-consent-modal .gest-consent-toggles .fi-section-content > .fi-sc > * + * { border-top: 1px solid #e5e7eb; padding-top: 0.75rem; }
    .gest-consent-modal .gest-consent-toggles .fi-fo-field .fi-sc-text { font-size: 0.75rem; color: #9ca3af; }
    .gest-consent-modal .gest-consent-toggles .fi-fo-field-content-col { row-gap: 0.1rem; }
    .gest-consent-modal .gest-consent-toggles .fi-fo-field-label { flex-direction: row-reverse; justify-content: space-between; width: 100%; }
    .gest-consent-modal .fi-modal-footer-actions { display: grid; grid-template-columns: 1fr 1fr; }
    .gest-consent-modal .fi-modal-footer-actions > :first-child { order: 2; }

    /* Modulistica: "Anteprima" and "Genera modulistica" modals, white header */
    .fi-modal-window.gest-preview-modal > .fi-modal-header,
    .fi-modal-window.gest-generate-modal > .fi-modal-header { background: #fff; border-bottom: 1px solid #e5e7eb; }
    .fi-modal-window.gest-preview-modal > .fi-modal-header .fi-modal-heading,
    .fi-modal-window.gest-generate-modal > .fi-modal-header .fi-modal-heading { color: #111827; font-size: 1.3rem; }
    .fi-modal-window.gest-preview-modal > .fi-modal-header .fi-modal-description,
    .fi-modal-window.gest-generate-modal > .fi-modal-header .fi-modal-description { color: #6b7280; }
    .fi-modal-window.gest-preview-modal > .fi-modal-header .fi-modal-close-btn,
    .fi-modal-window.gest-preview-modal > .fi-modal-header .fi-modal-close-btn .fi-icon,
    .fi-modal-window.gest-generate-modal > .fi-modal-header .fi-modal-close-btn,
    .fi-modal-window.gest-generate-modal > .fi-modal-header .fi-modal-close-btn .fi-icon { color: #4b5563; }
    .gest-modal-eyebrow { display: block; margin-bottom: 0.2rem; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--gest-accent); }
    .gest-preview-eyebrow { display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.6rem; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #6b7280; }
    .gest-preview-source { padding: 0.2rem 0.6rem; border-radius: 999px; background: #ede9fe; color: var(--gest-accent); font-weight: 600; letter-spacing: normal; text-transform: none; }
    .gest-preview-modal > .fi-modal-header { position: relative; }
    .gest-preview-modal > .fi-modal-header + .fi-modal-content { padding: 0; background: #f3f4f6; }
    .gest-preview-frame iframe { display: block; width: 100%; height: 68vh; border: 0; }
    .gest-preview-modal .fi-modal-footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #e5e7eb; }
    .gest-preview-modal .fi-modal-footer::before { content: "Il paziente e il firmatario si scelgono al passo successivo."; font-size: 0.875rem; color: #6b7280; }
    .gest-preview-modal-patient .fi-modal-footer::before { content: "Compilato con i dati del paziente. Se ha un rappresentante legale, il firmatario si sceglie al passo successivo."; }
    .gest-preview-modal .fi-modal-footer-actions { flex-direction: row; }
    .gest-preview-modal .fi-modal-footer-actions > :last-child { order: 2; }
    .gest-generate-modal .gest-signers > .fi-section { padding: 0; }
    .gest-generate-modal .gest-signers > .fi-section > .fi-section-header { padding: 0 0 0.5rem; }
    .gest-generate-modal .gest-signers > .fi-section > .fi-section-header .fi-section-header-heading { font-size: 0.875rem; font-weight: 500; color: #111827; text-transform: none; letter-spacing: normal; }
    .gest-generate-modal .gest-signers > .fi-section > .fi-section-content-ctn { background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 0.6rem; }
    .gest-generate-modal .gest-signers > .fi-section > .fi-section-content-ctn > .fi-section-content { padding: 1rem; }
    .gest-generate-docs-head { padding-top: 1rem; border-top: 1px solid #e5e7eb; align-items: center; }
    .gest-generate-blank { justify-self: end; }
    .gest-generate-docs { display: flex; flex-direction: column; gap: 0.5rem; }
    .gest-generate-docs li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.8rem 1rem; border: 1px solid #e5e7eb; border-radius: 0.6rem; font-weight: 600; font-size: 0.925rem; color: #111827; }
    .gest-generate-docs a { color: #9ca3af; }
    .gest-generate-docs a:hover { color: var(--gest-accent); }
    .gest-generate-docs-eye { width: 1.25rem; height: 1.25rem; }
    .gest-generate-modal .fi-modal-footer { border-top: 1px solid #e5e7eb; }
    .gest-generate-modal .fi-modal-footer-actions { justify-content: flex-start; flex-direction: row-reverse; }
    .gest-generate-modal .fi-modal-footer-actions .fi-btn:not(.fi-color-primary) { border: 0; box-shadow: none; background: transparent; }
    .gest-forms .fi-ta-ctn .fi-pagination, .gest-accounting .fi-ta-ctn .fi-pagination { display: none; }
    .gest-table-footer { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding: 0.6rem 0.5rem; border-top: 1px solid #e5e7eb; font-size: 0.875rem; color: #374151; }
    .gest-per-page { display: inline-flex; align-items: center; gap: 0.6rem; }
    .gest-per-page select { border: 0; background-color: transparent; font-size: 0.95rem; padding: 0.15rem 1.6rem 0.15rem 0.3rem; box-shadow: none; cursor: pointer; }
    .gest-pager { display: inline-flex; align-items: center; gap: 0.1rem; }
    .gest-pager button { min-width: 1.6rem; padding: 0.2rem 0.45rem; border-radius: 0.2rem; color: #4b5563; }
    .gest-pager button:hover:not(:disabled) { background: #f3f4f6; }
    .gest-pager button:disabled { color: #9ca3af; cursor: default; }
    .gest-pager .gest-pager-active, .gest-pager .gest-pager-active:hover:not(:disabled) { background: #5b8def; color: #fff; }
    .gest-underline-tabs { display: flex; gap: 1.75rem; border-bottom: 1px solid #e5e7eb; }
    .gest-underline-tab { padding: 0.6rem 0.25rem; margin-bottom: -1px; border-bottom: 2px solid transparent; color: #6b7280; font-weight: 600; font-size: 0.95rem; }
    .gest-underline-tab:hover { color: #374151; }
    .gest-underline-tab-active, .gest-underline-tab-active:hover { color: var(--gest-accent); border-bottom-color: var(--gest-accent); }
    .gest-tab-count { margin-left: 0.35rem; font-weight: 500; color: #9ca3af; }
    .gest-default-badge { display: inline-flex; align-items: center; gap: 0.25rem; margin-left: 0.6rem; padding: 0.05rem 0.45rem; border-radius: 999px; background: #f0fdf4; color: #15803d; font-size: 0.68rem; font-weight: 600; vertical-align: middle; }
    .gest-default-badge::before { content: ''; width: 0.35rem; height: 0.35rem; border-radius: 999px; background: #22c55e; }
    .gest-sheet-preview-wrap { background: #f3f4f6; padding: 1rem 1.5rem; max-height: 72vh; overflow-y: auto; }
    .gest-sheet-preview { max-width: 46rem; margin: 0 auto; background: #fff; box-shadow: 0 1px 4px #0000001f; padding: 2.5rem 2.75rem; font-size: 0.9rem; color: #1f2937; line-height: 1.5; }
    .gest-sheet-preview h2 { font-size: 1.2rem; font-weight: 700; margin: 1rem 0 0.75rem; }
    .gest-sheet-preview hr { margin: 1.5rem 0.4rem; border-color: #d1d5db; }
    .gest-editor-doc hr { margin: 1rem 0; border: 0; border-top: 1px solid #9ca3af; }
    .gest-sheet-preview p + p { margin-top: 0.75rem; }
    .gest-sheet-preview .gest-yn + .gest-yn { margin-top: 1.4rem; }
    /* "Anteprima" of a library sheet */
    .fi-modal-window.gest-sheet-modal > .fi-modal-header { position: relative; background: #fff; border-bottom: 1px solid #e5e7eb; }
    .fi-modal-window.gest-sheet-modal > .fi-modal-header .fi-modal-heading { color: #111827; font-size: 1.15rem; }
    .fi-modal-window.gest-sheet-modal > .fi-modal-header .fi-modal-description { color: #6b7280; font-size: 0.8rem; }
    .fi-modal-window.gest-sheet-modal > .fi-modal-header .fi-modal-close-btn { border: 1px solid var(--gest-accent); border-radius: 0.3rem; color: var(--gest-accent); }
    .fi-modal-window.gest-sheet-modal > .fi-modal-header .fi-modal-close-btn .fi-icon { color: var(--gest-accent); }
    .fi-modal-window.gest-sheet-modal > .fi-modal-content { padding: 0; }
    .gest-sheet-actions { position: absolute; top: 1.1rem; right: 3.6rem; display: flex; gap: 0.35rem; }
    .gest-sheet-default, .gest-sheet-duplicate { padding: 0.25rem 0.6rem; border: 1px solid var(--gest-accent); border-radius: 0.3rem; font-size: 0.85rem; font-weight: 500; letter-spacing: normal; text-transform: none; }
    .gest-sheet-default { background: var(--gest-accent); color: #fff; }
    .gest-sheet-duplicate { background: #fff; color: var(--gest-accent); }
    .gest-sheet-duplicate:hover { background: #eef2ff; }

    @include('filament.gestionale.sheet-fields-styles')
    .gest-tb-question { left: 50%; transform: translateX(-50%); min-width: 24rem; }
    .gest-tb-menu.gest-tb-choices { left: auto; right: 0; width: max-content; min-width: 16rem; }
    .gest-tb-choices > button { white-space: nowrap; }
    .gest-tb-choices > button:disabled { color: #9ca3af; cursor: not-allowed; background: none; }
    .gest-tb-choices hr { margin: 0.25rem 0; border-color: #e5e7eb; }
    /* "Personalizzata…" dialog */
    .gest-cc-backdrop { position: fixed; inset: 0; z-index: 50; display: flex; align-items: flex-start; justify-content: center; padding: 12vh 1rem 1rem; background: #ffffffb3; }
    .gest-cc-dialog { width: 100%; max-width: 40rem; max-height: 80vh; display: flex; flex-direction: column; background: #fff; border: 1px solid #d1d5db; border-radius: 0.3rem; box-shadow: 0 10px 30px #00000026; }
    .gest-cc-dialog > div { display: flex; flex-direction: column; min-height: 0; }
    .gest-cc-head { display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0.85rem 0.4rem; }
    .gest-cc-head h2 { font-size: 1.05rem; color: #111827; }
    .gest-cc-close, .gest-cc-remove { color: #6b7280; }
    .gest-cc-close .gest-icon { width: 1.2rem; height: 1.2rem; color: #111827; }
    .gest-cc-remove .gest-icon { width: 0.95rem; height: 0.95rem; }
    .gest-cc-body { padding: 0 0.85rem 0.85rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.25rem; }
    .gest-cc-label { display: block; font-size: 0.78rem; color: #4b5563; margin-bottom: 0.15rem; }
    .gest-cc-body textarea, .gest-cc-body input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.15rem; padding: 0.35rem 0.4rem; font-size: 0.85rem; color: #111827; }
    .gest-cc-body textarea:focus, .gest-cc-body input:focus { outline: none; border-color: #4f6fa8; box-shadow: 0 0 0 1px #4f6fa8; }
    .gest-cc-info { margin: 0.75rem 0 1rem; padding: 0.5rem 0.75rem; border-left: 3px solid #4f6fa8; background: #e8f0fb; font-size: 0.72rem; color: #1f2937; }
    .gest-cc-answer { margin-top: 0.4rem; }
    .gest-cc-answer + .gest-cc-answer { margin-top: 0.8rem; }
    .gest-cc-answer-head { display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem; font-weight: 500; color: #111827; margin-bottom: 0.3rem; }
    .gest-cc-answer-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; }
    .gest-cc-error { margin-top: 0.5rem; color: #dc2626; font-size: 0.8rem; }
    .gest-cc-foot { display: flex; justify-content: flex-end; gap: 0.5rem; padding: 0.6rem 0.85rem; border-top: 1px solid #e5e7eb; }
    .gest-cc-btn { padding: 0.4rem 0.9rem; border-radius: 0.15rem; background: #eeeeee; color: #111827; font-size: 0.8rem; font-weight: 600; }
    .gest-cc-btn:hover { background: #e2e2e2; }
    .gest-cc-primary, .gest-cc-primary:hover { background: #4f6fa8; color: #fff; }
    /* "Inserisci/modifica immagine" */
    .gest-img-dialog { max-width: 30rem; }
    .gest-img-body { display: flex; gap: 1.25rem; padding: 0.25rem 0.85rem 1rem; }
    .gest-img-tabs { display: flex; flex-direction: column; gap: 0.5rem; padding-top: 0.15rem; }
    .gest-img-tabs button { text-align: left; font-size: 0.8rem; color: #374151; }
    .gest-img-tabs .gest-img-tab-on { color: #4f6fa8; text-decoration: underline; text-underline-offset: 3px; }
    .gest-img-panel { flex: 1; display: flex; flex-direction: column; gap: 0.5rem; min-width: 0; }
    .gest-img-panel input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.15rem; padding: 0.35rem 0.4rem; font-size: 0.85rem; color: #111827; }
    .gest-img-panel input:focus { outline: none; border-color: #4f6fa8; box-shadow: 0 0 0 1px #4f6fa8; }
    .gest-img-size { display: grid; grid-template-columns: 1fr 1fr auto; gap: 0.25rem; align-items: end; }
    .gest-img-lock { padding: 0.45rem; color: #111827; }
    .gest-img-lock .gest-icon { width: 0.95rem; height: 0.95rem; }
    .gest-img-drop { display: flex; align-items: center; justify-content: center; min-height: 8.5rem; border: 1px dashed #9ca3af; color: #374151; font-size: 0.85rem; }
    .gest-img-drop-on { border-color: #4f6fa8; background: #e8f0fb; }
    .gest-img-drop-inner { display: flex; flex-direction: column; align-items: center; gap: 0.9rem; }
    .gest-img-error { padding: 0 0.85rem 0.5rem; margin: 0; }
    .gest-editor-doc img, .gest-sheet-preview img { max-width: 100%; }
    .gest-editor-doc img { cursor: pointer; }
    .gest-editor-doc img.gest-img-selected { outline: 2px solid var(--gest-accent); outline-offset: 2px; }
    .gest-tb-question input { min-width: 0; }
    .gest-underline-tab-active .gest-tab-count { color: #818cf8; }
    .gest-info-banner { display: flex; justify-content: space-between; align-items: center; gap: 1rem; background: #e0e7ff; color: #374151; border-radius: 0.5rem; padding: 0.6rem 1rem; font-size: 0.9rem; }
    .gest-info-banner-close { color: var(--gest-accent); font-weight: 700; white-space: nowrap; }
    .gest-empty-forms { display: flex; flex-direction: column; align-items: center; gap: 0.6rem; padding: 3.5rem 1rem; text-align: center; }
    .gest-empty-forms-icon { display: flex; align-items: center; justify-content: center; width: 3.5rem; height: 3.5rem; border-radius: 0.75rem; background: #ede9fe; color: var(--gest-accent); margin-bottom: 0.5rem; }
    .gest-empty-forms-icon .gest-icon { width: 1.5rem; height: 1.5rem; }
    .gest-empty-forms h3 { font-size: 1.1rem; font-weight: 700; color: #111827; }
    .gest-empty-forms p { max-width: 28rem; color: #6b7280; font-size: 0.9rem; }
    .gest-empty-forms-actions { display: flex; gap: 0.6rem; margin-top: 0.5rem; }

    /* Template editor */
    .gest-editor-topbar { display: flex; justify-content: space-between; align-items: center; }
    .gest-editor-save { display: flex; align-items: center; }
    .gest-editor-saved { margin-right: 1rem; padding-right: 1rem; border-right: 1px solid #e5e7eb; font-size: 0.85rem; color: #6b7280; white-space: nowrap; }
    .gest-editor-back { display: inline-flex; align-items: center; gap: 0.5rem; color: #4b5563; font-size: 1rem; }
    .gest-editor-back:hover { color: #111827; }
    .gest-editor { display: flex; flex-direction: column; margin-inline: calc(var(--spacing) * -8); margin-top: calc(var(--spacing) * -6); }
    .gest-exercise-fields { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.75rem; padding: 0.75rem 6rem; background: #fff; border-bottom: 1px solid #e5e7eb; }
    .gest-exercise-fields label { display: flex; flex-direction: column; gap: 0.25rem; min-width: 14rem; font-size: 0.8rem; font-weight: 600; color: #374151; }
    .gest-exercise-fields select { padding: 0.4rem 2rem 0.4rem 0.6rem; border: 1px solid #d1d5db; border-radius: 0.4rem; font-size: 0.875rem; font-weight: 400; background-color: #fff; }
    .gest-exercise-fields select:disabled { background-color: #f3f4f6; color: #9ca3af; }
    @media (max-width: 60rem) { .gest-exercise-fields { padding: 0.75rem 1rem; } .gest-exercise-fields label { min-width: 0; flex: 1 1 100%; } }
    .gest-editor-name { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; padding: 1rem 6rem; background: #fff; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; }
    .gest-editor-name input { font-size: 1.5rem; font-weight: 700; color: #111827; border: 0; outline: none; background: transparent; padding: 0.25rem 0; min-width: 12rem; field-sizing: content; }
    .gest-editor-name input::placeholder { color: #d1d5db; }
    .gest-editor-pencil { color: #6b7280; }
    .gest-editor-pencil .gest-icon { width: 1.1rem; height: 1.1rem; }
    .gest-editor-error { width: 100%; color: #dc2626; font-size: 0.85rem; }
    .gest-editor-toolbar { position: sticky; top: 0; z-index: 15; display: flex; flex-wrap: wrap; justify-content: center; align-items: stretch; background: #fff; border-bottom: 1px solid #d1d5db; }
    .gest-tb-group { display: flex; align-items: center; gap: 0; padding: 0.3rem 0.1rem; border-right: 1px solid #e5e7eb; }
    .gest-tb-break { flex-basis: 100%; height: 0; border-top: 1px solid #f3f4f6; }
    .gest-tb-group:last-child { border-right: 0; }
    .gest-tb-btn { display: inline-flex; align-items: center; gap: 0.1rem; min-width: 1.6rem; height: 2rem; justify-content: center; padding: 0 0.18rem; border-radius: 0.35rem; color: #111827; font-size: 0.875rem; cursor: pointer; }
    .gest-tb-btn:hover, .gest-tb-on { background: #f3f4f6; }
    .gest-editor-doc.gest-painting { cursor: copy; }
    .gest-tb-btn .gest-icon { width: 1.25rem; height: 1.25rem; }
    .gest-icon-xs { width: 0.9rem; height: 0.9rem; color: #6b7280; }
    .gest-tb-strong { font-weight: 800; font-size: 1.05rem; }
    .gest-tb-em { font-style: italic; font-family: Georgia, serif; font-size: 1.05rem; }
    .gest-tb-u { font-weight: 600; font-size: 0.95rem; text-decoration: underline; text-underline-offset: 2px; }
    .gest-tb-btn.gest-tb-pressed, .gest-tb-btn.gest-tb-pressed:hover { background: #e5e7eb; box-shadow: inset 0 0 0 1px #d1d5db; color: #111827; }
    .gest-tb-text { padding: 0 0.3rem; white-space: nowrap; }
    .gest-tb-color { position: relative; }
    .gest-tb-color-a { font-weight: 700; border-bottom: 3px solid; line-height: 1.1; }
    .gest-tb-color { overflow: hidden; }
    .gest-tb-color input { position: absolute; inset: 0; width: 100%; height: 100%; padding: 0; border: 0; opacity: 0; cursor: pointer; }
    .gest-tb-hl-icon { display: inline-flex; flex-direction: column; align-items: center; gap: 1px; }
    .gest-tb-hl-icon .gest-icon { width: 1.3rem; height: 1.3rem; margin-bottom: -2px; }
    .gest-tb-hl-bar { width: 1.1rem; height: 3px; border-radius: 1px; }
    .gest-tb-menu.gest-tb-highlight { min-width: 0; width: max-content; }
    .gest-tb-swatches { display: flex; gap: 0.35rem; padding: 0.3rem 0.4rem 0.4rem; }
    .gest-tb-menu .gest-tb-swatch { width: 1.6rem; height: 1.6rem; padding: 0; border-radius: 0.35rem; border: 1px solid #0000001f; }
    .gest-tb-menu .gest-tb-swatch:hover { outline: 2px solid #6366f1; outline-offset: 1px; }
    .gest-tb-select { border: 0; background-color: transparent; font-size: 0.875rem; padding: 0.25rem 1.5rem 0.25rem 0.4rem; min-width: 6rem; }
    .gest-tb-select-sm { min-width: 4.75rem; }
    .gest-tb-menu-wrap { position: relative; }
    .gest-tb-menu { position: absolute; top: calc(100% + 0.35rem); left: 0; z-index: 30; min-width: 11rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; box-shadow: 0 10px 25px #0000001f; padding: 0.3rem; display: flex; flex-direction: column; }
    .gest-tb-menu > button { text-align: left; padding: 0.4rem 0.6rem; border-radius: 0.35rem; font-size: 0.875rem; color: #111827; }
    .gest-tb-menu > button:hover { background: #eef2ff; }
    .gest-tb-menu code { color: #6b7280; font-size: 0.75rem; margin-left: 0.25rem; }
    .gest-tb-menu-group { padding: 0.45rem 0.6rem 0.2rem; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #9ca3af; }
    .gest-tb-placeholders { min-width: 20rem; max-height: 22rem; overflow-y: auto; right: 0; left: auto; }
    .gest-tb-link { flex-direction: row; gap: 0.4rem; min-width: 20rem; padding: 0.5rem; }
    .gest-tb-link input { flex: 1; border: 1px solid #d1d5db; border-radius: 0.35rem; padding: 0.3rem 0.5rem; font-size: 0.875rem; }
    .gest-tb-apply { background: var(--gest-accent); color: #fff; border-radius: 0.35rem; padding: 0.3rem 0.7rem; font-size: 0.85rem; }
    .gest-editor-canvas { background: #f3f4f6; padding: 2.5rem 1rem 4rem; }
    .gest-editor-page { max-width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff; box-shadow: 0 1px 4px #00000014; }
    .gest-editor-doc { min-height: 297mm; padding: 20mm 18mm; outline: none; color: #111827; font-size: 16px; line-height: 1.5; }
    .gest-editor-doc h1 { font-size: 2em; font-weight: 700; margin: 0.4em 0; }
    .gest-editor-doc h2 { font-size: 1.5em; font-weight: 700; margin: 0.4em 0; }
    .gest-editor-doc h3 { font-size: 1.25em; font-weight: 700; margin: 0.4em 0; }
    .gest-editor-doc h4 { font-size: 1.1em; font-weight: 700; margin: 0.4em 0; }
    .gest-editor-doc p { margin: 0 0 0.5em; }
    .gest-editor-doc ul { list-style: disc; padding-left: 1.5em; margin: 0 0 0.5em; }
    .gest-editor-doc ol { list-style: decimal; padding-left: 1.5em; margin: 0 0 0.5em; }
    /* Bulleted lists of evaluations and exercises (editor, patient page, preview, print): full dot, then an empty one from the second level. */
    .gest-sheet-preview ul { list-style: disc; padding-left: 1.5em; }
    .gest-sheet-preview ol { list-style: decimal; padding-left: 1.5em; }
    :is(.gest-editor-doc, .gest-sheet-preview) ul ul { list-style: circle; margin-bottom: 0; }
    .gest-editor-doc a { color: var(--gest-accent); text-decoration: underline; }
    .gest-editor-doc blockquote { margin: 0 0 0.5em 2.5em; }
    .gest-editor-doc table { width: 100%; border-collapse: collapse; margin: 0.5em 0; }
    .gest-editor-doc td, .gest-editor-doc th { border: 1px solid #9ca3af; padding: 0.35em 0.5em; vertical-align: top; }
    .gest-editor-source { display: block; width: 100%; min-height: 297mm; padding: 1.5rem; border: 0; outline: none; font-family: ui-monospace, monospace; font-size: 0.8rem; color: #111827; resize: vertical; }

    /* ---------- Sistema TS ---------- */
    .gest-ts-modal .gest-ts-section > .fi-section { border: 0; box-shadow: none; background: transparent; --tw-ring-shadow: 0 0 #0000; }
    .gest-ts-modal .gest-ts-section > .fi-section > .fi-section-header { padding: 0 0 0.35rem; border-bottom: 2px solid #111827; }
    .gest-ts-modal .gest-ts-section > .fi-section > .fi-section-header .fi-section-header-heading { font-size: 1.2rem; font-weight: 700; color: #111827; text-transform: none; letter-spacing: normal; }
    .gest-ts-modal .gest-ts-section > .fi-section > .fi-section-header .fi-section-header-description { font-size: 0.8rem; }
    .gest-ts-modal .gest-ts-section > .fi-section > .fi-section-content-ctn > .fi-section-content { padding: 0.75rem 0 0.25rem; }
    .gest-ts-note { font-size: 0.8rem; color: #374151; }
    .gest-link { color: var(--gest-accent); }
    .gest-link:hover { text-decoration: underline; }
    .gest-optional { font-weight: 400; font-size: 0.8rem; color: #6b7280; }
    .gest-ts-status { background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; padding: 1.25rem 1.5rem; }
    .gest-ts-status-row { display: flex; gap: 0.75rem; align-items: flex-start; }
    .gest-ts-ok { width: 1.75rem; height: 1.75rem; color: #16a34a; flex-shrink: 0; }
    .gest-ts-status-title { font-weight: 700; color: #111827; }
    .gest-ts-status-text { color: #6b7280; font-size: 0.9rem; }

    /* Tooltips with several lines (e.g. "Dato" of the Registro accessi): the "\n" start a new line. */
    .tippy-box .tippy-content { white-space: pre-line; }
    /* WhatsApp icon next to a phone number (Prenotazioni online) */
    .gest-wa-link { display: inline-flex; vertical-align: middle; margin-left: 0.4rem; border-radius: 9999px; transition: transform 0.15s; }
    .gest-wa-link:hover { transform: scale(1.12); }
    .gest-wa-link img { width: 1.25rem; height: 1.25rem; }

    /* ---------- "Nuovo documento contabile" ---------- */
    .gest-field-label { font-size: 0.875rem; font-weight: 500; color: #111827; }
    .gest-required { color: #dc2626; margin-left: 0.1rem; }
    /* "Stato documento": label (a Text) and checkbox in a Group, spaced and sized like a real field. */
    .gest-paid-group > .fi-sc { row-gap: 0.5rem; }
    .gest-paid-group .fi-sc-text { display: block; line-height: 1.25rem; }
    /* Proforma: "Documento salvato!" and "Invio documento per email" */
    .gest-saved-choices { display: flex; flex-direction: column; gap: 0.75rem; }
    .gest-saved-choice { display: flex; align-items: center; gap: 0.75rem; width: 100%; padding: 0.75rem; border: 1px solid #1f2937; border-radius: 0.6rem; background: #fff; text-align: left; }
    .gest-saved-choice:hover { background: #f9fafb; }
    .gest-saved-choice-icon { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 0.4rem; background: #1f2937; color: #fff; flex-shrink: 0; }
    .gest-saved-choice-icon .gest-icon { width: 1.2rem; height: 1.2rem; }
    .gest-saved-choice-text { display: flex; flex-direction: column; flex: 1; font-size: 0.9rem; color: #111827; }
    .gest-saved-choice-text small { font-size: 0.75rem; color: #6b7280; }
    .gest-saved-choice-arrow { width: 1rem; height: 1rem; color: #9ca3af; }
    .gest-saved-back { align-self: center; margin-top: 0.25rem; font-size: 0.8rem; color: #374151; text-decoration: underline; }
    .fi-modal-window.gest-saved-modal .fi-modal-heading { color: #111827; }
    .fi-modal-window.gest-saved-modal .fi-modal-description { color: #6b7280; }
    .fi-modal-window.gest-send-modal > .fi-modal-header { background: #fff; }
    .fi-modal-window.gest-send-modal > .fi-modal-header .fi-modal-heading { color: #111827; font-size: 1.15rem; }
    .fi-modal-window.gest-send-modal > .fi-modal-header .fi-modal-close-btn,
    .fi-modal-window.gest-send-modal > .fi-modal-header .fi-modal-close-btn .fi-icon { color: #111827; }
    .fi-modal-window.gest-send-modal > .fi-modal-header + .fi-modal-content { padding-top: 0; }
    .gest-send-summary { padding: 0.6rem 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #f9fafb; font-size: 0.85rem; color: #111827; }
    .gest-send-btn-ctn { height: 100%; }
    .gest-send-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; width: 100%; height: 2.5rem; border-radius: 0.5rem; background: #1f2937; color: #fff; font-weight: 600; font-size: 0.875rem; }
    .gest-send-btn:hover { background: #111827; }
    .gest-send-btn .gest-icon { width: 1rem; height: 1rem; }
    .gest-paid-box { box-sizing: border-box; min-height: 2.25rem; display: flex; align-items: center; border-radius: 0.5rem; padding: 0 0.75rem; }
    .gest-paid-box-off { background: #fde2e2; }
    .gest-paid-box-off .fi-fo-field-label-content { color: #991b1b; }
    .gest-paid-box-on { background: #dcfce7; }
    .gest-paid-box-on .fi-fo-field-label-content { color: #166534; }
    .gest-invoice-lines .fi-fo-repeater-item { border: 0; box-shadow: none; }
    .gest-invoice-lines .fi-fo-repeater-item-header { padding-inline: 0; }
    .gest-invoice-lines .fi-fo-repeater-item-content { padding-inline: 0; }
    .gest-badge-default { display: inline-block; background: #22c55e; color: #fff; border-radius: 9999px; padding: 0 0.6rem; font-size: 0.8rem; margin-left: 0.4rem; }
    .gest-invoice-bar { position: sticky; bottom: 0; z-index: 20; display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; background: #fff; border-top: 1px solid #e5e7eb; box-shadow: 0 -4px 12px #0000000f; margin-inline: calc(var(--spacing) * -8); padding: 1rem calc(var(--spacing) * 8); }
    .gest-invoice-totals { min-width: 16rem; }
    .gest-invoice-row { display: flex; justify-content: space-between; gap: 2rem; color: #374151; }
    .gest-invoice-total { font-weight: 700; font-size: 1.2rem; color: #111827; }
    .gest-invoice-warning { color: #b45309; font-size: 0.85rem; margin-top: 0.25rem; }
    .gest-invoice-actions { display: flex; align-items: center; gap: 1.5rem; }
    .gest-invoice-back { display: inline-flex; align-items: center; gap: 0.35rem; color: #374151; }

    /* ---------- "Gestione sito" button at the bottom of the sidebar (teal, like "Gestione studio") ---------- */
    .gest-site-button-wrap { padding: 0.75rem 1rem 1rem; }
    .gest-site-button { display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; background: #0d9488; color: #fff; border-radius: 0.375rem; padding: 0.5rem 0.75rem; font-size: 0.875rem; font-weight: 500; box-shadow: 0 1px 2px #0000000d; }
    .gest-site-button:hover { background: #0f766e; }
    .gest-site-button:focus-visible { outline: 2px solid #14b8a6; outline-offset: 2px; }

    /* ---------- Shared bits ---------- */
    .gest-color-dot { display: inline-block; width: 0.625rem; height: 0.625rem; border-radius: 9999px; margin-right: 0.5rem; vertical-align: middle; }
    .gest-color-option { display: block; margin: -0.25rem -0.5rem; padding: 0.25rem 0.5rem; border-radius: 0.25rem; color: #111827; }
    /* Chosen colour: just the swatch */
    .fi-select-input-value-label .gest-color-option { font-size: 0; height: 1.25rem; min-width: 2.5rem; margin: 0; padding: 0; }

    /* ---------- Calendar page ---------- */
    .gest-calendar { display: flex; flex-direction: column; gap: 0.75rem; height: calc(100dvh - 6rem); }
    .gest-calendar-toolbar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 1rem; }
    .gest-calendar-toolbar-right { justify-content: flex-end; }
    @media (max-width: 80rem) { .gest-calendar-toolbar { grid-template-columns: 1fr; } .gest-calendar-title { text-align: left; } .gest-calendar-toolbar-right { justify-content: flex-start; } }
    .gest-calendar-toolbar-left, .gest-calendar-toolbar-right { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
    .gest-calendar-title { font-size: 1.5rem; font-weight: 700; color: #111827; text-align: center; white-space: nowrap; }
    .gest-btn-dark { background: #1f2937; color: #fff; border-radius: 0.5rem; padding: 0.45rem 0.9rem; font-size: 0.875rem; font-weight: 600; letter-spacing: 0.03em; }
    .gest-btn-dark:hover { background: #111827; }
    .gest-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 0.5rem; color: #374151; }
    .gest-icon-btn:hover { background: #e5e7eb; }
    .gest-icon { width: 1.25rem; height: 1.25rem; }
    .gest-select { max-width: 13rem; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.4rem 2rem 0.4rem 0.75rem; font-size: 0.875rem; background-color: #fff; }
    .gest-check { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.875rem; color: #374151; }
    .gest-calendar-main { flex: 1; display: flex; gap: 0.75rem; min-height: 32rem; }
    .gest-calendar-main > .gest-calendar-body { min-width: 0; }
    .gest-icon-sm { width: 16px; height: 16px; }

    /* Popover of a clicked event */
    .gest-evp-layer { position: fixed; inset: 0; z-index: 40; }
    .gest-evp-backdrop { position: absolute; inset: 0; }
    .gest-evp { position: fixed; width: min(28rem, calc(100vw - 1.5rem)); background: #fff; border-radius: 0.75rem; box-shadow: 0 12px 40px #00000040; color: #111827; }
    .gest-evp-head { display: flex; gap: 0.75rem; padding: 1.1rem 1rem 0.9rem 1.1rem; }
    .gest-evp-dot { flex: none; width: 0.85rem; height: 0.85rem; margin-top: 0.4rem; border-radius: 999px; }
    .gest-evp-head-text { flex: 1; min-width: 0; }
    .gest-evp-head h3 { margin: 0 0 0.3rem; font-size: 1.25rem; font-weight: 700; color: var(--gest-accent); overflow-wrap: anywhere; }
    .gest-evp-when { margin: 0 0 0.35rem; font-size: 0.95rem; }
    .gest-evp-price { display: flex; flex-wrap: nowrap; white-space: nowrap; align-items: center; gap: 0.35rem 0.6rem; margin: 0; font-size: 0.85rem; color: #4b5563; }
    .gest-evp-paid-wrap { position: relative; }
    .gest-evp-paid { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.15rem 0.55rem 0.15rem 0.7rem; border-radius: 999px; font-size: 0.82rem; }
    .gest-evp-paid-no { background: #fde2e2; color: #7f1d1d; }
    .gest-evp-paid-yes { background: #dcfce7; color: #14532d; }
    .gest-evp-paid-menu { position: absolute; top: calc(100% + 0.25rem); left: 0; z-index: 5; display: flex; flex-direction: column; gap: 0.15rem; min-width: 8.5rem; padding: 0.3rem; border-radius: 0.5rem; background: #fff; box-shadow: 0 8px 24px #00000030; }
    .gest-evp-paid-menu button { display: flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.6rem; border-radius: 0.35rem; text-align: left; font-size: 0.85rem; color: #374151; }
    .gest-evp-paid-menu button:hover { background: #f3f4f6; }
    .gest-evp-paid-menu .gest-evp-check { visibility: hidden; }
    .gest-evp-paid-menu .gest-evp-opt-on { background: var(--gest-accent); color: #fff; }
    .gest-evp-paid-menu .gest-evp-opt-on:hover { background: var(--gest-accent); }
    .gest-evp-paid-menu .gest-evp-opt-on .gest-evp-check { visibility: visible; }
    .gest-evp-tools { display: flex; align-items: flex-start; gap: 0.25rem; }
    .gest-evp-icon-btn { display: inline-flex; padding: 0.3rem; border-radius: 0.4rem; color: #6b7280; }
    .gest-evp-icon-btn:hover { background: #f3f4f6; color: #111827; }
    .gest-evp-menu-wrap { position: relative; }
    .gest-evp-menu { position: absolute; top: calc(100% + 0.2rem); right: 0; z-index: 5; min-width: 8rem; padding: 0.3rem; border-radius: 0.5rem; background: #fff; box-shadow: 0 8px 24px #00000030; }
    .gest-evp-menu button { display: block; width: 100%; padding: 0.45rem 0.75rem; border-radius: 0.35rem; text-align: left; font-size: 0.95rem; }
    .gest-evp-menu button:hover { background: #f3f4f6; }
    .gest-evp-patient { display: flex; align-items: center; gap: 0.75rem; margin: 0 1rem; padding: 0.8rem 0.1rem; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; }
    .gest-evp-patient-name { flex: 1; min-width: 0; font-size: 1.1rem; font-weight: 700; color: var(--gest-accent); }
    .gest-evp-patient-name:hover { text-decoration: underline; }
    .gest-evp-folder { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.7rem; border-radius: 0.5rem; background: #f3f4f6; color: var(--gest-accent); font-weight: 500; }
    .gest-evp-folder:hover { background: #e5e7eb; }
    .gest-evp-ico { flex: none; width: 20px; height: 20px; color: #6b7280; }
    .gest-evp-info { display: flex; flex-direction: column; gap: 0.6rem; padding: 0.9rem 1.1rem; }
    .gest-evp-info p { display: flex; align-items: center; gap: 0.75rem; margin: 0; font-size: 0.95rem; overflow-wrap: anywhere; }
    .gest-evp-foot { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 1rem 0.9rem 1.1rem; border-top: 1px solid #e5e7eb; }
    .gest-evp-status { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.9rem; color: #4b5563; }
    .gest-evp-actions { display: inline-flex; align-items: center; gap: 1rem; }
    .gest-evp-delete { font-weight: 600; color: #b91c1c; }
    .gest-evp-delete:hover { text-decoration: underline; }

    /* "Duplica" side panel */
    /* ⋮ menu of the Calendario and "Stampa calendario" */
    .gest-cal-more { position: relative; display: inline-flex; }
    .gest-cal-more-menu { position: absolute; top: calc(100% + 0.3rem); right: 0; z-index: 30; display: flex; flex-direction: column; min-width: 10rem; padding: 0.25rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; background: #fff; box-shadow: 0 10px 25px #0000001f; }
    .gest-cal-more-menu button { display: flex; align-items: center; gap: 0.5rem; padding: 0.45rem 0.6rem; border-radius: 0.35rem; font-size: 0.875rem; color: #111827; text-align: left; }
    .gest-cal-more-menu button:hover { background: #f3f4f6; }
    .gest-cal-more-menu .gest-icon { width: 1.1rem; height: 1.1rem; color: #6b7280; }
    .gest-print-period { padding: 0.65rem 0.8rem; border: 1px solid #c7d2fe; border-radius: 0.4rem; background: #eef2ff; font-size: 0.875rem; color: #3730a3; }
    /* Buttons on the right: "Annulla", then "Genera PDF". */
    .gest-print-modal .fi-modal-footer-actions { flex-direction: row-reverse; justify-content: flex-start; }
    .gest-print-note { display: flex; align-items: center; gap: 0.45rem; margin: 0; font-size: 0.82rem; color: #4b5563; }
    .gest-print-note svg { flex: none; width: 1rem; height: 1rem; color: #9ca3af; }
    /* "Filtri calendario" side panel */
    .gest-cf-toggle { position: relative; }
    .gest-cf-toggle-on { background: #e5e7eb; }
    .gest-cf-badge { position: absolute; top: 0.1rem; right: 0.1rem; min-width: 1rem; height: 1rem; padding: 0 0.2rem; border-radius: 999px; background: var(--gest-accent); color: #fff; font-size: 0.65rem; font-weight: 700; line-height: 1rem; text-align: center; }
    .gest-cf { flex: none; display: flex; flex-direction: column; gap: 0.75rem; width: 20rem; padding: 0.9rem; background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; overflow-y: auto; }
    .gest-cf-head { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .gest-cf-head h3 { margin: 0; font-size: 1.15rem; font-weight: 700; }
    .gest-cf-head-actions { display: flex; align-items: center; gap: 0.4rem; }
    .gest-cf-link { padding: 0.1rem 0.45rem; border: 1px solid #e5e7eb; border-radius: 0.3rem; font-size: 0.78rem; font-weight: 400; color: var(--gest-accent); }
    .gest-cf-link:hover { background: #f5f3ff; }
    .gest-cf-section { display: flex; flex-direction: column; gap: 0.35rem; padding: 0.6rem; border-radius: 0.5rem; background: #f3f4f6; }
    .gest-cf-section h4 { display: flex; align-items: center; justify-content: space-between; margin: 0 0 0.15rem; font-size: 0.82rem; font-weight: 700; color: #111827; }
    .gest-cf-row { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.35rem 0.6rem; border: 1px solid #e5e7eb; border-radius: 0.35rem; background: #fff; font-size: 0.85rem; color: #111827; cursor: pointer; }
    .gest-cf-row > span { display: flex; align-items: center; gap: 0.5rem; min-width: 0; overflow-wrap: anywhere; }
    .gest-cf-row input { flex: none; width: 1rem; height: 1rem; accent-color: var(--gest-accent); }
    .gest-cf-swatch { flex: none; width: 0.9rem; height: 0.9rem; border-radius: 0.2rem; }
    .gest-cf-scroll { display: flex; flex-direction: column; gap: 0.35rem; max-height: 9.5rem; overflow-y: auto; padding-right: 0.2rem; }
    .gest-cf-empty { margin: 0; font-size: 0.78rem; color: #6b7280; }
    .gest-cf-cta { display: flex; flex-direction: column; align-items: center; gap: 0.3rem; padding: 0.8rem 0.6rem; border-radius: 0.35rem; background: #fff; text-align: center; font-size: 0.82rem; color: #374151; }
    .gest-cf-cta span { color: var(--gest-accent); }
    .gest-cf-cta .gest-icon { width: 1.1rem; height: 1.1rem; color: var(--gest-accent); }
    .gest-dup { flex: none; width: 22rem; background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; overflow-y: auto; }
    .gest-dup-inner { display: flex; flex-direction: column; gap: 0.75rem; padding: 0.9rem; }
    .gest-dup-head { display: flex; align-items: center; justify-content: space-between; }
    .gest-dup-head h3 { margin: 0; font-size: 1.15rem; font-weight: 700; }
    .gest-dup-card { display: flex; flex-direction: column; gap: 0.2rem; padding: 0.7rem 0.75rem; border-radius: 0.4rem; background: #1f2937; color: #fff; }
    .gest-dup-card strong { font-size: 0.9rem; }
    .gest-dup-card small { font-size: 0.75rem; color: #d1d5db; }
    .gest-dup-card > span { font-size: 0.95rem; font-weight: 600; }
    .gest-dup-notes { padding: 0.6rem 0.75rem; border-radius: 0.4rem; background: #f3f4f6; }
    .gest-dup-notes p { margin: 0 0 0.35rem; font-size: 0.85rem; font-weight: 600; }
    .gest-dup-notes label { display: flex; align-items: center; gap: 0.45rem; font-size: 0.85rem; color: #374151; }
    .gest-dup-notes input { accent-color: var(--gest-accent); }
    .gest-dup-hint { margin: 0; font-size: 0.82rem; color: #4b5563; }
    .gest-dup-cal { padding: 0.5rem; border: 1px solid #e5e7eb; border-radius: 0.4rem; box-shadow: 0 2px 6px #0000000f; }
    .gest-dup-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem; }
    .gest-dup-cal-head select { border: 0; background: none; padding: 0 1.4rem 0 0.2rem; font-size: 1rem; }
    .gest-dup-cal-head button { display: inline-flex; padding: 0.2rem; color: #4b5563; }
    .gest-dup-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 0.15rem; text-align: center; }
    .gest-dup-dow { font-size: 0.75rem; font-weight: 600; color: #6b7280; padding: 0.2rem 0; }
    .gest-dup-grid button { width: 2.2rem; height: 2.2rem; margin: 0 auto; border-radius: 999px; font-size: 0.85rem; color: #1f2937; }
    .gest-dup-grid button:hover { background: #eef2ff; }
    .gest-dup-grid .gest-dup-out { color: #c0c4cc; }
    .gest-dup-grid .gest-dup-today { font-weight: 700; color: var(--gest-accent); }
    .gest-dup-grid .gest-dup-on, .gest-dup-grid .gest-dup-on:hover { background: #6d71ee; color: #fff; }
    .gest-dup-picked h4 { margin: 0 0 0.4rem; font-size: 0.95rem; font-weight: 700; }
    .gest-dup-row { display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.3rem; font-size: 0.85rem; }
    .gest-dup-row input { width: 4.6rem; padding: 0.1rem 0.25rem; border: 1px solid #d1d5db; border-radius: 0.3rem; font-size: 0.8rem; }
    .gest-dup-row-day { white-space: nowrap; }
    .gest-dup-create { display: flex; justify-content: flex-end; }
    .gest-calendar-body { flex: 1; min-height: 32rem; background: #fff; border-radius: var(--radius-xl); box-shadow: 0 1px 3px #0000001a; overflow: hidden; }
    .gest-calendar-body > div { height: 100%; }

    .gest-calendar .fc { --fc-border-color: #e5e7eb; --fc-today-bg-color: #fefbe8; --fc-now-indicator-color: #dc2626; font-size: 0.85rem; }
    .gest-calendar .fc .fc-col-header-cell-cushion { color: #374151; font-weight: 600; padding: 0.5rem; text-transform: none; }
    .gest-calendar .fc .fc-timegrid-slot { height: 1.1rem; }
    .gest-calendar .fc .fc-timegrid-slot-minor { border-top-style: dotted; }
    .gest-calendar .fc .fc-timegrid-slot-label-cushion, .gest-calendar .fc .fc-timegrid-axis-cushion { color: #6b7280; }
    .gest-calendar .fc .fc-event { border-radius: 0.375rem; padding: 1px 3px; cursor: pointer; }
    .gest-calendar .fc .fc-event .fc-event-main { color: #111827; }
    .gest-calendar .fc .gest-event-cancelled { opacity: 0.55; text-decoration: line-through; }
    .gest-calendar .fc .gest-event-completed { opacity: 0.8; }
    .gest-calendar .fc .gest-event-no_show { background-image: repeating-linear-gradient(45deg, transparent 0 6px, rgb(255 255 255 / .45) 6px 12px); }
    .gest-calendar .fc .fc-highlight { background: rgb(79 70 229 / .12); }
    /* Selected cell / event (click): highlighted border; copy and paste work on them. */
    .gest-calendar .fc .fc-highlight { box-shadow: inset 0 0 0 2px var(--gest-accent); }
    .gest-calendar .fc .fc-event.gest-event-selected { box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--gest-accent); z-index: 5; }
    /* Right click menu of the calendar (Copia / Incolla). */
    .gest-cal-ctx.gest-cal-more-menu { position: fixed; right: auto; z-index: 60; }
    .gest-cal-ctx button:disabled { color: #9ca3af; cursor: not-allowed; background: transparent; }
    .gest-cal-ctx-items { display: flex; flex-direction: column; }
    .gest-cal-ctx .gest-cal-ctx-danger, .gest-cal-ctx .gest-cal-ctx-danger .gest-icon { color: #dc2626; }
    .gest-cal-ctx-kbd { margin-left: auto; padding-left: 1.25rem; font-family: inherit; font-size: 0.75rem; color: #9ca3af; }
    /* Reminders: the ones marked "Fatto" (green) are struck through. */
    .gest-reminders .fc .gest-reminder-done { text-decoration: line-through; }
    .gest-reminders { height: calc(100dvh - 10rem); }
    .gest-tab-description { margin: 1rem 0 0.75rem; color: #4b5563; font-size: 0.95rem; line-height: 1.5; }
    .gest-tab-help { margin: -0.25rem 0 0.75rem; }
    /* "Come importare le fatture elettroniche" (Contabilità > Fatture Passive). */
    .gest-help { font-size: 0.9rem; line-height: 1.55; color: #374151; }
    .gest-help h3 { margin: 1.1rem 0 0.35rem; font-size: 0.95rem; font-weight: 700; color: var(--gest-accent, #4f46e5); }
    .gest-help h3:first-child { margin-top: 0; }
    .gest-help ol { padding-left: 1.25rem; list-style: decimal; }
    .gest-help ul { padding-left: 1.25rem; list-style: disc; }
    .gest-help li + li { margin-top: 0.35rem; }
    .gest-help code { padding: 0.05rem 0.3rem; border-radius: 0.25rem; background: #f3f4f6; font-size: 0.85em; }
    /* Reminders › Scheduled messages. */
    .gest-scheduled { display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem; }
    .gest-scheduled-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; color: #4b5563; }
    .gest-scheduled-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; background: #fff; }
    .gest-scheduled-table th { text-align: left; padding: 0.6rem 0.75rem; background: var(--gest-table-head-bg); color: #fff; font-weight: 600; }
    .gest-scheduled-table td { padding: 0.6rem 0.75rem; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    .gest-scheduled-done td { color: #6b7280; }
    .gest-scheduled-text { white-space: pre-line; max-width: 28rem; }
    .gest-scheduled-actions { display: flex; gap: 0.4rem; justify-content: flex-end; flex-wrap: wrap; }
    .gest-scheduled-status { display: inline-block; padding: 0.1rem 0.5rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; background: #e0e7ff; color: #3730a3; white-space: nowrap; }
    .gest-scheduled-status-sent { background: #dcfce7; color: #166534; }
    .gest-scheduled-status-failed { background: #fee2e2; color: #991b1b; }
    .gest-scheduled-status-due { background: #fef3c7; color: #92400e; }
    .gest-nowrap { white-space: nowrap; }
    .gest-calendar .fc-list-day-cushion { background: #f3f4f6; }

    /* ---------- "Nuovo evento" modal: dark header ---------- */
    .fi-modal-window.gest-event-modal > .fi-modal-header { background-color: #1f2937; }
    .fi-modal-window.gest-event-modal .fi-modal-footer { border-top: 1px solid #e5e7eb; background: #f9fafb; padding-top: 1rem; border-bottom-left-radius: var(--radius-xl); border-bottom-right-radius: var(--radius-xl); }
    /* Footer: "Elimina" on the left, "Annulla" and "Salva evento" on the right (DOM order: Salva, Elimina, Annulla). */
    .fi-modal-window.gest-event-modal .fi-modal-footer-actions { display: flex; align-items: center; gap: 0.75rem; width: 100%; }
    .fi-modal-window.gest-event-modal .fi-modal-footer-actions > .fi-link { order: 0; margin-right: auto; }
    .fi-modal-window.gest-event-modal .fi-modal-footer-actions > :last-child { order: 1; }
    .fi-modal-window.gest-event-modal .fi-modal-footer-actions:not(:has(> .fi-link)) > :last-child { margin-left: auto; }
    .fi-modal-window.gest-event-modal .fi-modal-footer-actions > :first-child { order: 2; }
    .fi-modal-window.gest-event-modal .fi-sc-tabs { box-shadow: none; --tw-ring-shadow: 0 0 #0000; }
    .fi-modal-window.gest-event-modal .fi-section-header-heading { color: #6b7280; }

    .gest-calendar-chip { display: flex; align-items: center; background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.45rem 0.75rem; min-height: 2.25rem; }
    .gest-recurring-box { border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.5rem 0.75rem; margin-top: 1.75rem; white-space: nowrap; }

    /* Titolo: menu with the services of the price list */
    .gest-title-input { position: relative; }
    .gest-title-suggestions { position: absolute; z-index: 50; left: 0; right: 0; top: calc(100% + 0.35rem); background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; box-shadow: 0 10px 25px -5px #0000002a; padding: 0.35rem 0; max-height: 16rem; overflow-y: auto; }
    .gest-title-suggestion { display: flex; align-items: baseline; gap: 0.5rem; width: 100%; padding: 0.55rem 1rem; text-align: left; font-size: 0.95rem; color: #111827; }
    .gest-title-suggestion:hover, .gest-title-suggestion:focus-visible { background: #f3f4f6; outline: none; }
    .gest-title-suggestion-price { color: #6b7280; }
    .gest-title-suggestion-duration { color: #6b7280; font-size: 0.8rem; }

    /* "Trova disponibilità" side panel */
    .gest-availability-panel { background: #f9fafb; border-left: 1px solid #e5e7eb; margin: -1.5rem -1.5rem -1.5rem 0; padding: 1rem; align-self: stretch; }
    .gest-availability-panel .fi-section { background: transparent; box-shadow: none; --tw-ring-shadow: 0 0 #0000; }
    .gest-slots { display: flex; flex-direction: column; gap: 0.9rem; }
    .gest-slots-total { text-align: right; font-size: 0.8rem; color: #6b7280; }
    .gest-slots-professional { font-weight: 700; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.25rem; }
    .gest-slots-day-header { display: flex; justify-content: space-between; align-items: center; font-weight: 600; font-size: 0.875rem; color: #111827; margin-bottom: 0.4rem; }
    .gest-slots-day-header > span:first-child { display: inline-flex; align-items: center; gap: 0.4rem; }
    .gest-slots-day-icon { width: 1rem; height: 1rem; color: var(--gest-accent); }
    .gest-slots-day-count { font-weight: 400; font-size: 0.8rem; color: #6b7280; }
    .gest-slots-grid { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .gest-slot { border: 1px solid #d1d5db; background: #fff; border-radius: 0.4rem; padding: 0.3rem 0.6rem; font-size: 0.85rem; color: #111827; }
    .gest-slot:hover { border-color: var(--gest-accent); color: var(--gest-accent); }
    .gest-slot-selected { background: #eef2ff; border-color: var(--gest-accent); color: var(--gest-accent); font-weight: 600; }
    .gest-slots-empty { font-size: 0.85rem; color: #6b7280; }

    /* Impostazioni */
    .gest-settings-tabs { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
    .gest-settings-tab { display: inline-flex; align-items: center; gap: 0.5rem; background: #e5e7eb; color: #374151; border-radius: 0.3rem; padding: 0.55rem 1rem; font-size: 0.875rem; font-weight: 500; }
    .gest-settings-tab:hover:not(:disabled) { background: #d1d5db; }
    .gest-settings-tab:disabled { opacity: 0.55; cursor: not-allowed; }
    .gest-settings-tab-active, .gest-settings-tab-active:hover:not(:disabled) { background: var(--gest-accent); color: #fff; }
    .gest-settings-body { max-width: 72rem; margin-inline: auto; display: flex; flex-direction: column; gap: 1rem; }
    .gest-settings-bar { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; }
    .gest-settings-parts { display: flex; gap: 0.5rem; }
    .gest-settings-part { border: 2px solid #9ca3af; color: #9ca3af; background: transparent; border-radius: 0.2rem; padding: 0.15rem 1.4rem; font-size: 1.05rem; font-weight: 600; }
    .gest-settings-part-active { border-color: var(--gest-sidebar-bg); background: var(--gest-sidebar-bg); color: #fff; }
    .gest-settings-save { display: flex; flex-direction: column; align-items: flex-end; gap: 0.35rem; }
    .gest-settings-save-btn { background: var(--gest-accent); color: #fff; border-radius: 0.2rem; padding: 0.2rem 0.6rem; font-size: 1.05rem; font-weight: 600; }
    .gest-settings-save-btn:disabled { opacity: 0.6; }
    .gest-settings-save-btn-wide { padding-inline: 1.5rem; }
    .gest-settings-invalid { color: #dc2626; font-size: 0.75rem; font-weight: 500; }
    .gest-settings-body .fi-sc-group + .fi-sc-group, .gest-settings-body .fi-sc > .fi-grid-col + .fi-grid-col { margin-top: 0; }
    .gest-settings-body [x-cloak] { display: none !important; }
    .fi-fo-radio.gest-radio-spread, .gest-radio-spread .fi-fo-radio { display: grid !important; grid-template-columns: 1fr 1fr; column-gap: 1.5rem; }
    .gest-settings-card { background: #fff; border-radius: 0.25rem; box-shadow: 0 1px 2px rgb(0 0 0 / 0.06); padding: 1.25rem 1.1rem; }
    .gest-settings-card-title { font-size: 1.6rem; font-weight: 600; color: #1f2937; line-height: 1.2; }
    .gest-settings-card-title-lg { margin-bottom: 1rem; }
    .gest-settings-card-text { font-size: 0.75rem; color: #4b5563; margin-top: 0.2rem; }
    .gest-settings-logo { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
    .gest-settings-drop { position: relative; display: flex; flex-direction: column; align-items: center; gap: 0.15rem; border: 2px dashed #d1d5db; border-radius: 0.4rem; padding: 1.75rem 1rem; text-align: center; cursor: pointer; }
    .gest-settings-drop-over, .gest-settings-drop:hover { border-color: var(--gest-accent); }
    .gest-settings-drop-input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
    .gest-settings-drop-icon { width: 2.4rem; height: 2.4rem; color: #9ca3af; margin-bottom: 0.4rem; }
    .gest-settings-drop-link { color: var(--gest-accent); font-weight: 600; font-size: 1rem; }
    .gest-settings-drop-hint { font-size: 0.75rem; color: #4b5563; }
    .gest-settings-logo-img { max-width: 220px; max-height: 75px; object-fit: contain; margin-bottom: 0.4rem; }
    .gest-settings-remove { margin-top: 0.4rem; font-size: 0.8rem; color: #dc2626; }
    .gest-settings-invoice { display: grid; grid-template-columns: minmax(0, 1fr) 12.5rem; gap: 2.5rem; align-items: start; }
    .gest-settings-invoice-form { display: flex; flex-direction: column; gap: 1rem; }
    .gest-setting-row { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.4rem; padding: 1rem 1.1rem; }
    .gest-setting-row .fi-fo-field-label-ctn, .gest-setting-row label.fi-fo-field-label { width: 100%; justify-content: space-between; flex-direction: row-reverse; }
    .gest-setting-line { display: flex; align-items: center; justify-content: space-between; gap: 1rem; font-size: 0.95rem; color: #1f2937; cursor: pointer; }
    .gest-switch { appearance: none; width: 2.25rem; height: 1.25rem; border-radius: 999px; background: #d1d5db; position: relative; cursor: pointer; transition: background 0.15s; flex: none; }
    .gest-switch::after { content: ''; position: absolute; top: 0.125rem; left: 0.125rem; width: 1rem; height: 1rem; border-radius: 999px; background: #fff; box-shadow: 0 1px 2px rgb(0 0 0 / 0.25); transition: transform 0.15s; }
    .gest-switch:checked { background: var(--gest-accent); }
    .gest-switch:checked::after { transform: translateX(1rem); }
    .gest-central-texts-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem; }
    .gest-central-texts-label { font-size: 0.875rem; font-weight: 500; color: #1f2937; }
    .gest-central-texts-add { background: var(--gest-accent); color: #fff; border-radius: 0.25rem; padding: 0.1rem 0.6rem; font-size: 0.9rem; font-weight: 500; }
    .gest-central-texts-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .gest-central-texts-table th { background: #f3f4f6; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.75rem; font-weight: 600; color: #374151; padding: 0.55rem 0.75rem; text-align: left; }
    .gest-central-texts-table td { padding: 0.9rem 0.75rem; border-bottom: 1px solid #e5e7eb; vertical-align: middle; color: #4b5563; }
    .gest-central-texts-table .gest-c { text-align: center; }
    .gest-central-texts-name { font-size: 0.95rem; font-weight: 500; color: #111827 !important; }
    .gest-central-texts-preview { line-height: 1.6; }
    .gest-central-texts-default { width: 1.4rem; height: 1.4rem; color: #16a34a; margin-inline: auto; }
    .gest-central-texts-set { color: #d1d5db; }
    .gest-central-texts-set:hover { color: #16a34a; }
    .gest-central-texts-edit { color: var(--gest-accent); margin-right: 0.6rem; }
    .gest-central-texts-delete { color: #dc2626; }
    .gest-central-texts-empty { text-align: center; color: #6b7280; }
    .gest-nowrap { white-space: nowrap; }
    .gest-invoice-thumb { position: sticky; top: 5rem; font-size: 4px; line-height: 1.45; color: #374151; background: #fff; box-shadow: 0 2px 8px rgb(0 0 0 / 0.15); padding: 0.6rem 0.5rem 0; aspect-ratio: 1 / 1.25; display: flex; flex-direction: column; gap: 0.35rem; }
    .gest-invoice-thumb-head, .gest-it-row { display: flex; justify-content: space-between; gap: 0.3rem; }
    .gest-it-right { text-align: right; }
    .gest-it-strong { font-weight: 700; color: #111827; }
    .gest-it-th { background: #e5e7eb; font-weight: 700; padding: 0 0.15rem; }
    .gest-invoice-thumb-lines .gest-it-row:not(.gest-it-th) { padding: 0 0.15rem; border-bottom: 1px solid #e5e7eb; }
    .gest-invoice-thumb-totals { width: 50%; margin-left: auto; }
    .gest-invoice-thumb-band { background: var(--gest-sidebar-bg); color: #fff; text-align: center; font-size: 0.6rem; padding: 0.3rem; }
    .gest-invoice-thumb-payment { flex: 1; }
    .gest-invoice-thumb-footer { font-size: 0.55rem; padding: 0.15rem; }
    @media (max-width: 64rem) {
        .gest-settings-invoice, .gest-settings-logo { grid-template-columns: 1fr; }
        .gest-invoice-thumb { display: none; }
    }

    /* Impostazioni > Collaboratori */
    .gest-team { padding: 0.9rem 0.6rem 1.2rem; }
    .gest-team-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-inline: 0.5rem; }
    .gest-team-sub { font-size: 0.875rem; color: #4b5563; }
    .gest-team-tabs { display: flex; gap: 0.25rem; border-bottom: 1px solid #e5e7eb; margin: 0.9rem 0.5rem 0.6rem; }
    .gest-team-tab { padding: 0.45rem 1rem; font-size: 0.875rem; font-weight: 600; color: #4b5563; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    .gest-team-tab-active { color: var(--gest-accent); border-bottom-color: var(--gest-accent); }
    .gest-team-bar { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 0.4rem 0.5rem; font-size: 0.875rem; color: #1f2937; }
    .gest-seg { display: inline-flex; background: #f3f4f6; border-radius: 0.4rem; padding: 0.15rem; }
    .gest-seg-btn { padding: 0.2rem 0.65rem; font-size: 0.75rem; font-weight: 500; color: #6b7280; border-radius: 0.3rem; }
    .gest-seg-btn-active { background: #fff; color: #111827; box-shadow: 0 1px 2px rgb(0 0 0 / 0.1); }
    .gest-seg-wide { display: flex; }
    .gest-seg-wide .gest-seg-btn { flex: 1; padding-block: 0.35rem; }
    .gest-team-table { width: calc(100% - 1rem); margin: 0 0.5rem; border-collapse: collapse; font-size: 0.9rem; }
    .gest-team-table th { background: #3b3f57; color: #fff; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.72rem; font-weight: 600; text-align: left; padding: 0.6rem 0.6rem; }
    .gest-team-table td { padding: 0.6rem; border-bottom: 1px solid #e5e7eb; color: #1f2937; vertical-align: middle; }
    .gest-team-person { display: flex; align-items: center; gap: 0.6rem; }
    .gest-avatar { display: inline-grid; place-items: center; width: 1.9rem; height: 1.9rem; border-radius: 999px; color: #fff; font-size: 0.72rem; font-weight: 600; flex: none; }
    .gest-avatar-lg { width: 2.9rem; height: 2.9rem; font-size: 1rem; }
    .gest-team-name { font-size: 1rem; font-weight: 500; }
    .gest-team-email { font-size: 0.75rem; color: #6b7280; }
    .gest-team-role { font-weight: 600; }
    .gest-team-pending { color: #b45309; font-size: 0.85rem; }
    .gest-team-expired { color: #dc2626; font-size: 0.85rem; }
    .gest-team-actions { text-align: right; color: var(--gest-accent); }
    .gest-team-empty { text-align: center; color: #6b7280; padding: 2rem 0.5rem !important; font-size: 0.875rem; }
    .gest-member-card { display: flex; align-items: center; gap: 0.9rem; background: #f9fafb; border-radius: 0.5rem; padding: 0.9rem 1rem; }
    .gest-member-card-name { font-weight: 600; color: #1f2937; }
    .gest-member-card-email { font-size: 0.8rem; color: #6b7280; }
    .gest-hours-tools { display: flex; gap: 0.6rem; align-items: center; }
    .gest-hours-filter { position: relative; }
    .gest-hours-filter-btn { display: inline-flex; align-items: center; gap: 0.35rem; border: 1px solid #d1d5db; border-radius: 0.4rem; padding: 0.25rem 0.6rem; font-size: 0.75rem; color: #6b7280; background: #fff; }
    .gest-hours-filter-btn strong { color: #374151; font-weight: 600; }
    .gest-hours-filter-menu { position: absolute; right: 0; top: calc(100% + 0.4rem); z-index: 30; width: 26rem; background: #fff; border-radius: 0.6rem; box-shadow: 0 10px 30px rgb(0 0 0 / 0.15); padding: 0.75rem; display: flex; flex-direction: column; gap: 0.6rem; }
    .gest-hours-search { width: 100%; border: 1px solid #d1d5db; border-radius: 0.4rem; padding: 0.45rem 0.6rem; font-size: 0.85rem; }
    .gest-hours-filter-row { display: flex; justify-content: space-between; font-size: 0.75rem; color: #6b7280; }
    .gest-link { color: var(--gest-accent); font-weight: 600; margin-left: 0.6rem; }
    .gest-link-gray { color: #6b7280; font-weight: 500; }
    .gest-hours-filter-item { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; padding: 0.35rem 0.25rem; cursor: pointer; }
    .gest-hours-filter-item input { accent-color: var(--gest-accent); }
    .gest-hours-filter-name { flex: 1; font-weight: 500; }
    .gest-hours-filter-total { color: #6b7280; font-size: 0.8rem; }
    .gest-dot { width: 0.6rem; height: 0.6rem; border-radius: 999px; flex: none; display: inline-block; }
    .gest-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
    .gest-hours-grid { margin: 0 0.5rem; font-size: 0.875rem; }
    .gest-hours-row { display: grid; grid-template-columns: 8rem 1fr 4rem; align-items: center; min-height: 2.6rem; border-bottom: 1px solid #eef0f3; }
    .gest-hours-head { background: #3b3f57; color: #fff; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.72rem; font-weight: 600; min-height: 2rem; padding-left: 0.6rem; border: 0; grid-template-columns: 14rem 7rem 1fr 4rem; }
    .gest-hours-block { display: grid; grid-template-columns: 14rem 1fr; border-bottom: 1px solid #e5e7eb; }
    .gest-hours-owner { background: #f6f7f9; padding: 0.7rem 0.6rem; }
    .gest-hours-owner-name { display: flex; align-items: center; gap: 0.45rem; font-weight: 600; color: #111827; min-width: 0; }
    .gest-hours-owner-sub { font-size: 0.75rem; color: #6b7280; margin: 0.25rem 0 0 1.05rem; }
    .gest-hours-edit { color: var(--gest-accent); margin-left: auto; }
    .gest-hours-row-sub { grid-template-columns: 7rem 1fr 4rem; padding-left: 0.6rem; }
    .gest-hours-scale { position: relative; height: 1rem; }
    .gest-hours-scale span { position: absolute; transform: translateX(-50%); font-weight: 400; color: #d1d5db; }
    .gest-hours-line { position: relative; height: 1.9rem; background: repeating-linear-gradient(to right, #f8f9fb 0, #f8f9fb calc(12.5% - 1px), #e9ebef calc(12.5% - 1px), #e9ebef 12.5%); border-radius: 0.2rem; }
    .gest-hours-off { position: absolute; left: 0.6rem; top: 50%; transform: translateY(-50%); font-size: 0.75rem; color: #9ca3af; }
    .gest-hours-bar { position: absolute; top: 0.2rem; bottom: 0.2rem; display: grid; place-items: center; overflow: hidden; white-space: nowrap; font-size: 0.72rem; font-weight: 600; border-radius: 0.25rem; color: #4c1d95; background: color-mix(in srgb, var(--gest-bar) 22%, white); border: 1px solid color-mix(in srgb, var(--gest-bar) 55%, white); }
    .gest-hours-total { text-align: right; padding-right: 0.6rem; color: #374151; }
    .gest-hours-modal-ctn { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; }
    .gest-hours-modal-bg { position: absolute; inset: 0; background: rgb(17 24 39 / 0.5); }
    .gest-hours-modal { position: relative; width: min(60rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); display: flex; flex-direction: column; background: #fff; border-radius: 0.6rem; box-shadow: 0 20px 50px rgb(0 0 0 / 0.25); font-family: inherit; }
    .gest-hours-modal-head { display: flex; justify-content: space-between; align-items: flex-start; padding: 1.1rem 1.4rem 0.8rem; border-bottom: 1px solid #e5e7eb; }
    .gest-hours-eyebrow { color: var(--gest-accent); font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
    .gest-hours-modal-title { font-size: 1.15rem; font-weight: 700; color: #111827; }
    .gest-hours-modal-email { font-size: 0.75rem; color: #6b7280; }
    .gest-hours-close { color: #9ca3af; }
    .gest-hours-modal-tabs { margin: 0.8rem 1.4rem 0; }
    .gest-hours-modal-body { overflow-y: auto; padding: 0.8rem 1.4rem 1.2rem; flex: 1; min-height: 22rem; }
    .gest-hours-row-edit { grid-template-columns: 9rem 1fr 4rem; padding-left: 0.6rem; }
    .gest-hours-head.gest-hours-row-edit { grid-template-columns: 9rem 1fr 4rem; }
    .gest-hours-edit-day { border-bottom: 1px solid #eef0f3; }
    .gest-hours-edit-day-on { background: #f8f9fb; }
    .gest-hours-day-toggle { display: flex; align-items: center; gap: 0.6rem; font-weight: 500; color: #111827; cursor: pointer; }
    .gest-hours-ranges { display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem 1rem; margin: 0 0.6rem 0.6rem; padding: 0.7rem 0.8rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; }
    .gest-hours-range { display: inline-flex; align-items: center; gap: 0.4rem; color: #9ca3af; }
    .gest-hours-time { border: 1px solid #d1d5db; border-radius: 0.35rem; padding: 0.3rem 1.8rem 0.3rem 0.5rem; font-size: 0.875rem; color: #111827; }
    .gest-hours-remove { color: #dc2626; }
    .gest-hours-add { display: inline-flex; align-items: center; gap: 0.3rem; color: var(--gest-accent); font-weight: 600; font-size: 0.875rem; }
    .gest-hours-modal-foot { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.9rem 1.4rem; border-top: 1px solid #e5e7eb; }
    .gest-hours-week { font-size: 0.875rem; color: #6b7280; }
    .gest-hours-week strong { color: #111827; margin-left: 0.3rem; }
    .gest-hours-error { color: #dc2626; font-size: 0.8rem; flex: 1; text-align: right; }
    .gest-hours-modal-buttons { display: flex; gap: 0.6rem; }
    .gest-hours-btn-light { padding: 0.55rem 2.2rem; border-radius: 0.5rem; color: var(--gest-accent); font-weight: 600; box-shadow: 0 1px 3px rgb(0 0 0 / 0.08); }
    .gest-hours-btn { padding: 0.55rem 2.8rem; border-radius: 0.5rem; background: var(--gest-accent); color: #fff; font-weight: 600; }
    .gest-hours-btn:disabled { opacity: 0.6; }
    .gest-hours-dayview .gest-hours-head { grid-template-columns: 9rem 12rem 1fr 4rem; }
    .gest-hours-dayview .gest-hours-block { grid-template-columns: 9rem 1fr; }
    .gest-hours-dayview .gest-hours-row-sub { grid-template-columns: 12rem 1fr 4rem; }
    /* "Invia info per raggiungermi" next to "Preferenza di contatto" (patient form): on the line of the select. */
    .gest-send-directions { display: flex; align-items: center; gap: 0.6rem; }
    @media (min-width: 768px) { .gest-send-directions { padding-top: 1.75rem; } }
    .gest-send-directions-via { font-size: 0.8rem; color: #6b7280; }
    /* Esercizi: "Edit default template" under "Nuova patologia". */
    .gest-exercises-page .fi-header-actions-ctn .fi-ac { flex-direction: column; align-items: stretch; gap: 0.5rem; }
</style>
