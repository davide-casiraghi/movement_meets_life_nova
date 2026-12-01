{{--
    Body chart editor (Valutazioni tab): lines, texts and selection on the body outline.
    The drawing is SVG in the coordinates of BodyChart::WIDTH x HEIGHT; it is sent as data
    (never as markup) and cleaned on the server (BodyChart::clean).
--}}
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('gestBodyChart', (config) => ({
            open: false, id: null, elements: [], saved: '[]',
            tool: 'brush', palette: false,
            width: 6, color: '#e60000', opacity: 0.8,
            drawing: null, selecting: null, selected: [], moving: null, typing: null,

            /* "Nuova": empty; "Apri": the latest chart of the patient. */
            start(chart) {
                this.id = chart ? chart.id : null;
                this.elements = chart ? JSON.parse(JSON.stringify(chart.elements)) : [];
                this.saved = JSON.stringify(this.elements);
                this.selected = []; this.typing = null; this.palette = false; this.tool = 'brush';
                this.open = true;
                this.$nextTick(() => this.render());
            },

            get dirty() { return JSON.stringify(this.elements) !== this.saved; },

            close() {
                if (this.dirty && ! confirm('Chiudere senza salvare la body chart?')) { return; }
                this.open = false;
            },

            point(event) {
                const svg = this.$refs.svg;
                const p = svg.createSVGPoint();
                p.x = event.clientX; p.y = event.clientY;
                const q = p.matrixTransform(svg.getScreenCTM().inverse());
                return [Math.round(Math.min(config.width, Math.max(0, q.x)) * 10) / 10, Math.round(Math.min(config.height, Math.max(0, q.y)) * 10) / 10];
            },

            setTool(tool) {
                this.commitText();
                this.tool = tool;
                this.palette = false;
                if (tool !== 'select') { this.selected = []; this.render(); }
            },

            down(event) {
                if (event.button !== 0) { return; }
                const [x, y] = this.point(event);
                this.palette = false;
                if (this.tool === 'brush') {
                    this.commitText();
                    this.drawing = { type: 'path', points: [[x, y]], color: this.color, width: this.width, opacity: this.opacity };
                    this.elements.push(this.drawing);
                } else if (this.tool === 'text') {
                    this.commitText();
                    const box = this.$refs.svg.getBoundingClientRect();
                    this.typing = { x, y, value: '', left: (x / config.width) * box.width, top: (y / config.height) * box.height };
                    this.$nextTick(() => this.$refs.textInput.focus());
                    return;
                } else {
                    const hit = this.selected.length && this.selectionBox() && this.inside([x, y], this.selectionBox());
                    if (hit) {
                        this.moving = { from: [x, y] };
                    } else {
                        this.selected = [];
                        this.selecting = { from: [x, y], to: [x, y] };
                    }
                }
                event.currentTarget.setPointerCapture(event.pointerId);
                this.render();
            },

            move(event) {
                if (! this.drawing && ! this.selecting && ! this.moving) { return; }
                const [x, y] = this.point(event);
                if (this.drawing) {
                    const last = this.drawing.points[this.drawing.points.length - 1];
                    if (Math.hypot(x - last[0], y - last[1]) >= 2) { this.drawing.points.push([x, y]); }
                } else if (this.selecting) {
                    this.selecting.to = [x, y];
                } else {
                    const dx = x - this.moving.from[0], dy = y - this.moving.from[1];
                    this.moving.from = [x, y];
                    for (const index of this.selected) {
                        const element = this.elements[index];
                        if (element.type === 'path') { element.points = element.points.map(([px, py]) => [px + dx, py + dy]); }
                        else { element.x += dx; element.y += dy; }
                    }
                }
                this.render();
            },

            up() {
                if (this.selecting) {
                    const box = this.rect(this.selecting.from, this.selecting.to);
                    this.selected = this.elements.map((element, index) => [index, this.bounds(index)])
                        .filter(([, b]) => b && b.x < box.x + box.w && b.x + b.w > box.x && b.y < box.y + box.h && b.y + b.h > box.y)
                        .map(([index]) => index);
                }
                this.drawing = null; this.selecting = null; this.moving = null;
                this.render();
            },

            commitText() {
                if (! this.typing) { return; }
                const text = this.typing.value.trim().slice(0, 200);
                if (text !== '') {
                    this.elements.push({ type: 'text', text, x: this.typing.x, y: this.typing.y, color: this.color, size: { 3: 18, 6: 24, 12: 34 }[this.width], opacity: this.opacity });
                }
                this.typing = null;
                this.render();
            },

            removeSelected() {
                if (! this.selected.length) { return; }
                this.elements = this.elements.filter((element, index) => ! this.selected.includes(index));
                this.selected = [];
                this.render();
            },

            rect(a, b) { return { x: Math.min(a[0], b[0]), y: Math.min(a[1], b[1]), w: Math.abs(a[0] - b[0]), h: Math.abs(a[1] - b[1]) }; },
            inside([x, y], b) { return x >= b.x && x <= b.x + b.w && y >= b.y && y <= b.y + b.h; },

            bounds(index) {
                const node = this.$refs.layer.querySelector('[data-i="' + index + '"]');
                if (! node) { return null; }
                const b = node.getBBox();
                const pad = (this.elements[index].width || 0) / 2 + 4;
                return { x: b.x - pad, y: b.y - pad, w: b.width + pad * 2, h: b.height + pad * 2 };
            },

            selectionBox() {
                const boxes = this.selected.map((index) => this.bounds(index)).filter(Boolean);
                if (! boxes.length) { return null; }
                const x = Math.min(...boxes.map((b) => b.x)), y = Math.min(...boxes.map((b) => b.y));
                return { x, y, w: Math.max(...boxes.map((b) => b.x + b.w)) - x, h: Math.max(...boxes.map((b) => b.y + b.h)) - y };
            },

            escape(text) { return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); },

            /* The drawing is rebuilt as SVG markup on every change (x-for does not work inside <svg>). */
            render() {
                if (! this.$refs.layer) { return; }
                this.$refs.layer.innerHTML = this.elements.map((element, index) => element.type === 'path'
                    ? '<polyline data-i="' + index + '" points="' + element.points.map((p) => p[0] + ',' + p[1]).join(' ') + '" fill="none" stroke="' + element.color + '" stroke-width="' + element.width + '" stroke-opacity="' + element.opacity + '" stroke-linecap="round" stroke-linejoin="round"/>'
                    : '<text data-i="' + index + '" x="' + element.x + '" y="' + element.y + '" fill="' + element.color + '" fill-opacity="' + element.opacity + '" font-size="' + element.size + '" font-family="Georgia, serif">' + this.escape(element.text) + '</text>'
                ).join('');
                let overlay = '';
                if (this.selecting) {
                    const b = this.rect(this.selecting.from, this.selecting.to);
                    overlay += '<rect x="' + b.x + '" y="' + b.y + '" width="' + b.w + '" height="' + b.h + '" fill="#6366f1" fill-opacity="0.25"/>';
                }
                if (this.selected.length) {
                    for (const index of this.selected) {
                        const b = this.bounds(index);
                        if (b) { overlay += '<rect x="' + b.x + '" y="' + b.y + '" width="' + b.w + '" height="' + b.h + '" fill="none" stroke="#818cf8" stroke-width="1.5"/>'; }
                    }
                    const all = this.selectionBox();
                    if (all && this.selected.length > 1) { overlay += '<rect x="' + all.x + '" y="' + all.y + '" width="' + all.w + '" height="' + all.h + '" fill="none" stroke="#818cf8" stroke-width="1.5" stroke-dasharray="6 4"/>'; }
                }
                this.$refs.overlay.innerHTML = overlay;
            },

            async save() {
                this.commitText();
                this.id = await this.$wire.saveBodyChart(this.id, this.elements);
                this.saved = JSON.stringify(this.elements);
                this.open = false;
            },
        }));
    });
</script>
