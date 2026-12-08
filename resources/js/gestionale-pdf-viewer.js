// PDF viewer of the gestionale (pdf.js, served by the app): the PDF of data-src, every page
// rendered on a canvas, with zoom, download and print. See filament/gestionale/pdf-viewer.blade.php.
import * as pdfjsLib from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;

const root = document.querySelector('[data-pdf-viewer]');

if (root) {
    const pages = root.querySelector('[data-pages]');
    const status = root.querySelector('[data-status]');
    const zoomLabel = root.querySelector('[data-zoom]');
    const filename = root.dataset.filename || 'documento.pdf';
    let pdf = null;
    let bytes = null;
    let scale = 1.25;
    let rendering = 0;

    // data-fit="width" (inside a modal): the first page as wide as the viewer.
    const fitWidth = async () => {
        const page = await pdf.getPage(1);
        const width = page.getViewport({ scale: 1 }).width;
        scale = Math.max(0.5, Math.min(3, (pages.clientWidth - 16) / width));
    };

    const render = async () => {
        const run = ++rendering;
        const ratio = window.devicePixelRatio || 1;
        zoomLabel.textContent = Math.round(scale * 100) + '%';
        const canvases = [];

        for (let number = 1; number <= pdf.numPages; number++) {
            const page = await pdf.getPage(number);
            if (run !== rendering) return;
            const viewport = page.getViewport({ scale });
            const canvas = document.createElement('canvas');
            canvas.width = Math.floor(viewport.width * ratio);
            canvas.height = Math.floor(viewport.height * ratio);
            canvas.style.width = Math.floor(viewport.width) + 'px';
            canvas.style.height = Math.floor(viewport.height) + 'px';
            canvas.setAttribute('aria-label', 'Pagina ' + number + ' di ' + pdf.numPages);
            await page.render({ canvas, viewport, transform: ratio !== 1 ? [ratio, 0, 0, ratio, 0, 0] : null }).promise;
            if (run !== rendering) return;
            canvases.push(canvas);
        }

        pages.replaceChildren(...canvases);
    };

    const blobUrl = () => URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));

    root.querySelector('[data-zoom-in]').addEventListener('click', () => { scale = Math.min(3, scale + 0.25); render(); });
    root.querySelector('[data-zoom-out]').addEventListener('click', () => { scale = Math.max(0.5, scale - 0.25); render(); });

    root.querySelector('[data-download]').addEventListener('click', () => {
        if (! bytes) return;
        const link = document.createElement('a');
        link.href = blobUrl();
        link.download = filename;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 10000);
    });

    root.querySelector('[data-print]').addEventListener('click', () => {
        if (! bytes) return;
        const frame = document.createElement('iframe');
        frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
        frame.src = blobUrl();
        frame.onload = () => { frame.contentWindow.focus(); frame.contentWindow.print(); };
        document.body.appendChild(frame);
    });

    (async () => {
        try {
            const response = await fetch(root.dataset.src, { credentials: 'same-origin', headers: { Accept: 'application/pdf' } });
            if (! response.ok) throw new Error(response.status);
            bytes = new Uint8Array(await response.arrayBuffer());
            pdf = await pdfjsLib.getDocument({ data: bytes.slice() }).promise;
            root.querySelector('[data-page-count]').textContent = pdf.numPages + (pdf.numPages === 1 ? ' pagina' : ' pagine');
            status.remove();
            if (root.dataset.fit === 'width') {
                await fitWidth();
            }
            await render();
        } catch (error) {
            status.textContent = 'Non è stato possibile aprire il PDF. Chiudi la pagina e riprova.';
        }
    })();
}
