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
    .gest-nprs-values { display: flex; flex-wrap: wrap; gap: 0.45rem; user-select: none; }
    .gest-nprs-value { display: inline-flex; align-items: center; justify-content: center; width: 2.2rem; height: 2.2rem; border: 1px solid #e5e7eb; border-radius: 0.3rem; background: #fff; color: #111827; font-size: 0.85rem; }
    .gest-editor-doc .gest-nprs-value { cursor: pointer; }
    .gest-editor-doc .gest-nprs-value:hover { border-color: #65a30d; background: #ecfccb; }
    .gest-nprs-value.gest-nprs-default, .gest-editor-doc .gest-nprs-value.gest-nprs-default:hover { border-color: #65a30d; background: #6aa84f; color: #fff; font-weight: 700; box-shadow: 0 1px 3px #0000002e; }
