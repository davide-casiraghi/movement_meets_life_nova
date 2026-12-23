{{--
    Small text editor of the "Diario trattamenti" (patient page): a contenteditable area with
    a toolbar based on the browser's editing commands. The HTML is sanitized on the server
    (App\Support\TemplateHtml) when saved.
--}}
<script>
    document.addEventListener('alpine:init', () => {
        /* autofocus false: an editor inside a popup ("Prossima seduta"), filled with load(). */
        window.Alpine.data('gestNoteEditor', (id, date, html, autofocus = true) => ({
            id, date, range: null, dirty: false, empty: true, saving: false,
            block: 'p', size: '16px', menu: null, error: '',

            init() {
                this.$refs.area.innerHTML = html || '<p><br></p>';
                this.refreshEmpty();
                document.execCommand('defaultParagraphSeparator', false, 'p');
                this.onSelection = () => {
                    const selection = window.getSelection();
                    if (selection.rangeCount && this.$refs.area && this.$refs.area.contains(selection.anchorNode)) {
                        this.range = selection.getRangeAt(0).cloneRange();
                        const element = selection.anchorNode.nodeType === 1 ? selection.anchorNode : selection.anchorNode.parentElement;
                        const blockElement = element.closest('p, h1, h2, h3, li');
                        this.block = blockElement && blockElement.tagName !== 'LI' ? blockElement.tagName.toLowerCase() : 'p';
                        this.size = Math.round(parseFloat(getComputedStyle(element).fontSize)) + 'px';
                    }
                };
                document.addEventListener('selectionchange', this.onSelection);
                if (autofocus) { this.$nextTick(() => this.$refs.area.focus()); }
            },

            load(html) {
                this.$refs.area.innerHTML = html || '<p><br></p>';
                this.range = null;
                this.menu = null;
                this.dirty = false;
                this.refreshEmpty();
            },

            html() { return this.empty ? '' : this.$refs.area.innerHTML; },

            destroy() { document.removeEventListener('selectionchange', this.onSelection); },

            refreshEmpty() { this.empty = this.$refs.area.innerText.trim() === ''; },
            changed() { this.dirty = true; this.error = ''; this.refreshEmpty(); },

            restore() {
                this.$refs.area.focus();
                if (this.range) {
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
                this.$refs.area.querySelectorAll('font[size="7"]').forEach((font) => {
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
                const range = window.getSelection().getRangeAt(0);
                const blocks = [...this.$refs.area.querySelectorAll('p, h1, h2, h3, li')].filter((block) => range.intersectsNode(block));
                (blocks.length ? blocks : [this.$refs.area.querySelector('p, h1, h2, h3, li')]).forEach((block) => { if (block) { block.style.lineHeight = value; } });
                this.menu = null;
                this.changed();
            },

            clear() {
                this.exec('removeFormat');
                this.exec('formatBlock', '<p>');
            },

            async save() {
                if (this.empty || this.saving) { return; }
                this.saving = true;
                try {
                    await this.$wire.saveNote(this.id, this.date, this.$refs.area.innerHTML);
                } catch (e) {
                    this.error = 'Salvataggio non riuscito. Riprova.';
                }
                this.saving = false;
            },
        }));
    });
</script>
