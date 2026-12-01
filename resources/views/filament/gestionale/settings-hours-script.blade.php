{{-- Alpine component of "Orario Lavorativo" (filament.gestionale.settings-hours). --}}
<script>
    document.addEventListener('alpine:init', () => {
        const START = 6 * 60, SPAN = 16 * 60;
        const toMin = (t) => { const [h, m] = String(t).split(':').map(Number); return h * 60 + m; };
        const toTime = (min) => String(Math.floor(min / 60)).padStart(2, '0') + ':' + String(min % 60).padStart(2, '0');
        const times = Array.from({ length: 97 }, (_, i) => toTime(i * 15));

        window.Alpine.data('gestHoursBoard', (pros) => ({
            pros,
            times,
            ticks: [6, 8, 10, 12, 14, 16, 18, 20, 22],
            days: ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'].map((name, i) => ({ n: i + 1, name })),
            view: 'pro',
            scope: 'active',
            search: '',
            filterOpen: false,
            selected: pros.filter((p) => p.active).map((p) => p.id),
            editor: { open: false, tab: 'hours', pro: null, days: {}, error: null, saving: false },

            init() { this.editor.days = this.emptyWeek(); },
            emptyWeek() { return Object.fromEntries(this.days.map((d) => [d.n, { on: false, ranges: [] }])); },
            inScope(p, scope) { return scope === 'all' || (scope === 'active') === p.active; },
            count(scope) { return this.pros.filter((p) => this.inScope(p, scope)).length; },
            listed() {
                const q = this.search.trim().toLowerCase();
                return this.pros.filter((p) => this.inScope(p, this.scope) && (! q || p.name.toLowerCase().includes(q) || p.email.toLowerCase().includes(q)));
            },
            selectListed() { this.selected = [...new Set([...this.selected, ...this.listed().map((p) => p.id)])]; },
            toggle(id) { this.selected = this.selected.includes(id) ? this.selected.filter((s) => s !== id) : [...this.selected, id]; },
            visible() { return this.pros.filter((p) => this.selected.includes(p.id)); },

            pct(min) { return Math.min(100, Math.max(0, (min - START) / SPAN * 100)); },
            barStyle(r, color) {
                const left = this.pct(toMin(r[0])), right = this.pct(toMin(r[1]));
                return { left: left + '%', width: Math.max(0, right - left) + '%', '--gest-bar': color || '#7c3aed' };
            },
            label(r) {
                const short = (t) => t.endsWith(':00') ? String(Number(t.slice(0, 2))) : String(Number(t.slice(0, 2))) + ':' + t.slice(3);
                return short(r[0]) + '–' + short(r[1]);
            },
            dayMinutes(ranges) { return (ranges || []).reduce((sum, r) => sum + Math.max(0, toMin(r[1]) - toMin(r[0])), 0); },
            weekMinutes(hours) { return this.days.reduce((sum, d) => sum + this.dayMinutes(hours[d.n]), 0); },
            workDays(hours) { return this.days.filter((d) => (hours[d.n] || []).length > 0).length; },
            fmt(min) {
                if (! min) return '—';
                const h = Math.floor(min / 60), m = min % 60;
                return m ? `${h} h ${m}` : `${h} h`;
            },

            openEditor(pro) {
                this.editor.pro = pro;
                this.editor.tab = 'hours';
                this.editor.error = null;
                this.editor.days = Object.fromEntries(this.days.map((d) => {
                    const ranges = (pro.hours[d.n] || []).map((r) => ({ from: r[0], to: r[1] }));
                    return [d.n, { on: ranges.length > 0, ranges }];
                }));
                this.editor.open = true;
            },
            toggleDay(n) {
                const day = this.editor.days[n];
                day.on = ! day.on;
                if (day.on && day.ranges.length === 0) day.ranges.push({ from: '09:00', to: '13:00' });
            },
            addRange(n) {
                const ranges = this.editor.days[n].ranges;
                const last = ranges[ranges.length - 1];
                const from = last ? Math.min(toMin(last.to) + 60, 23 * 60) : 9 * 60;
                ranges.push({ from: toTime(from), to: toTime(Math.min(from + 120, 24 * 60)) });
            },
            removeRange(n, i) {
                const day = this.editor.days[n];
                day.ranges.splice(i, 1);
                if (day.ranges.length === 0) day.on = false;
            },
            editorWeekMinutes() {
                return this.days.reduce((sum, d) => {
                    const day = this.editor.days[d.n];
                    return sum + (day?.on ? this.dayMinutes(day.ranges.map((r) => [r.from, r.to])) : 0);
                }, 0);
            },
            async save() {
                const payload = Object.fromEntries(this.days.map((d) => {
                    const day = this.editor.days[d.n];
                    return [d.n, day.on ? day.ranges.map((r) => [r.from, r.to]) : []];
                }));
                this.editor.saving = true;
                const error = await this.$wire.saveWorkingHours(this.editor.pro.id, payload);
                this.editor.saving = false;
                if (error) { this.editor.error = error; return; }
                const sorted = Object.fromEntries(Object.entries(payload).map(([n, list]) => [n, [...list].sort((a, b) => a[0].localeCompare(b[0]))]));
                this.editor.pro.hours = sorted;
                this.editor.open = false;
            },
        }));
    });
</script>
