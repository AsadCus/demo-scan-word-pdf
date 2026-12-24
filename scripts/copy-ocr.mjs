// The OCR engine is served from this site, not from a CDN, so no document or visit is seen by a third party.
import { cpSync, mkdirSync, readdirSync } from 'node:fs';

const to = 'public/build/ocr';
mkdirSync(`${to}/pdfjs`, { recursive: true });
cpSync('node_modules/tesseract.js/dist/worker.min.js', `${to}/worker.min.js`);
cpSync('node_modules/@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz', `${to}/eng.traineddata.gz`);
for (const file of readdirSync('node_modules/tesseract.js-core')) {
    if (/lstm\.wasm\.js$/.test(file)) cpSync(`node_modules/tesseract.js-core/${file}`, `${to}/${file}`);
}
cpSync('node_modules/pdfjs-dist/wasm', `${to}/pdfjs`, { recursive: true });
