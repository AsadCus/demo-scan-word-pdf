import * as pdfjs from 'pdfjs-dist';
import PdfWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?worker';
import { createWorker } from 'tesseract.js';

const MAX_PAGES = 8;
const PAGE_WIDTH = 1900; // pixels: enough for small print, still fine on a phone

/** Reads a scan on this device. Returns null when the PDF already has text, which the server reads better. */
export async function readScan(file, isPdf, assets, say) {
    assets = new URL(assets, location.href).href;
    const pages = isPdf ? await pdfPages(file, assets) : [() => imageCanvas(file)];
    if (!pages) return null;

    say('Loading the text recognition (about 7 MB, only the first time)…');
    let current = 0;
    const worker = await createWorker('eng', 1, {
        workerPath: `${assets}/worker.min.js`,
        corePath: assets,
        langPath: assets,
        workerBlobURL: false,
        logger: ({ status, progress }) => {
            if (status === 'recognizing text') say(`Reading page ${current} of ${pages.length}: ${Math.round(progress * 100)}%`);
        },
    });

    try {
        let text = '';
        for (const draw of pages) {
            current++;
            const { data } = await worker.recognize(await draw());
            text += `${data.text}\n`;
        }
        return text;
    } finally {
        await worker.terminate();
    }
}

async function pdfPages(file, assets) {
    pdfjs.GlobalWorkerOptions.workerPort ??= new PdfWorker();
    const pdf = await pdfjs.getDocument({ data: await file.arrayBuffer(), wasmUrl: `${assets}/pdfjs/` }).promise;
    const numbers = Array.from({ length: Math.min(pdf.numPages, MAX_PAGES) }, (_, i) => i + 1);

    let letters = 0;
    for (const number of numbers) {
        const { items } = await (await pdf.getPage(number)).getTextContent();
        letters += items.reduce((sum, item) => sum + (item.str?.trim().length ?? 0), 0);
    }
    if (letters > 200) return null;

    return numbers.map((number) => async () => {
        const page = await pdf.getPage(number);
        const viewport = page.getViewport({ scale: PAGE_WIDTH / page.getViewport({ scale: 1 }).width });
        const canvas = Object.assign(document.createElement('canvas'), { width: viewport.width, height: viewport.height });
        await page.render({ canvas, viewport }).promise;
        return canvas;
    });
}

async function imageCanvas(file) {
    const image = await createImageBitmap(file);
    const scale = Math.min(2, PAGE_WIDTH / image.width);
    const canvas = Object.assign(document.createElement('canvas'), { width: image.width * scale, height: image.height * scale });
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
    return canvas;
}
