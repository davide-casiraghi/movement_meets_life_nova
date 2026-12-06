{{--
    Firma elettronica, step "Firma": the signer draws the signature with a finger, a pen or the
    mouse. The state is the PNG of the drawing ("data:image/png;base64,..."), empty until signed.
--}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="gest-sign-pad"
        wire:ignore
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),
            drawing: false,
            signed: false,
            last: null,
            init() {
                const ctx = this.$refs.canvas.getContext('2d');
                ctx.lineWidth = 3.2;
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';
                ctx.strokeStyle = '#111827';
            },
            point(event) {
                const canvas = this.$refs.canvas;
                const rect = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - rect.left) * canvas.width / rect.width,
                    y: (event.clientY - rect.top) * canvas.height / rect.height,
                };
            },
            start(event) {
                event.preventDefault();
                this.$refs.canvas.setPointerCapture(event.pointerId);
                this.drawing = true;
                this.last = this.point(event);
                const ctx = this.$refs.canvas.getContext('2d');
                ctx.beginPath();
                ctx.arc(this.last.x, this.last.y, 1.6, 0, Math.PI * 2);
                ctx.fillStyle = '#111827';
                ctx.fill();
            },
            move(event) {
                if (! this.drawing) return;
                event.preventDefault();
                const next = this.point(event);
                const ctx = this.$refs.canvas.getContext('2d');
                ctx.beginPath();
                ctx.moveTo(this.last.x, this.last.y);
                ctx.lineTo(next.x, next.y);
                ctx.stroke();
                this.last = next;
            },
            end() {
                if (! this.drawing) return;
                this.drawing = false;
                this.signed = true;
                this.state = this.$refs.canvas.toDataURL('image/png');
            },
            clear() {
                const canvas = this.$refs.canvas;
                canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                this.signed = false;
                this.state = null;
            },
        }"
    >
        <div class="gest-sign-pad-box">
            <canvas
                x-ref="canvas"
                width="900"
                height="300"
                class="gest-sign-pad-canvas"
                aria-label="Riquadro per la firma"
                x-on:pointerdown="start($event)"
                x-on:pointermove="move($event)"
                x-on:pointerup="end()"
                x-on:pointercancel="end()"
            ></canvas>
            <div class="gest-sign-pad-line" aria-hidden="true"></div>
            <span class="gest-sign-pad-hint" x-show="! signed">Firma qui con il dito, la penna o il mouse</span>
        </div>
        <div class="gest-sign-pad-tools">
            <span>Firmando, chi firma conferma di aver letto i documenti e le scelte sui consensi.</span>
            <button type="button" class="gest-sign-pad-clear" x-on:click="clear()" x-show="signed">Cancella e rifirma</button>
        </div>
    </div>
</x-dynamic-component>
