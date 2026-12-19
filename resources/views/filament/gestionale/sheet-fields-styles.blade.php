{{-- CSS of the fields of the evaluation sheets (SI/NO, Totale, Sezione, Scelta multipla, NPRS): included in
     the panel theme and in the public questionnaire page (resources/views/questionnaire.blade.php). --}}
    /* SI/NO field of the evaluation sheets (editor and preview) */
    .gest-yn { margin: 0.75rem 0; padding: 0.7rem 0.9rem; border: 1px solid transparent; border-left: 3px solid #3b82f6; border-radius: 0.3rem; background: #f6f7f9; }
    .gest-editor-doc .gest-yn:focus-within, .gest-editor-doc .gest-yn:hover { border-color: #93c5fd; border-left-color: #3b82f6; }
    .gest-yn .gest-yn-question { margin: 0 0 0.5rem; font-size: 0.9rem; color: #111827; }
    .gest-yn-answers { display: flex; gap: 0.4rem; user-select: none; }
    .gest-yn-answer { display: inline-flex; align-items: center; justify-content: center; min-width: 3rem; padding: 0.2rem 0.8rem; border: 1px solid #d1d5db; border-radius: 0.2rem; background: #fff; color: #111827; font-size: 0.8rem; font-weight: 600; }
    .gest-editor-doc .gest-yn-answer { cursor: pointer; }
    .gest-editor-doc .gest-yn-answer:hover { border-color: #3b82f6; background: #eff6ff; }
    .gest-yn-answer.gest-yn-default, .gest-editor-doc .gest-yn-answer.gest-yn-default:hover { border-color: #3b82f6; background: #3b82f6; color: #fff; }
    /* "Totale" of a scored sheet */
    .gest-total { display: flex; justify-content: space-between; align-items: center; margin: 1.5rem 0.4rem; padding: 0.6rem 0.9rem; border: 1px solid #9ca3af; border-radius: 0.3rem; background: #f3f4f6; box-shadow: 0 1px 2px #0000001a; }
    .gest-total-label { font-size: 0.9rem; font-weight: 600; color: #374151; }
    .gest-total-value { font-size: 1.1rem; font-weight: 700; color: #111827; }
    /* "Sezione": its elements, then its "Totale" */
    .gest-section { margin: 1.25rem 0; }
    .gest-section .gest-total { margin: 0.6rem 0 0; }
    .gest-editor-doc .gest-section-body { min-height: 2.6rem; padding: 0.45rem 0.9rem; border: 1px solid #e5e7eb; border-radius: 0.3rem; }
    .gest-editor-doc .gest-section-body:focus-within { border-color: #93c5fd; }
    .gest-section-body > p:only-child:has(> br:only-child)::before { content: "Inserisci qui altri elementi di valutazione..."; font-style: italic; color: #111827; pointer-events: none; }
    .gest-editor-doc .gest-total { user-select: none; }
    /* Scelta multipla */
    .gest-mc { margin: 0.75rem 0; padding: 0.7rem 0.9rem; border: 1px solid transparent; border-left: 3px solid #3b82f6; border-radius: 0.3rem; background: #f6f7f9; }
    .gest-editor-doc .gest-mc:focus-within, .gest-editor-doc .gest-mc:hover { border-color: #93c5fd; border-left-color: #3b82f6; }
    .gest-mc .gest-mc-question { margin: 0 0 0.5rem; font-size: 0.9rem; color: #111827; }
    .gest-mc-options { display: flex; flex-wrap: wrap; gap: 0.4rem; user-select: none; }
    .gest-mc-option { position: relative; display: inline-flex; align-items: center; padding: 0.2rem 0.5rem; border: 1px solid #d1d5db; border-radius: 0.2rem; background: #fff; color: #111827; font-size: 0.8rem; }
    .gest-mc-score { position: absolute; top: -0.45rem; right: -0.4rem; min-width: 0.85rem; height: 0.85rem; padding: 0 0.15rem; border-radius: 999px; background: #fff; border: 1px solid #e5e7eb; color: #6b7280; font-size: 0.55rem; line-height: 0.75rem; text-align: center; }
    .gest-editor-doc .gest-mc-option { cursor: pointer; }
    .gest-editor-doc .gest-mc-option:hover { border-color: #3b82f6; background: #eff6ff; }
    .gest-mc-option.gest-mc-default, .gest-editor-doc .gest-mc-option.gest-mc-default:hover { border-color: #3b82f6; background: #3b82f6; color: #fff; font-weight: 600; }
    .gest-mc-option.gest-mc-default .gest-mc-score { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    /* NPRS pain scale (0-10) */
    .gest-nprs { margin: 0.75rem 0; padding: 0.75rem 0.9rem; border-left: 3px solid #65a30d; border-radius: 0.3rem; background: #f6f7f9; }
    .gest-nprs .gest-nprs-label { margin: 0 0 0.6rem; font-size: 0.9rem; color: #111827; }
    /* VAS (e.g. KJOC): a line from 0 to 10, the X where it is clicked, the two ends below. */
    .gest-vas { margin-top: 0.4rem; padding: 0 0.6rem; }
    .gest-vas-line { position: relative; height: 2.4rem; cursor: default; outline: none; }
    .gest-scale-edit .gest-vas-line, .gest-scale-patient .gest-vas-line { cursor: crosshair; }
    .gest-vas-line::before { content: ""; position: absolute; left: 0; right: 0; top: 50%; border-top: 2px solid #374151; }
    .gest-vas-line::after { content: ""; position: absolute; left: 0; right: 0; top: calc(50% - 0.5rem); height: 1rem; border-left: 2px solid #374151; border-right: 2px solid #374151; }
    .gest-vas-line:focus-visible { box-shadow: 0 0 0 2px #65a30d; border-radius: 0.3rem; }
    .gest-vas-x { position: absolute; top: 50%; transform: translate(-50%, -52%); font-size: 1.5rem; font-weight: 700; line-height: 1; color: #dc2626; pointer-events: none; }
    .gest-vas-ends { display: flex; justify-content: space-between; gap: 1.5rem; font-size: 0.8rem; color: #4b5563; line-height: 1.3; }
    .gest-vas-ends span:last-child { text-align: right; }
    .gest-vas-ends span { max-width: 45%; }
    .gest-vas-value { margin: 0.4rem 0 0; font-size: 0.85rem; color: #374151; }
    .gest-nprs-values { display: flex; flex-wrap: wrap; gap: 0.45rem; user-select: none; }
    .gest-nprs-value { display: inline-flex; align-items: center; justify-content: center; width: 2.2rem; height: 2.2rem; border: 1px solid #e5e7eb; border-radius: 0.3rem; background: #fff; color: #111827; font-size: 0.85rem; }
    .gest-editor-doc .gest-nprs-value { cursor: pointer; }
    .gest-editor-doc .gest-nprs-value:hover { border-color: #65a30d; background: #ecfccb; }
    .gest-nprs-value.gest-nprs-default, .gest-editor-doc .gest-nprs-value.gest-nprs-default:hover { border-color: #65a30d; background: #6aa84f; color: #fff; font-weight: 700; box-shadow: 0 1px 3px #0000002e; }
    /* Scale di valutazione (filament.gestionale.scales.scale) */
    .gest-scale button.gest-yn-answer, .gest-scale button.gest-nprs-value, .gest-scale button.gest-mc-option { font: inherit; cursor: pointer; }
    .gest-scale button.gest-yn-answer { font-size: 0.8rem; font-weight: 600; }
    .gest-scale button.gest-nprs-value { font-size: 0.85rem; }
    .gest-scale button.gest-yn-answer:not(.gest-yn-default):hover, .gest-scale button.gest-mc-option:not(.gest-mc-default):hover { border-color: #3b82f6; background: #eff6ff; }
    .gest-scale button.gest-nprs-value:not(.gest-nprs-default):hover { border-color: #65a30d; background: #ecfccb; }
    .gest-scale .gest-missing { border-color: #fca5a5; background: #fef2f2; }
    .gest-scale-hint { margin: 0.5rem 0 0; font-size: 0.8rem; color: #6b7280; white-space: pre-line; }
    .gest-scale-therapist { margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px dashed #d1d5db; }
    .gest-scale-therapist h3 { display: flex; align-items: center; gap: 0.5rem; margin: 0 0 0.25rem; font-size: 1rem; font-weight: 700; color: #111827; }
    .gest-scale-therapist h3 span { padding: 0.1rem 0.5rem; border-radius: 9999px; background: #fef3c7; color: #92400e; font-size: 0.7rem; font-weight: 600; }
    .gest-scale-therapist .gest-total { margin: 0.75rem 0; }
    .gest-total-value small { font-size: 0.8rem; font-weight: 500; color: #6b7280; }
    .gest-scale-notes { margin: 1rem 0; font-size: 0.9rem; }
    .gest-scale-section { margin: 1.25rem 0 0.5rem; font-size: 0.9rem; font-weight: 600; color: #374151; }
    .gest-scale-domains { border: 1px solid #d1d5db; border-radius: 0.4rem; background: #f9fafb; }
    .gest-total + .gest-scale-domains { margin-top: 0.6rem; }
    .gest-scale-therapist-note { margin-top: 1.2rem; padding: 0.6rem 0.8rem; border: 1px solid #fcd34d; border-radius: 0.4rem; background: #fffbeb; color: #78350f; font-size: 0.85rem; }
    .gest-scale-therapist-note p { margin: 0; }
    .gest-scale-therapist-note p + p { margin-top: 0.5rem; }
    .gest-scale-total-note { margin: 0.5rem 0.4rem 1.2rem; color: #4b5563; font-size: 0.85rem; }
    .gest-scale-measure-field { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.4rem; }
    .gest-scale-measure-field input { width: 7rem; padding: 0.35rem 0.55rem; border: 1px solid #d1d5db; border-radius: 0.3rem; background: #fff; font: inherit; text-align: right; }
    .gest-scale-measure-field input:focus { outline: 2px solid #6366f1; outline-offset: 0; border-color: #6366f1; }
    .gest-scale-measure-field span { color: #4b5563; font-size: 0.9em; }
    .gest-scale-measure-empty { display: inline-block; width: 7rem; height: 1.9rem; border: 1px dashed #9ca3af; border-radius: 0.3rem; background: #fff; }
    .gest-scale-domain { display: flex; justify-content: space-between; gap: 1rem; padding: 0.45rem 0.8rem; border-bottom: 1px solid #e5e7eb; font-size: 0.9rem; }
    .gest-scale-domain strong small { font-weight: 400; color: #6b7280; }
    .gest-scale-domains-note { margin: 0; padding: 0.45rem 0.8rem; font-size: 0.8rem; color: #6b7280; }
    .gest-scale-instructions { margin: 0 0 1rem; font-size: 0.9rem; color: #4b5563; }
    /* A single line break in the instructions goes to a new line. */
    .gest-scale-instructions p { margin: 0; white-space: pre-line; }
    .gest-scale-description { font-size: 0.9rem; line-height: 1.5; color: #374151; }
    .gest-scale-description dl { display: grid; gap: 0.35rem; margin: 0 0 1rem; padding: 0.75rem 0.9rem; border-radius: 0.4rem; background: #f3f4f6; }
    .gest-scale-description dl > div { display: grid; grid-template-columns: 8.5rem 1fr; gap: 0.75rem; }
    /* A thin grey line between the lines. */
    .gest-scale-description dl > div + div { padding-top: 0.35rem; border-top: 1px solid #d1d5db; }
    /* The same violet as the header band of the modals (--gest-accent). */
    .gest-scale-description dt { font-weight: 600; color: var(--gest-accent, #4f46e5); }
    .gest-scale-description dd { margin: 0; }
    .gest-scale-description p { margin: 0 0 0.75rem; }
    .gest-scale-description p:last-child { margin-bottom: 0; }
    .gest-scale-description-empty { color: #6b7280; font-style: italic; }
    .gest-scale-instructions p + p { margin-top: 0.6rem; }
    .gest-scale-stacked .gest-mc-options { flex-direction: column; align-items: stretch; }
    .gest-scale-stacked .gest-mc-option { text-align: left; }
    .gest-scale-intro { margin: 0.2rem 0 0.6rem; padding-left: 1.2rem; font-size: 0.85rem; color: #4b5563; list-style: disc; }
    .gest-scale-group { margin: 0.6rem 0 0.35rem; font-size: 0.9rem; }
    .gest-scale-or { margin: 0.6rem 0 0; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280; }
    .gest-scale-points { margin-left: 0.3rem; font-size: 0.75em; opacity: 0.75; }
    .gest-scale-text textarea { display: block; box-sizing: border-box; width: 100%; margin-top: 0.4rem; padding: 0.5rem 0.7rem; border: 1px solid #d1d5db; border-radius: 0.4rem; background: #fff; font: inherit; font-size: 0.9rem; }
    .gest-scale-text-answer { margin: 0.3rem 0 0; white-space: pre-line; }
    .gest-scale-text-empty { height: 4rem; margin-top: 0.4rem; border: 1px dashed #d1d5db; border-radius: 0.4rem; background: #fff; }
    .gest-scale-notes p { margin: 0.3rem 0 0; white-space: pre-line; }
    .gest-scale-notes-actions { display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.5rem; }
    .gest-scale-notes textarea { display: block; box-sizing: border-box; width: 100%; margin-top: 0.4rem; padding: 0.5rem 0.7rem; border: 1px solid #d1d5db; border-radius: 0.4rem; font: inherit; font-size: 0.9rem; }
    .gest-scale-interpretation h4 { margin: 1.25rem 0 0.5rem; font-size: 0.95rem; font-weight: 700; text-transform: uppercase; color: #111827; }
    .gest-scale-interpretation p { margin: 0.4rem 0; padding: 0.5rem 0.75rem; border: 1px solid transparent; border-radius: 0.35rem; font-size: 0.9rem; line-height: 1.45; }
    .gest-scale-interpretation p.gest-scale-range-on { border-color: #3b82f6; background: #eff6ff; }
    .gest-scale-interpretation p.gest-scale-no-bands { color: #374151; }
    .gest-scale-interpretation p.gest-scale-reading { margin-top: 0.75rem; border-color: #e5e7eb; background: #f9fafb; color: #374151; }
    /* "Tabs" of the exercise sheets: tabs on top of a box of text, one text per tab */
    .gest-tabbox { margin: 1rem 0; }
    .gest-tabbox-bar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.2rem; user-select: none; }
    .gest-tabbox-tab { position: relative; display: inline-flex; align-items: center; gap: 0.3rem; margin-bottom: -1px; padding: 0.3rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.35rem 0.35rem 0 0; background: #f3f4f6; color: #4b5563; font-size: 0.875rem; cursor: pointer; }
    .gest-tabbox-tab-on { background: #fff; color: #111827; font-weight: 600; border-bottom-color: #fff; z-index: 1; }
    .gest-tabbox-name { min-width: 1.5rem; outline: none; cursor: pointer; }
    .gest-tabbox-name[contenteditable="true"] { cursor: text; border-bottom: 1px dashed #9ca3af; }
    .gest-tabbox-close { display: none; color: #9ca3af; font-size: 0.95rem; line-height: 1; cursor: pointer; }
    .gest-editor-doc .gest-tabbox-tab:hover .gest-tabbox-close, .gest-editor-doc .gest-tabbox-tab-on .gest-tabbox-close { display: inline; }
    .gest-tabbox-close:hover { color: #dc2626; }
    .gest-tabbox-add { display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; margin-bottom: -1px; padding: 0.3rem 0.6rem; border: 1px dashed #d1d5db; border-radius: 0.35rem 0.35rem 0 0; color: #4f46e5; font-weight: 700; cursor: pointer; }
    .gest-tabbox-add:hover { background: #eef2ff; border-color: #a5b4fc; }
    .gest-tabbox-panel { display: none; min-height: 2.4rem; padding: 0.45rem 0.9rem; border: 1px solid #d1d5db; border-radius: 0 0.35rem 0.35rem 0.35rem; }
    .gest-tabbox-panel-on { display: block; }
    .gest-tabbox-panel > p { margin: 0.25rem 0; }
    .gest-editor-doc .gest-tabbox-panel:focus-within { border-color: #93c5fd; }
