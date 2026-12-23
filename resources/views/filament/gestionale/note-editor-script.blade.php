{{--
    Small text editor of the "Diario trattamenti" (patient page): the sections of a treatment
    (Ipotesi attuale, Trattamento svolto…), each a contenteditable area, with one toolbar based on
    the browser's editing commands, acting on the section being written. The HTML is sanitized on
    the server (App\Support\TemplateHtml) when saved.
--}}
<script>
    document.addEventListener('alpine:init', () => {
        /* fields: the HTML of each section, by name (the data-note-field of its area). */
        window.Alpine.data('gestNoteEditor', (id, date, fields) => ({
            id, date, range: null, current: null, dirty: false, empty: true, saving: false,
            block: 'p', size: '16px', menu: null, error: '',

            areas() { return [...this.$root.querySelectorAll('[data-note-field]')]; },

            /* The section being written: the one of the cursor, or the first. */
            area() { return this.current && this.$root.contains(this.current) ? this.current : this.areas()[0]; },

            init() {
                this.areas().forEach((area) => { area.innerHTML = (fields || {})[area.dataset.noteField] || '<p><br></p>'; });
                this.refreshEmpty();
                document.execCommand('defaultParagraphSeparator', false, 'p');
                this.onSelection = () => {
                    const selection = window.getSelection();
                    const area = selection.rangeCount && this.areas().find((a) => a.contains(selection.anchorNode));
                    if (area) {
                        this.current = area;
                        this.range = selection.getRangeAt(0).cloneRange();
                        const element = selection.anchorNode.nodeType === 1 ? selection.anchorNode : selection.anchorNode.parentElement;
                        const blockElement = element.closest('p, h1, h2, h3, li');
                        this.block = blockElement && blockElement.tagName !== 'LI' ? blockElement.tagName.toLowerCase() : 'p';
                        this.size = Math.round(parseFloat(getComputedStyle(element).fontSize)) + 'px';
                    }
                };
                document.addEventListener('selectionchange', this.onSelection);
                this.$nextTick(() => this.area().focus());
            },

            destroy() { document.removeEventListener('selectionchange', this.onSelection); },

            refreshEmpty() { this.empty = this.areas().every((area) => area.innerText.trim() === ''); },
            changed() { this.dirty = true; this.error = ''; this.refreshEmpty(); },

            restore() {
                const area = this.area();
                area.focus();
                if (this.range && area.contains(this.range.startContainer)) {
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(this.range);
                }
            },

            exec(command, value = null) {
                this.restore();
                document.execCommand('styleWithCSS', false, ! ['bold', 'italic', 'underline', 'strikeThrough'].includes(command));
                document.execCommand(command, false, value);
                this.menu = null;
                this.changed();
            },

            active(command) { this.range; return document.queryCommandState(command); },

            setBlock() { this.exec('formatBlock', '<' + this.block + '>'); },

            setSize() {
                this.restore();
                document.execCommand('styleWithCSS', false, false);
                document.execCommand('fontSize', false, '7');
                this.area().querySelectorAll('font[size="7"]').forEach((font) => {
                    const span = document.createElement('span');
                    span.style.fontSize = this.size;
                    span.innerHTML = font.innerHTML;
                    font.replaceWith(span);
                });
                this.changed();
            },

            /* Line spacing applies to the paragraphs touched by the selection. */
            setLineHeight(value) {
                this.restore();
                const area = this.area();
                const range = window.getSelection().getRangeAt(0);
                const blocks = [...area.querySelectorAll('p, h1, h2, h3, li')].filter((block) => range.intersectsNode(block));
                (blocks.length ? blocks : [area.querySelector('p, h1, h2, h3, li')]).forEach((block) => { if (block) { block.style.lineHeight = value; } });
                this.menu = null;
                this.changed();
            },

            clear() {
                this.exec('removeFormat');
                this.exec('formatBlock', '<p>');
            },

            /* The sections left empty are sent empty (removed on the server). */
            values() {
                return Object.fromEntries(this.areas().map((area) => [area.dataset.noteField, area.innerText.trim() === '' ? '' : area.innerHTML]));
            },

            async save() {
                if (this.empty || this.saving) { return; }
                this.saving = true;
                try {
                    await this.$wire.saveNote(this.id, this.date, this.values());
                } catch (e) {
                    this.error = 'Salvataggio non riuscito. Riprova.';
                }
                this.saving = false;
            },
        }));
    });
</script>
