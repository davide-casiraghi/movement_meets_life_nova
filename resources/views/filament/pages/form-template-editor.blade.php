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
                highlight: '#fde047',
                menu: null,
                linkUrl: '',
                question: '',
                custom: null,
                image: null,
                painter: null,
                selectedImage: null,
                // Bold / italic / underline where the caret is: the buttons show them as pressed.
                formats: { bold: false, italic: false, underline: false },

                init() {
                    this.$refs.doc.innerHTML = initialHtml || '<p><br></p>';
                    this.lockFields();
                    this.updateTotals();
                    this.$refs.doc.addEventListener('click', (event) => this.clickField(event));
                    this.$refs.doc.addEventListener('keydown', (event) => {
                        const name = event.target.closest?.('.gest-tabbox-name');
                        if (! name || event.key !== 'Enter') { return; }
                        event.preventDefault();
                        name.blur();
                        this.caretInPanel(name.closest('.gest-tabbox'));
                    });
                    this.$refs.doc.addEventListener('mouseup', () => setTimeout(() => this.applyPainter(), 0));
                    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') { this.painter = null; } });
                    document.execCommand('defaultParagraphSeparator', false, 'p');
                    document.addEventListener('selectionchange', () => {
                        const selection = window.getSelection();
                        if (selection.rangeCount && this.$refs.doc.contains(selection.anchorNode)) {
                            this.range = selection.getRangeAt(0).cloneRange();
                            this.syncToolbar(selection.anchorNode);
                        }
                    });
                    window.addEventListener('beforeunload', (event) => { if (this.dirty) { event.preventDefault(); } });
                    // Automatic save of the changes (a patient's evaluation): only when something changed.
                    const autosave = @js($this->autosaveSeconds());
                    if (autosave) {
                        setInterval(() => { if (this.dirty && ! this.saving && this.menu === null) { this.save(true); } }, autosave * 1000);
                    }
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
                    this.syncFormats();
                },

                syncFormats() {
                    for (const command of Object.keys(this.formats)) { this.formats[command] = document.queryCommandState(command); }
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

                /* Evidenziatore: a colour behind the text selected (null takes it away). */
                setHighlight(value) {
                    this.menu = null;
                    if (value) { this.highlight = value; }
                    this.exec('hiliteColor', value ?? 'transparent');
                },

                /*
                 * "Copia formattazione": reads the formatting where the caret is (bold, italic,
                 * underline, strikethrough, colour, size); the next text selected gets it.
                 */
                togglePainter() {
                    if (this.painter) { this.painter = null; return; }
                    if (this.source || ! this.range) { return; }
                    const node = this.range.startContainer;
                    const element = node.nodeType === 1 ? node : node.parentElement;
                    if (! element || ! this.$refs.doc.contains(element)) { return; }
                    const style = getComputedStyle(element);
                    const decoration = style.textDecorationLine;
                    this.painter = {
                        bold: Number(style.fontWeight) >= 600 || style.fontWeight === 'bold',
                        italic: style.fontStyle === 'italic',
                        underline: decoration.includes('underline'),
                        strikeThrough: decoration.includes('line-through'),
                        color: style.color,
                        size: Math.round(parseFloat(style.fontSize)) + 'px',
                    };
                },

                applyPainter() {
                    const painter = this.painter;
                    const selection = window.getSelection();
                    if (! painter || ! selection.rangeCount || selection.isCollapsed || ! this.$refs.doc.contains(selection.anchorNode)) { return; }
                    this.painter = null;
                    this.range = selection.getRangeAt(0).cloneRange();
                    this.exec('removeFormat');
                    for (const command of ['bold', 'italic', 'underline', 'strikeThrough']) {
                        if (document.queryCommandState(command) !== painter[command]) { this.exec(command); }
                    }
                    // Colour and size are set whenever the text does not have them yet (also back to the normal ones).
                    const current = () => {
                        const node = window.getSelection().getRangeAt(0).startContainer;
                        const element = node.nodeType === 1 ? node : node.parentElement;
                        return getComputedStyle(element.closest('span, font, b, strong, i, em, u, s, p, h1, h2, h3, h4, li, td, th, div') ?? element);
                    };
                    if (current().color !== painter.color) { this.exec('foreColor', painter.color); }
                    // The size is checked on every piece of the selection: one larger word inside is enough to apply it.
                    const range = window.getSelection().getRangeAt(0);
                    const sizes = new Set();
                    const walker = document.createTreeWalker(range.commonAncestorContainer.nodeType === 1 ? range.commonAncestorContainer : range.commonAncestorContainer.parentElement, NodeFilter.SHOW_TEXT);
                    for (let text = walker.nextNode(); text; text = walker.nextNode()) {
                        if (range.intersectsNode(text) && text.data.trim() !== '') { sizes.add(Math.round(parseFloat(getComputedStyle(text.parentElement).fontSize)) + 'px'); }
                    }
                    if (sizes.size !== 1 || ! sizes.has(painter.size)) { this.size = painter.size; this.remember(); this.setSize(); }
                },

                /* "Linea orizzontale": an <hr>, outside any SI/NO, NPRS or scelta multipla field. */
                insertRule() {
                    this.leaveField();
                    this.menu = null;
                    this.exec('insertHTML', '<hr><p><br></p>');
                },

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
                    this.leaveField();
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
                    this.leaveField();
                    const values = Array.from({ length: 11 }, (_, n) => '<span class="gest-nprs-value" data-value="' + n + '">' + n + '</span>').join('');
                    this.exec('insertHTML',
                        '<div class="gest-nprs" data-field="nprs" data-default="">'
                        + '<p class="gest-nprs-label">Scala NPRS (Numeric Pain Rating Scale):</p>'
                        + '<div class="gest-nprs-values">' + values + '</div>'
                        + '</div><p><br></p>');
                    this.lockFields();
                },

                /* Scelta multipla: a question with a ready-made scale of answers, each with its score. */
                insertChoice(options, title = 'Inserisci la domanda') {
                    this.insertChoiceField(title, options.map((label, score) => ({ label, value: String(score), score: true })), true);
                },

                /*
                 * "Sezione": a box for SI/NO, NPRS, scelta multipla or text, closed by its
                 * "Totale" (SI = 1, the NPRS value, the score of the answer chosen).
                 */
                insertSection() {
                    this.leaveField(true);
                    this.menu = null;
                    this.exec('insertHTML',
                        '<div class="gest-section" data-field="section">'
                        + '<div class="gest-section-body"><p><br></p></div>'
                        + '<div class="gest-total" data-field="total"><span class="gest-total-label">Totale:</span><span class="gest-total-value">0</span></div>'
                        + '</div><p><br></p>');
                    this.lockFields();
                    // The caret goes inside the new section, ready for its elements.
                    const bodies = this.$refs.doc.querySelectorAll('.gest-section-body');
                    const body = bodies[bodies.length - 1];
                    if (body?.firstElementChild) {
                        const range = document.createRange();
                        range.setStart(body.firstElementChild, 0);
                        range.collapse(true);
                        const selection = window.getSelection();
                        selection.removeAllRanges();
                        selection.addRange(range);
                        this.range = range.cloneRange();
                    }
                },

                /*
                 * "Tabs": a box of text with tabs on top. A tab is renamed by clicking its name,
                 * "+" adds a tab before it; the tab clicked shows its own text.
                 */
                insertTabs() {
                    this.leaveTabs();
                    this.menu = null;
                    this.exec('insertHTML', '<div class="gest-tabbox" data-field="tabs"><div class="gest-tabbox-panel gest-tabbox-panel-on"><p><br></p></div></div><p><br></p>');
                    // The bar is added afterwards: insertHTML would drop the names of the tabs.
                    const box = [...this.$refs.doc.querySelectorAll('.gest-tabbox')].find((tabs) => ! tabs.querySelector(':scope > .gest-tabbox-bar'));
                    if (! box) { return; }
                    box.insertAdjacentHTML('afterbegin', '<div class="gest-tabbox-bar">' + this.tabHtml('Scheda 1', true) + '<span class="gest-tabbox-add" title="Aggiungi una linguetta">+</span></div>');
                    this.lockFields();
                    this.renameTab(box.querySelector('.gest-tabbox-name'));
                    this.changed();
                },

                /*
                 * "Insert template" (exercise sheets): the default template of the Esercizi at the
                 * top of the page, before the text already written (an empty page gets just the template).
                 */
                async insertTemplate() {
                    this.menu = null;
                    const html = await this.$wire.defaultTemplate();
                    if (! html) { return; }
                    const doc = this.$refs.doc;
                    const empty = doc.innerText.trim() === '' && ! doc.querySelector('img, table, hr, [data-field]');
                    if (empty) { doc.innerHTML = html; } else { doc.insertAdjacentHTML('afterbegin', html); }
                    this.lockFields();
                    doc.scrollTop = 0;
                    this.changed();
                },

                tabHtml(name, on) {
                    return '<span class="gest-tabbox-tab' + (on ? ' gest-tabbox-tab-on' : '') + '"><span class="gest-tabbox-name">' + name + '</span><span class="gest-tabbox-close" title="Elimina la linguetta">×</span></span>';
                },

                /* A new tab (and its text) goes in the tabs box before its "+" (or after the box with the caret). */
                leaveTabs() {
                    const node = this.range?.startContainer;
                    const element = node && (node.nodeType === 1 ? node : node.parentElement);
                    let tabs = element?.closest('.gest-tabbox');
                    while (tabs?.parentElement?.closest('.gest-tabbox')) { tabs = tabs.parentElement.closest('.gest-tabbox'); }
                    if (! tabs || ! this.$refs.doc.contains(tabs)) { this.leaveField(true); return; }
                    let after = tabs.nextElementSibling;
                    if (! after || after.matches('[data-field]')) {
                        after = document.createElement('p');
                        after.innerHTML = '<br>';
                        tabs.after(after);
                    }
                    const range = document.createRange();
                    range.setStart(after, 0);
                    range.collapse(true);
                    this.range = range;
                },

                addTab(box) {
                    const count = box.querySelectorAll('.gest-tabbox-tab').length;
                    box.querySelector('.gest-tabbox-add').insertAdjacentHTML('beforebegin', this.tabHtml('Scheda ' + (count + 1), false));
                    const panel = document.createElement('div');
                    panel.className = 'gest-tabbox-panel';
                    panel.innerHTML = '<p><br></p>';
                    box.appendChild(panel);
                    this.lockFields();
                    const tabs = box.querySelectorAll('.gest-tabbox-tab');
                    this.showTab(tabs[tabs.length - 1]);
                    this.renameTab(tabs[tabs.length - 1].querySelector('.gest-tabbox-name'));
                    this.changed();
                },

                /* The tab clicked shows its text; the others hide theirs. */
                showTab(tab) {
                    const box = tab.closest('.gest-tabbox');
                    const tabs = [...box.querySelector('.gest-tabbox-bar').querySelectorAll('.gest-tabbox-tab')];
                    const panels = [...box.children].filter((child) => child.classList.contains('gest-tabbox-panel'));
                    const index = tabs.indexOf(tab);
                    tabs.forEach((other, i) => other.classList.toggle('gest-tabbox-tab-on', i === index));
                    panels.forEach((panel, i) => panel.classList.toggle('gest-tabbox-panel-on', i === index));
                },

                /* The name of the tab, editable and selected, ready to be typed over (until it loses the focus). */
                renameTab(name) {
                    if (! name) { return; }
                    name.setAttribute('contenteditable', 'true');
                    name.addEventListener('blur', () => {
                        name.setAttribute('contenteditable', 'false');
                        if (name.textContent.trim() === '') { name.textContent = 'Scheda'; this.changed(); }
                    }, { once: true });
                    name.focus();
                    const range = document.createRange();
                    range.selectNodeContents(name);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                },

                /* The caret at the end of the text of the tab shown. */
                caretInPanel(box) {
                    const panel = box?.querySelector(':scope > .gest-tabbox-panel-on');
                    if (! panel) { return; }
                    this.$refs.doc.focus();
                    const range = document.createRange();
                    range.selectNodeContents(panel.lastElementChild ?? panel);
                    range.collapse(false);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                    this.range = range.cloneRange();
                },

                removeTab(tab) {
                    const box = tab.closest('.gest-tabbox');
                    const tabs = [...box.querySelector('.gest-tabbox-bar').querySelectorAll('.gest-tabbox-tab')];
                    const panels = [...box.children].filter((child) => child.classList.contains('gest-tabbox-panel'));
                    const index = tabs.indexOf(tab);
                    const panel = panels[index];
                    const written = panel && panel.textContent.trim() !== '';
                    if (written && ! window.confirm('Eliminare la linguetta "' + tab.textContent.replace('×', '').trim() + '" e il suo testo?')) { return; }
                    if (tabs.length === 1) {
                        box.remove();
                    } else {
                        tab.remove();
                        panel?.remove();
                        this.showTab(tabs[index === 0 ? 1 : index - 1]);
                    }
                    this.changed();
                },

                /* Every box has one tab shown (and one panel per tab). */
                fixTabs() {
                    this.$refs.doc.querySelectorAll('.gest-tabbox').forEach((box) => {
                        const tabs = [...box.querySelector('.gest-tabbox-bar')?.querySelectorAll('.gest-tabbox-tab') ?? []];
                        if (tabs.length === 0) { return; }
                        const panels = [...box.children].filter((child) => child.classList.contains('gest-tabbox-panel'));
                        for (let i = panels.length; i < tabs.length; i++) {
                            const panel = document.createElement('div');
                            panel.className = 'gest-tabbox-panel';
                            panel.innerHTML = '<p><br></p>';
                            box.appendChild(panel);
                        }
                        this.showTab(tabs.find((tab) => tab.classList.contains('gest-tabbox-tab-on')) ?? tabs[0]);
                    });
                },

                /*
                 * Every "Totale" adds up the answers chosen in its section (a "Totale" outside a
                 * section: the ones outside any section). SI counts 1, NO 0; NPRS and scelta
                 * multipla count their value when it is a number.
                 */
                updateTotals() {
                    this.$refs.doc.querySelectorAll('.gest-total').forEach((total) => {
                        const section = total.closest('.gest-section');
                        const fields = [...(section ?? this.$refs.doc).querySelectorAll('[data-field="yesno"], [data-field="nprs"], [data-field="choice"]')]
                            .filter((field) => section || ! field.closest('.gest-section'));
                        const sum = fields.reduce((sum, field) => {
                            const value = field.dataset.default ?? '';
                            if (field.dataset.field === 'yesno') { return sum + (value === 'si' ? 1 : 0); }
                            return /^-?\d+(\.\d+)?$/.test(value.trim()) ? sum + Number(value) : sum;
                        }, 0);
                        const shown = String(Math.round(sum * 100) / 100);
                        const value = total.querySelector('.gest-total-value');
                        if (value && value.textContent !== shown) { value.textContent = shown; }
                    });
                },

                /* Builds the field: each answer with its value (and its score badge when it has one). */
                insertChoiceField(title, answers, selectQuestion) {
                    this.leaveField();
                    this.menu = null;
                    const escape = (text) => String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                    const buttons = answers.map((answer) =>
                        '<span class="gest-mc-option" data-value="' + escape(answer.value) + '">' + escape(answer.label)
                        + (answer.score ? '<span class="gest-mc-score">' + escape(answer.value) + '</span>' : '') + '</span>').join('');
                    this.exec('insertHTML',
                        '<div class="gest-mc" data-field="choice" data-default="">'
                        + '<p class="gest-mc-question">' + escape(title) + '</p>'
                        + '<div class="gest-mc-options">' + buttons + '</div>'
                        + '</div><p><br></p>');
                    this.lockFields();
                    if (! selectQuestion) { return; }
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

                /* "Personalizzata…": the question and its answers typed in a dialog. */
                openCustomChoice() {
                    this.menu = null;
                    this.custom = { question: '', answers: [{ text: '', value: '' }, { text: '', value: '' }], error: '' };
                    this.$nextTick(() => this.$refs.customQuestion.focus());
                },

                addCustomAnswer() {
                    this.custom.answers.push({ text: '', value: '' });
                    this.$nextTick(() => { const inputs = this.$refs.customDialog.querySelectorAll('.gest-cc-answer-text'); inputs[inputs.length - 1]?.focus(); });
                },

                insertCustomChoice() {
                    const question = this.custom.question.trim();
                    const answers = this.custom.answers
                        .filter((answer) => answer.text.trim() !== '')
                        .map((answer) => {
                            const value = String(answer.value ?? '').trim();
                            return { label: answer.text.trim(), value: value !== '' ? value : answer.text.trim(), score: value !== '' };
                        });
                    if (question === '') { this.custom.error = 'Scrivi il testo della domanda.'; return; }
                    if (answers.length === 0) { this.custom.error = 'Scrivi almeno una risposta.'; return; }
                    this.custom = null;
                    this.insertChoiceField(question, answers, false);
                },

                /* Clicking an image selects it: the image button then edits it. */
                selectImage(img) {
                    this.$refs.doc.querySelectorAll('img.gest-img-selected').forEach((other) => other.classList.remove('gest-img-selected'));
                    this.selectedImage = img;
                    img?.classList.add('gest-img-selected');
                },

                /* "Inserisci/modifica immagine": an address (or an upload), description and size. */
                openImage() {
                    this.menu = null;
                    const img = this.selectedImage && this.$refs.doc.contains(this.selectedImage) ? this.selectedImage : null;
                    this.image = {
                        tab: 'general',
                        src: img?.getAttribute('src') ?? '',
                        alt: img?.getAttribute('alt') ?? '',
                        width: img?.getAttribute('width') ?? '',
                        height: img?.getAttribute('height') ?? '',
                        lock: true,
                        ratio: img && img.naturalHeight ? img.naturalWidth / img.naturalHeight : null,
                        uploading: false,
                        dragging: false,
                        error: '',
                        editing: img,
                    };
                    this.$nextTick(() => this.$refs.imageSrc?.focus());
                },

                /* Reads the real size of the image: fills an empty width/height and keeps the proportions. */
                loadImageSize() {
                    const src = this.image?.src.trim();
                    if (! src) { return; }
                    const probe = new Image();
                    probe.onload = () => {
                        if (! this.image || ! probe.naturalHeight) { return; }
                        this.image.ratio = probe.naturalWidth / probe.naturalHeight;
                        if (this.image.width === '' && this.image.height === '') {
                            const width = Math.min(probe.naturalWidth, 600);
                            this.image.width = String(width);
                            this.image.height = String(Math.round(width / this.image.ratio));
                        }
                    };
                    probe.src = src;
                },

                resizeImage(side) {
                    const image = this.image;
                    if (! image.lock || ! image.ratio) { return; }
                    if (side === 'width' && image.width !== '') { image.height = String(Math.round(Number(image.width) / image.ratio)); }
                    if (side === 'height' && image.height !== '') { image.width = String(Math.round(Number(image.height) * image.ratio)); }
                },

                uploadImage(file) {
                    if (! file || ! this.image) { return; }
                    this.image.error = '';
                    if (! ['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(file.type)) { this.image.error = "L'immagine deve essere JPG, PNG, GIF o WEBP."; return; }
                    if (file.size > 5 * 1024 * 1024) { this.image.error = "L'immagine può pesare al massimo 5 MB."; return; }
                    this.image.uploading = true;
                    this.$wire.upload('imageUpload', file,
                        () => this.$wire.storeImage().then((url) => {
                            if (! this.image) { return; }
                            this.image.uploading = false;
                            if (! url) { this.image.error = 'Caricamento non riuscito.'; return; }
                            this.image.src = url;
                            this.image.width = '';
                            this.image.height = '';
                            this.image.tab = 'general';
                            this.loadImageSize();
                        }),
                        () => { if (this.image) { this.image.uploading = false; this.image.error = 'Caricamento non riuscito.'; } },
                    );
                },

                saveImage() {
                    const image = this.image;
                    const src = image.src.trim();
                    if (src === '') { image.error = "Indica l'indirizzo dell'immagine o caricala."; return; }
                    if (! /^https:\/\//i.test(src) && ! src.startsWith('/')) { image.error = "L'indirizzo deve iniziare con https://"; return; }
                    const size = (value) => /^\d{1,4}$/.test(String(value).trim()) ? String(value).trim() : '';
                    const attributes = { src, alt: image.alt.trim(), width: size(image.width), height: size(image.height) };
                    const editing = image.editing && this.$refs.doc.contains(image.editing) ? image.editing : null;
                    this.image = null;
                    if (editing) {
                        Object.entries(attributes).forEach(([name, value]) => value === '' && name !== 'alt' ? editing.removeAttribute(name) : editing.setAttribute(name, value));
                        this.changed();
                        return;
                    }
                    const escape = (text) => String(text).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
                    const html = '<img' + Object.entries(attributes).filter(([name, value]) => value !== '' || name === 'alt').map(([name, value]) => ' ' + name + '="' + escape(value) + '"').join('') + '>';
                    this.leaveField();
                    this.exec('insertHTML', html);
                },

                /*
                 * A new field goes after the field the caret is in, never inside it. Inside a
                 * section's box it stays in the section; a new section (outer) goes after it.
                 */
                leaveField(outer = false) {
                    const node = this.range?.startContainer;
                    const element = node && (node.nodeType === 1 ? node : node.parentElement);
                    let field = outer
                        ? element?.closest('[data-field="section"]') ?? element?.closest('[data-field]:not([data-field="tabs"])')
                        : element?.closest('[data-field]:not([data-field="section"]):not([data-field="tabs"])');
                    if (field?.matches('[data-field="total"]')) { field = field.closest('[data-field="section"]') ?? field; }
                    if (! field || ! this.$refs.doc.contains(field)) { return; }
                    let after = field.nextElementSibling;
                    if (! after || after.matches('[data-field]')) {
                        after = document.createElement('p');
                        after.innerHTML = '<br>';
                        field.after(after);
                    }
                    const range = document.createRange();
                    range.setStart(after, 0);
                    range.collapse(true);
                    this.range = range;
                },

                /* The answers are not typed over: they are clicked. */
                lockFields() {
                    this.$refs.doc.querySelectorAll('.gest-yn-answers, .gest-nprs-values, .gest-mc-options, .gest-total, .gest-tabbox-bar').forEach((answers) => answers.setAttribute('contenteditable', 'false'));
                    // The names are edited only after a second click on the tab shown (renameTab).
                    this.$refs.doc.querySelectorAll('.gest-tabbox-name').forEach((name) => { if (document.activeElement !== name) { name.setAttribute('contenteditable', 'false'); } });
                    this.$refs.doc.querySelectorAll('.gest-tabbox-add').forEach((add) => add.title = 'Aggiungi una linguetta');
                    this.$refs.doc.querySelectorAll('.gest-tabbox-close').forEach((close) => close.title = 'Elimina la linguetta');
                    this.fixTabs();
                },

                /* Clicking an answer makes it the default; clicking it again clears it. */
                clickField(event) {
                    this.selectImage(event.target.tagName === 'IMG' ? event.target : null);
                    const tabsBox = event.target.closest('.gest-tabbox');
                    if (tabsBox && this.$refs.doc.contains(tabsBox)) {
                        if (event.target.closest('.gest-tabbox-add')) { this.addTab(event.target.closest('.gest-tabbox')); return; }
                        if (event.target.closest('.gest-tabbox-close')) { this.removeTab(event.target.closest('.gest-tabbox-tab')); return; }
                        const tab = event.target.closest('.gest-tabbox-tab');
                        if (tab) {
                            const name = tab.querySelector('.gest-tabbox-name');
                            if (name?.isContentEditable) { return; }
                            // First click: the tab is shown (caret in its text); a second click on it renames it.
                            if (tab.classList.contains('gest-tabbox-tab-on')) {
                                this.renameTab(name);
                            } else {
                                this.showTab(tab);
                                this.caretInPanel(tab.closest('.gest-tabbox'));
                                this.changed();
                            }
                            return;
                        }
                    }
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
                    this.updateTotals();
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
                        this.updateTotals();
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
                    this.syncFormats();
                },

                /* Remembers where the caret is now (selectionchange fires late after programmatic edits). */
                remember() {
                    const selection = window.getSelection();
                    if (selection.rangeCount && this.$refs.doc.contains(selection.anchorNode)) {
                        this.range = selection.getRangeAt(0).cloneRange();
                    }
                },

                changed() { this.dirty = true; this.remember(); },

                saving: false,

                save(auto = false) {
                    if (this.saving) { return; }
                    const html = this.source ? this.$refs.sourceArea.value : this.$refs.doc.innerHTML;
                    const wasDirty = this.dirty;
                    this.dirty = false; // a new template redirects to its edit page right after saving
                    this.saving = true;
                    // Changes made while saving set dirty again: they go with the next save.
                    this.$wire.save(html, auto)
                        .then((saved) => { if (! saved) { this.dirty = this.dirty || wasDirty; } })
                        .catch(() => { this.dirty = true; })
                        .finally(() => { this.saving = false; });
                },
            };
        };
    </script>

    {{-- wire:ignore.self: the x-data must not change after a save, or Alpine starts the editor again with the text just sent (what was typed meanwhile is lost). --}}
    <div class="gest-editor" wire:ignore.self x-data="gestEditor(@js($content))" x-on:gest-editor-save.window="save()" x-on:click.outside="menu = null">
        @if ($this->showsName())
        <div class="gest-editor-name">
            <input type="text" x-ref="name" wire:model="name" placeholder="{{ $this->labels()['name'] }}" maxlength="255" aria-label="{{ $this->labels()['name'] }}" x-on:input="changed()">
            <button type="button" class="gest-editor-pencil" x-on:click="$refs.name.focus()" title="Modifica il nome">
                <x-filament::icon icon="heroicon-s-pencil" class="gest-icon" />
            </button>
            @error('name') <span class="gest-editor-error">{{ $message }}</span> @enderror
        </div>
        @else
        <div class="gest-editor-name">
            <input type="text" value="{{ $this->getTitle() }}" readonly tabindex="-1" aria-label="{{ $this->getTitle() }}">
        </div>
        @endif
        @if ($this->extraFieldsView())
            @include($this->extraFieldsView())
        @endif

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
                <button type="button" class="gest-tb-btn gest-tb-strong" title="Grassetto" x-bind:class="formats.bold && 'gest-tb-pressed'" x-bind:aria-pressed="formats.bold" x-on:click="exec('bold')">B</button>
                <button type="button" class="gest-tb-btn gest-tb-em" title="Corsivo" x-bind:class="formats.italic && 'gest-tb-pressed'" x-bind:aria-pressed="formats.italic" x-on:click="exec('italic')">I</button>
                <button type="button" class="gest-tb-btn gest-tb-u" title="Sottolineato" x-bind:class="formats.underline && 'gest-tb-pressed'" x-bind:aria-pressed="formats.underline" x-on:click="exec('underline')">U</button>
                <label class="gest-tb-btn gest-tb-color" title="Colore del testo">
                    <span class="gest-tb-color-a" x-bind:style="'border-color:' + color">A</span>
                    <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
                    <input type="color" x-bind:value="color" x-on:input="setColor($event.target.value)">
                </label>
                {{-- Evidenziatore: the colour of the background of the text selected. --}}
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn gest-tb-hl" title="Evidenziatore" x-bind:class="menu === 'highlight' && 'gest-tb-on'" x-on:click="menu = menu === 'highlight' ? null : 'highlight'">
                        <span class="gest-tb-hl-icon">
                            <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2.5v3.75a1.5 1.5 0 0 0 1.5 1.5h9a1.5 1.5 0 0 0 1.5-1.5V2.5"/><path d="M8.25 7.75v1.5a1.5 1.5 0 0 0 1.5 1.5h4.5a1.5 1.5 0 0 0 1.5-1.5v-1.5"/><path d="M10.25 10.75v6.5l3.5-2.25v-4.25"/></svg>
                            <span class="gest-tb-hl-bar" x-bind:style="'background:' + highlight"></span>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
                    </button>
                    <div class="gest-tb-menu gest-tb-highlight" x-show="menu === 'highlight'" x-cloak>
                        <div class="gest-tb-swatches">
                            @foreach (['#fde047' => 'Giallo', '#86efac' => 'Verde', '#7dd3fc' => 'Azzurro', '#f9a8d4' => 'Rosa', '#fdba74' => 'Arancione'] as $value => $label)
                                <button type="button" class="gest-tb-swatch" style="background: {{ $value }}" title="{{ $label }}" aria-label="{{ $label }}" x-on:click="setHighlight('{{ $value }}')"></button>
                            @endforeach
                        </div>
                        <button type="button" x-on:click="setHighlight(null)">Togli l'evidenziatura</button>
                    </div>
                </div>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Allinea a sinistra" x-on:click="exec('justifyLeft')"><x-filament::icon icon="heroicon-o-bars-3-bottom-left" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Centra" x-on:click="exec('justifyCenter')"><x-filament::icon icon="heroicon-o-bars-3" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Allinea a destra" x-on:click="exec('justifyRight')"><x-filament::icon icon="heroicon-o-bars-3-bottom-right" class="gest-icon" /></button>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Copia la formattazione da un punto e applicala a un altro" x-bind:class="painter && 'gest-tb-on'" x-bind:aria-pressed="!! painter" x-on:click="togglePainter()">
                    {{-- "Copia formato": a clipboard with a sheet in front. --}}
                    <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 20H5.5A1.5 1.5 0 0 1 4 18.5v-13A1.5 1.5 0 0 1 5.5 4H7M13 4h1.5A1.5 1.5 0 0 1 16 5.5V9"/><rect x="7" y="2.75" width="6" height="2.75" rx="0.75"/><rect x="10" y="9" width="10" height="12.25" rx="1"/><path d="M12.75 12.5h4.5M12.75 15h3.25M12.75 17.5h4.5"/></svg>
                </button>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Elenco numerato" x-on:click="exec('insertOrderedList')"><x-filament::icon icon="heroicon-o-numbered-list" class="gest-icon" /></button>
                <button type="button" class="gest-tb-btn" title="Elenco puntato" x-on:click="exec('insertUnorderedList')"><x-filament::icon icon="heroicon-o-list-bullet" class="gest-icon" /></button>
            </div>
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn" title="Riduci rientro" x-on:click="exec('outdent')">
                    <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 5h18M11 10h10M11 14h10M3 19h18M7 9l-3 3 3 3"/></svg>
                </button>
                <button type="button" class="gest-tb-btn" title="Aumenta rientro" x-on:click="exec('indent')">
                    <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 5h18M11 10h10M11 14h10M3 19h18M4 9l3 3-3 3"/></svg>
                </button>
            </div>
            <div class="gest-tb-group">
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
                @if ($this->evaluationTools())
                    <button type="button" class="gest-tb-btn" title="Inserisci/modifica immagine" x-on:click="openImage()"><x-filament::icon icon="heroicon-o-photo" class="gest-icon" /></button>
                @endif
                @if ($this->evaluationTools())
                    <button type="button" class="gest-tb-btn" title="Linea orizzontale" x-on:click="insertRule()">
                        <svg class="gest-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M3 12h18" stroke-width="2"/><path d="M7 7h10M7 17h10" stroke-width="1.4" stroke-dasharray="2 2.5"/></svg>
                    </button>
                @endif
                <div class="gest-tb-menu-wrap">
                    <button type="button" class="gest-tb-btn" title="Link" x-on:click="openLink()"><x-filament::icon icon="heroicon-o-link" class="gest-icon" /></button>
                    <div class="gest-tb-menu gest-tb-link" x-show="menu === 'link'" x-cloak>
                        <input type="url" x-ref="linkInput" x-model="linkUrl" placeholder="https://..." x-on:keydown.enter.prevent="applyLink()">
                        <button type="button" class="gest-tb-apply" x-on:click="applyLink()">Applica</button>
                    </div>
                </div>
            </div>
            {{-- The buttons after the link go on a second row. --}}
            <div class="gest-tb-break" aria-hidden="true"></div>
            @if ($this->templateTool())
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn gest-tb-text" title="Aggiunge in cima alla pagina il template di default (Esercizi › Edit default template)" x-on:click="insertTemplate()">Insert template</button>
            </div>
            @endif
            @if ($this->tabsTool())
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn gest-tb-text" title="Riquadro con più linguette (clicca una linguetta per rinominarla, + per aggiungerne una)" x-on:click="insertTabs()">Tabs</button>
            </div>
            @endif
            @if ($this->evaluationTools())
            <div class="gest-tb-group">
                <button type="button" class="gest-tb-btn gest-tb-text" title="Sezione con il totale dei punteggi" x-on:click="insertSection()">Sezione</button>
            </div>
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
                        <button type="button" x-on:click="insertChoice(['Mai', 'Raramente', 'Qualche volta', 'Spesso', 'Quasi sempre', 'Sempre'])">0-5 (Mai → Quasi sempre → Sempre)</button>
                        <button type="button" x-on:click="insertChoice(['Mai', '1-2 volte/mese', '1-2 volte/settimana', 'Giornalmente', 'Più volte al giorno'], 'Con quale frequenza?')">Frequenza (0-4)</button>
                        <button type="button" x-on:click="insertChoice(['Nessuna', 'Lieve', 'Moderata', 'Forte', 'Molto forte'], 'Quale intensità?')">Intensità (0-4)</button>
                        <hr>
                        <button type="button" x-on:click="openCustomChoice()">Personalizzata…</button>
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

        <div class="gest-cc-backdrop" x-show="custom" x-cloak x-on:keydown.escape.window="custom = null" x-on:click.self="custom = null">
            <div class="gest-cc-dialog" x-ref="customDialog" role="dialog" aria-modal="true" aria-labelledby="gest-cc-title" x-on:click.stop>
                <template x-if="custom">
                    <div>
                        <div class="gest-cc-head">
                            <h2 id="gest-cc-title">Inserisci Domanda a Scelta Multipla Personalizzata</h2>
                            <button type="button" class="gest-cc-close" aria-label="Chiudi" x-on:click="custom = null"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                        </div>
                        <div class="gest-cc-body">
                            <label class="gest-cc-label" for="gest-cc-question">Testo della domanda</label>
                            <textarea id="gest-cc-question" x-ref="customQuestion" x-model="custom.question" rows="2" maxlength="500" placeholder="Es: Durante gli ultimi 6 mesi, quante volte la tua spalla si è lussata o dislocata?"></textarea>
                            <div class="gest-cc-info">Compila il Valore solo per dare un punteggio numerico; lasciandolo vuoto si usa il testo.</div>
                            <template x-for="(answer, index) in custom.answers" :key="index">
                                <div class="gest-cc-answer">
                                    <div class="gest-cc-answer-head">
                                        <span x-text="'Risposta ' + (index + 1) + (index > 0 ? ' (opzionale)' : '')"></span>
                                        <button type="button" class="gest-cc-remove" x-show="index > 0" aria-label="Rimuovi risposta" x-on:click="custom.answers.splice(index, 1)"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                                    </div>
                                    <div class="gest-cc-answer-fields">
                                        <label><span class="gest-cc-label">Testo risposta</span>
                                            <input type="text" class="gest-cc-answer-text" x-model="answer.text" maxlength="150" x-bind:placeholder="['Es: Mai', 'Es: Raramente', 'Es: Qualche volta', 'Es: Spesso', 'Es: Sempre'][index] ?? 'Es: Risposta'">
                                        </label>
                                        <label><span class="gest-cc-label">Valore</span>
                                            <input type="number" step="any" x-model="answer.value" x-bind:placeholder="index">
                                        </label>
                                    </div>
                                </div>
                            </template>
                            <p class="gest-cc-error" x-show="custom.error" x-text="custom.error"></p>
                        </div>
                        <div class="gest-cc-foot">
                            <button type="button" class="gest-cc-btn" x-on:click="custom = null">Annulla</button>
                            <button type="button" class="gest-cc-btn" x-on:click="addCustomAnswer()">Aggiungi risposta</button>
                            <button type="button" class="gest-cc-btn gest-cc-primary" x-on:click="insertCustomChoice()">Inserisci Domanda</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        @if ($this->evaluationTools())
            <div class="gest-cc-backdrop" x-show="image" x-cloak x-on:keydown.escape.window="image = null" x-on:click.self="image = null">
                <div class="gest-cc-dialog gest-img-dialog" role="dialog" aria-modal="true" aria-labelledby="gest-img-title" x-on:click.stop>
                    <template x-if="image">
                        <div>
                            <div class="gest-cc-head">
                                <h2 id="gest-img-title">Inserisci/modifica immagine</h2>
                                <button type="button" class="gest-cc-close" aria-label="Chiudi" x-on:click="image = null"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                            </div>
                            <div class="gest-img-body">
                                <nav class="gest-img-tabs">
                                    <button type="button" x-bind:class="image.tab === 'general' && 'gest-img-tab-on'" x-on:click="image.tab = 'general'">Generale</button>
                                    <button type="button" x-bind:class="image.tab === 'upload' && 'gest-img-tab-on'" x-on:click="image.tab = 'upload'">Carica</button>
                                </nav>
                                <div class="gest-img-panel" x-show="image.tab === 'general'">
                                    <label><span class="gest-cc-label">Sorgente</span>
                                        <input type="text" x-ref="imageSrc" x-model="image.src" placeholder="https://..." x-on:change="loadImageSize()" x-on:keydown.enter.prevent="saveImage()">
                                    </label>
                                    <label><span class="gest-cc-label">Descrizione alternativa</span>
                                        <input type="text" x-model="image.alt" maxlength="255">
                                    </label>
                                    <div class="gest-img-size">
                                        <label><span class="gest-cc-label">Larghezza</span>
                                            <input type="number" min="1" max="2000" x-model="image.width" x-on:input="resizeImage('width')">
                                        </label>
                                        <label><span class="gest-cc-label">Altezza</span>
                                            <input type="number" min="1" max="2000" x-model="image.height" x-on:input="resizeImage('height')">
                                        </label>
                                        <button type="button" class="gest-img-lock" x-on:click="image.lock = ! image.lock" x-bind:title="image.lock ? 'Proporzioni bloccate' : 'Proporzioni libere'" x-bind:aria-pressed="image.lock">
                                            <x-filament::icon icon="heroicon-s-lock-closed" class="gest-icon" x-show="image.lock" />
                                            <x-filament::icon icon="heroicon-s-lock-open" class="gest-icon" x-show="! image.lock" x-cloak />
                                        </button>
                                    </div>
                                </div>
                                <div class="gest-img-panel" x-show="image.tab === 'upload'" x-cloak>
                                    <div class="gest-img-drop" x-bind:class="image.dragging && 'gest-img-drop-on'"
                                        x-on:dragover.prevent="image.dragging = true" x-on:dragleave.prevent="image.dragging = false"
                                        x-on:drop.prevent="image.dragging = false; uploadImage($event.dataTransfer.files[0])">
                                        <template x-if="! image.uploading">
                                            <div class="gest-img-drop-inner">
                                                <span>Trascina qui un'immagine</span>
                                                <button type="button" class="gest-cc-btn" x-on:click="$refs.imageFile.click()">Scegli un'immagine</button>
                                            </div>
                                        </template>
                                        <span x-show="image.uploading">Caricamento…</span>
                                        <input type="file" x-ref="imageFile" accept="image/jpeg,image/png,image/gif,image/webp" hidden x-on:change="uploadImage($event.target.files[0]); $event.target.value = ''">
                                    </div>
                                </div>
                            </div>
                            <p class="gest-cc-error gest-img-error" x-show="image.error" x-text="image.error"></p>
                            @error('imageUpload') <p class="gest-cc-error gest-img-error">{{ $message }}</p> @enderror
                            <div class="gest-cc-foot">
                                <button type="button" class="gest-cc-btn" x-on:click="image = null">Annulla</button>
                                <button type="button" class="gest-cc-btn gest-cc-primary" x-on:click="saveImage()" x-bind:disabled="image.uploading">Salva</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        @endif

        <div class="gest-editor-canvas" wire:ignore>
            <div class="gest-editor-page">
                <div x-ref="doc" x-show="! source" x-bind:class="painter && 'gest-painting'" class="gest-editor-doc" contenteditable="true" spellcheck="true" x-on:input="updateTotals(); changed()" x-on:keyup="remember()" x-on:mouseup="remember()" aria-label="{{ $this->labels()['name'] }}: contenuto"></div>
                <textarea x-ref="sourceArea" x-show="source" x-cloak class="gest-editor-source" spellcheck="false" x-on:input="changed()"></textarea>
            </div>
        </div>
    </div>
</x-filament-panels::page>
