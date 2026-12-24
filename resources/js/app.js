const form = document.querySelector('[data-upload]');

if (form) {
    const file = form.querySelector('input[type=file]');
    const button = form.querySelector('button');
    const status = form.querySelector('[data-status]');
    const say = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('error', isError);
    };

    file.addEventListener('change', () => {
        form.querySelector('[data-name]').textContent = file.files[0]?.name ?? 'No file chosen';
        say('');
    });

    form.addEventListener('submit', async (event) => {
        const chosen = file.files[0];
        const isPdf = chosen && /\.pdf$/i.test(chosen.name);
        const isImage = chosen && /^image\/(png|jpeg|webp)$/.test(chosen.type);

        if (!chosen || (!isPdf && !isImage)) {
            if (chosen) busy();
            return; // The server reads Word and Excel files.
        }

        event.preventDefault();
        if (chosen.size > 10 * 1024 * 1024) return say('The file may be at most 10 MB.', true);
        busy();

        try {
            const { readScan } = await import('./ocr.js');
            const text = await readScan(chosen, isPdf, form.dataset.ocr, say);

            if (text !== null) {
                form.elements.ocr_text.value = text;
                form.elements.ocr_name.value = chosen.name;
                file.disabled = true; // The scan itself stays on this device.
            }
            form.submit();
        } catch (error) {
            console.error(error);
            button.disabled = false;
            say('This scan could not be read. Try a sharper copy, or another file.', true);
        }
    });

    function busy() {
        button.disabled = true;
        say('Reading the file…');
    }

    // Coming back with the browser's back button must not leave the form locked.
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        file.disabled = false;
    });
}
