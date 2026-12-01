{{--
    Template editor ("Nuovo modulo"): a contenteditable A4 page with a toolbar.
    Formatting uses the browser's editing commands; the HTML is sanitized on the server
    (App\Support\TemplateHtml) when saved. Placeholders are plain text like {{paziente.nome}}.
--}}
<x-filament-panels::page>
    <script>
        window.gestEditor = function (initialHtml) {
            return {
                range: null,
                source: false,
                dirty: false,
                block: 'p',
                size: '16px',
                color: '#111827',
                menu: null,
                linkUrl: '',
                question: '',

                init() {
                    this.$refs.doc.innerHTML = initialHtml || '<p><br></p>';
                    this.lockFields();
                    this.$refs.doc.addEventListener('click', (event) => this.clickField(event));
                    document.execCommand('defaultParagraphSeparator', false, 'p');
                    document.addEventListener('selectionchange', () => {
                        const selection = window.getSelection();
                        if (selection.rangeCount && this.$refs.doc.contains(selection.anchorNode)) {
                            this.range = selection.getRangeAt(0).cloneRange();
                            this.syncToolbar(selection.anchorNode);
                        }
                    });
                    window.addEventListener('beforeunload', (event) => { if (this.dirty) { event.preventDefault(); } });
                },

                /* Puts the caret back where it was before a select / popover took the focus. */
                restore() {
                    this.$refs.doc.focus();
                    if (this.range) {
                        const selection = window.getSelection();
                        selection.removeAllRanges();
                        selection.addRange(this.range);
                    }
                },

                exec(command, value = null) {
                    if (this.source) { return; }
                    this.restore();
                    document.execCommand('styleWithCSS', false, true);
                    document.execCommand(command, false, value);
                    this.changed();
                },

                setBlock() { this.exec('formatBlock', '<' + this.block + '>'); },

                setSize() {
                    if (this.source) { return; }
                    this.restore();
                    // fontSize only knows sizes 1-7: mark with 7, then turn the marks into px spans.
                    document.execCommand('styleWithCSS', false, false);
                    document.execCommand('fontSize', false, '7');
                    this.$refs.doc.querySelectorAll('font[size="7"]').forEach((font) => {
                        const span = document.createElement('span');
                        span.style.fontSize = this.size;
                        span.innerHTML = font.innerHTML;
                        font.replaceWith(span);
                    });
                    this.changed();
                },

                setColor(value) { this.color = value; this.exec('foreColor', value); },

                insertTable(rows, cols) {
                    const cell = '<td style="width: ' + Math.floor(100 / cols) + '%"><br></td>';
                    const row = '<tr>' + cell.repeat(cols) + '</tr>';
                    this.menu = null;
                    this.exec('insertHTML', '<table><tbody>' + row.repeat(rows) + '</tbody></table><p><br></p>');
                },

                openLink() {
                    const anchor = this.range && this.range.startContainer.parentElement?.closest('a');
                    this.linkUrl = anchor ? anchor.getAttribute('href') : 'https://';
                    this.menu = 'link';
                    this.$nextTick(() => this.$refs.linkInput.focus());
                },

                applyLink() {
                    this.menu = null;
                    const url = this.linkUrl.trim();
                    if (url === '' || url === 'https://') { this.exec('unlink'); return; }
                    if (! /^(https?:|mailto:|tel:)/i.test(url)) { return; }
                    if (this.range && this.range.collapsed) {
                        this.exec('insertHTML', '<a href="' + url.replace(/"/g, '&quot;') + '">' + url.replace(/</g, '&lt;') + '</a>');
                    } else {
                        this.exec('createLink', url);
                    }
                },

                /* Yes/no field: the question typed in the popover, with the two answers. */
                openYesNo() {
                    this.question = '';
                    this.menu = 'yesno';
                    this.$nextTick(() => this.$refs.questionInput.focus());
                },

                insertYesNo() {
                    const question = this.question.trim();
                    if (question === '') { return; }
                    this.menu = null;
                    const text = question.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    this.exec('insertHTML',
                        '<div class="gest-yn" data-field="yesno" data-default="">'
                        + '<p class="gest-yn-question">' + text + '</p>'
                        + '<div class="gest-yn-answers"><span class="gest-yn-answer" data-value="si">Sì</span><span class="gest-yn-answer" data-value="no">No</span></div>'
                        + '</div><p><br></p>');
                    this.lockFields();
                },

                /* NPRS: the 0-10 pain scale; a value clicked becomes the default. */
                insertNprs() {
                    const values = Array.from({ length: 11 }, (_, n) => '<span class="gest-nprs-value" data-value="' + n + '">' + n + '</span>').join('');
                    this.exec('insertHTML',
                        '<div class="gest-nprs" data-field="nprs" data-default="">'
                        + '<p class="gest-nprs-label">Scala NPRS (Numeric Pain Rating Scale):</p>'
                        + '<div class="gest-nprs-values">' + values + '</div>'
                        + '</div><p><br></p>');
                    this.lockFields();
                },

                /* Scelta multipla: a question with a ready-made scale of answers, each with its score. */
                insertChoice(options) {
                    this.menu = null;
                    const buttons = options.map((label, score) =>
                        '<span class="gest-mc-option" data-value="' + score + '">' + label + '<span class="gest-mc-score">' + score + '</span></span>').join('');
                    this.exec('insertHTML',
                        '<div class="gest-mc" data-field="choice" data-default="">'
                        + '<p class="gest-mc-question">Inserisci la domanda</p>'
                        + '<div class="gest-mc-options">' + buttons + '</div>'
                        + '</div><p><br></p>');
                    this.lockFields();
                    // The placeholder question is selected: typing replaces it.
                    const questions = this.$refs.doc.querySelectorAll('.gest-mc-question');
                    const question = questions[questions.length - 1];
                    if (question) {
                        const range = document.createRange();
                        range.selectNodeContents(question);
                        const selection = window.getSelection();
                        selection.removeAllRanges();
                        selection.addRange(range);
                    }
                },

                /* The answers are not typed over: they are clicked. */
                lockFields() {
                    this.$refs.doc.querySelectorAll('.gest-yn-answers, .gest-nprs-values, .gest-mc-options').forEach((answers) => answers.setAttribute('contenteditable', 'false'));
                },

                /* Clicking an answer makes it the default; clicking it again clears it. */
                clickField(event) {
                    const answer = event.target.closest('.gest-yn-answer, .gest-nprs-value, .gest-mc-option');
                    if (! answer || ! this.$refs.doc.contains(answer)) { return; }
                    const kind = ['gest-nprs-value', 'gest-mc-option'].find((name) => answer.classList.contains(name)) ?? 'gest-yn-answer';
                    const [field, item, chosenClass] = {
                        'gest-nprs-value': [answer.closest('.gest-nprs'), '.gest-nprs-value', 'gest-nprs-default'],
                        'gest-mc-option': [answer.closest('.gest-mc'), '.gest-mc-option', 'gest-mc-default'],
                        'gest-yn-answer': [answer.closest('.gest-yn'), '.gest-yn-answer', 'gest-yn-default'],
                    }[kind];
                    const chosen = ! answer.classList.contains(chosenClass);
                    field.querySelectorAll(item).forEach((other) => other.classList.remove(chosenClass));
                    if (chosen) { answer.classList.add(chosenClass); }
                    field.dataset.default = chosen ? answer.dataset.value : '';
                    this.changed();
                },

                insertPlaceholder(key) {
                    this.menu = null;
                    this.exec('insertText', '{' + '{' + key + '}' + '}');
                },

                async paste() {
                    try {
                        const text = await navigator.clipboard.readText();
                        this.exec('insertText', text);
                    } catch (error) {
                        new FilamentNotification().title('Il browser non permette di leggere gli appunti')
                            .body('Usa Ctrl+V (o ⌘+V) direttamente nel documento.').warning().send();
                    }
                },

                toggleSource() {
                    if (this.source) {
                        this.$refs.doc.innerHTML = this.$refs.sourceArea.value;
                        this.lockFields();
                        this.source = false;
                        this.changed();
                    } else {
                        this.$refs.sourceArea.value = this.$refs.doc.innerHTML;
                        this.source = true;
                    }
                },

                syncToolbar(node) {
                    const element = node.nodeType === 1 ? node : node.parentElement;
                    const block = element?.closest('p, h1, h2, h3, h4');
                    if (block) { this.block = block.tagName.toLowerCase(); }
                    if (element) { this.size = Math.round(parseFloat(getComputedStyle(element).fontSize)) + 'px'; }
                },

                /* Remembers where the caret is now (selectionchange fires late after programmatic edits). */
                remember() {
                    const selection = window.getSelection();
                    if (selection.rangeCount && this.$refs.doc.contains(selection.anchorNode)) {
                        this.range = selection.getRangeAt(0).cloneRange();
                    }
                },

                changed() { this.dirty = true; this.remember(); },

                save() {
                    const html = this.source ? this.$refs.sourceArea.value : this.$refs.doc.innerHTML;
                    const wasDirty = this.dirty;
                    this.dirty = false; // a new template redirects to its edit page right after saving
                    this.$wire.save(html).then((saved) => { if (! saved) { this.dirty = wasDirty; } });
                },
            };
        };
    </script>

    <div class="gest-editor" x-data="gestEditor(@js($content))" x-on:gest-editor-save.window="save()" x-on:click.outside="menu = null">
        <div class="gest-editor-name">
            <input type="text" x-ref="name" wire:model="name" placeholder="{{ $this->labels()['name'] }}" maxlength="255" aria-label="{{ $this->labels()['name'] }}" x-on:input="changed()">
            <button type="button" class="gest-editor-pencil" x-on:click="$refs.name.focus()" title="Modifica il nome">
                <x-filament::icon icon="heroicon-s-pencil" class="gest-icon" />
            </button>
            @error('name') <span class="gest-editor-error">{{ $message }}</span> @enderror
        </div>

        <div class="gest-editor-toolbar" wire:ignore x-on:mousedown="if ($event.target.closest('button')) $event.preventDefault()">
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Annulla" x-on:click="exec('undo')"><x-filament::icon icon="heroicon-o-arrow-uturn-left" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Ripeti" x-on:click="exec('redo')"><x-filament::icon icon="heroicon-o-arrow-uturn-right" class="gest-icon" /></button>
            </div>
            <div class="gest-tb-group">
                <select class="gest-tb-select" x-model="block" x-on:change="setBlock()" title="Stile del paragrafo">
                    <option value="p">Paragrafo</option>
                    <option value="h1">Titolo 1</option>
                    <option value="h2">Titolo 2</option>
                    <option value="h3">Titolo 3</option>
                    <option value="h4">Titolo 4</option>
                </select>
                <select class="gest-tb-select gest-tb-select-sm" x-model="size" x-on:change="setSize()" title="Dimensione del testo">
                    @foreach ([10, 11, 12, 14, 16, 18, 20, 24, 28, 32, 36] as $px)
                        <option value="{{ $px }}px">{{ $px }}px</option>
                    @endforeach
                </select>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn gest-tb-strong" title="Grassetto" x-on:click="exec('bold')">B</button>
                <button type="button" class="gest-tb-btn gest-tb-em" title="Corsivo" x-on:click="exec('italic')">I</button>
                <label class="gest-tb-btn gest-tb-color" title="Colore del testo">
                    <span class="gest-tb-color-a" x-bind:style="'border-color:' + color">A</span>
                    <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
                    <input type="color" x-bind:value="color" x-on:input="setColor($event.target.value)">
                </label>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Elenco numerato" x-on:click="exec('insertOrderedList')"><x-filament::icon icon="heroicon-o-numbered-list" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Elenco puntato" x-on:click="exec('insertUnorderedList')"><x-filament::icon icon="heroicon-o-list-bullet" class="gest-icon" /></button>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Allinea a sinistra" x-on:click="exec('justifyLeft')"><x-filament::icon icon="heroicon-o-bars-3-bottom-left" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Centra" x-on:click="exec('justifyCenter')"><x-filament::icon icon="heroicon-o-bars-3" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Allinea a destra" x-on:click="exec('justifyRight')"><x-filament::icon icon="heroicon-o-bars-3-bottom-right" class="gest-icon" /></button>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Riduci rientro" x-on:click="exec('outdent')">
                    <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 5h18M11 10h10M11 14h10M3 19h18M7 9l-3 3 3 3"/></svg>
                </button>
                <button type="button" class="gest-tb-btn" title="Aumenta rientro" x-on:click="exec('indent')">
                    <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 5h18M11 10h10M11 14h10M3 19h18M4 9l3 3-3 3"/></svg>
                </button>
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn" title="Inserisci tabella" x-on:click="menu = menu === 'table' ? null : 'table'">
                        <x-filament::icon icon="heroicon-o-table-cells" class="gest-icon" />
                        <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
                    </button>
                    <div class="gest-tb-menu" x-show="menu === 'table'" x-cloak>
                        <button type="button" x-on:click="insertTable(2, 2)">Tabella 2 × 2</button>
                        <button type="button" x-on:click="insertTable(3, 3)">Tabella 3 × 3</button>
                        <button type="button" x-on:click="insertTable(4, 4)">Tabella 4 × 4</button>
                        <button type="button" x-on:click="insertTable(5, 2)">Tabella 5 × 2</button>
                    </div>
                </div>
            </div>
            <div class="gest-tb-group">
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn" title="Link" x-on:click="openLink()"><x-filament::icon icon="heroicon-o-link" class="gest-icon" /></button>
                    <div class="gest-tb-menu gest-tb-link" x-show="menu === 'link'" x-cloak>
                        <input type="url" x-ref="linkInput" x-model="linkUrl" placeholder="https://..." x-on:keydown.enter.prevent="applyLink()">
                        <button type="button" class="gest-tb-apply" x-on:click="applyLink()">Applica</button>
                    </div>
                </div>
            </div>
            @if ($this->evaluationTools())
            <div class="gest-tb-group">
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn gest-tb-text" title="Domanda con risposta Sì / No" x-on:click="openYesNo()">SI/NO</button>
                    <div class="gest-tb-menu gest-tb-link gest-tb-question" x-show="menu === 'yesno'" x-cloak>
                        <input type="text" x-ref="questionInput" x-model="question" maxlength="500" placeholder="Scrivi la domanda…" aria-label="Domanda" x-on:keydown.enter.prevent="insertYesNo()">
                        <button type="button" class="gest-tb-apply" x-on:click="insertYesNo()" x-bind:disabled="question.trim() === ''">Inserisci</button>
                    </div>
                </div>
                <button type="button" class="gest-tb-btn gest-tb-text" title="Scala del dolore NPRS (0-10)" x-on:click="insertNprs()">NPRS</button>
            </div>
            <div class="gest-tb-group">
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn gest-tb-text" x-bind:class="menu === 'choice' && 'gest-tb-on'" x-on:click="menu = menu === 'choice' ? null : 'choice'">
                        Scelta Multipla <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
                    </button>
                    <div class="gest-tb-menu gest-tb-choices" x-show="menu === 'choice'" x-cloak>
                        <button type="button" x-on:click="insertChoice(['Mai', 'Raramente', 'Qualche volta', 'Spesso', 'Sempre'])">0-4 (Mai → Sempre)</button>
                        <button type="button" disabled title="In arrivo">0-5 (Mai → Quasi sempre → Sempre)</button>
                        <button type="button" disabled title="In arrivo">Frequenza (0-4)</button>
                        <button type="button" disabled title="In arrivo">Intensità (0-4)</button>
                        <hr>
                        <button type="button" disabled title="In arrivo">Personalizzata…</button>
                    </div>
                </div>
            </div>
            @endif
            @if ($this->placeholders())
            <div class="gest-tb-group">
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn gest-tb-text" x-on:click="menu = menu === 'placeholder' ? null : 'placeholder'">
                        Inserisci placeholder <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
                    </button>
                    <div class="gest-tb-menu gest-tb-placeholders" x-show="menu === 'placeholder'" x-cloak>
                        @foreach ($this->placeholders() as $group => $items)
                            <div class="gest-tb-menu-group">{{ $group }}</div>
                            @foreach ($items as $key => $label)
                                <button type="button" x-on:click="insertPlaceholder(@js($key))">{{ $label }} <code>{{ '{'.'{'.$key.'}'.'}' }}</code></button>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn gest-tb-text" title="Incolla dagli appunti" x-on:click="paste()">Incolla</button>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Codice HTML" x-bind:class="source && 'gest-tb-on'" x-on:click="toggleSource()"><x-filament::icon icon="heroicon-o-code-bracket" class="gest-icon" /></button>
            </div>
        </div>

        <div class="gest-editor-canvas" wire:ignore>
            <div class="gest-editor-page">
                <div x-ref="doc" x-show="! source" class="gest-editor-doc" contenteditable="true" spellcheck="true" x-on:input="changed()" x-on:keyup="remember()" x-on:mouseup="remember()" aria-label="{{ $this->labels()['name'] }}: contenuto"></div>
                <textarea x-ref="sourceArea" x-show="source" x-cloak class="gest-editor-source" spellcheck="false" x-on:input="changed()"></textarea>
            </div>
        </div>
    </div>
</x-filament-panels::page>
