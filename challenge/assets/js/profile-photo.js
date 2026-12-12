(() => {
    const input = document.querySelector('input[type="file"][data-profile-photo]');
    if (!input) return;

    const form = input.form;
    const hint = document.getElementById(input.getAttribute('aria-describedby'));
    const helpText = hint.textContent;
    const maximumBytes = 5 * 1024 * 1024;
    let selection = 0;
    let reading = false;

    // Read the provider-backed file once. WebView can reject the upload if it
    // later checks the original URI's modification time again.
    async function copyPhoto(file, isCurrent) {
        const reader = file.stream().getReader();
        const chunks = [];
        let size = 0;
        try {
            for (;;) {
                const { value, done } = await reader.read();
                if (!isCurrent()) {
                    await reader.cancel();
                    return null;
                }
                if (done) break;
                size += value.byteLength;
                if (size > maximumBytes) {
                    await reader.cancel();
                    throw new RangeError('Choose a profile photo up to 5 MB.');
                }
                chunks.push(value);
            }
        } finally {
            reader.releaseLock();
        }
        return new File(chunks, file.name, { type: file.type });
    }

    input.addEventListener('change', async () => {
        const current = ++selection;
        const file = input.files[0];
        reading = Boolean(file);
        hint.textContent = file ? 'Preparing your photo…' : helpText;
        input.dispatchEvent(new CustomEvent('profilephotoready', { detail: null }));
        if (!file) return;

        try {
            const photo = await copyPhoto(file, () => current === selection);
            if (!photo || current !== selection) return;

            const transfer = new DataTransfer();
            transfer.items.add(photo);
            input.files = transfer.files;
            hint.textContent = helpText;
            input.dispatchEvent(new CustomEvent('profilephotoready', { detail: photo }));
        } catch (error) {
            if (current !== selection) return;

            input.value = '';
            input.dispatchEvent(new CustomEvent('profilephotoready', { detail: null }));
            hint.textContent = error instanceof RangeError ? error.message
                : 'This photo could not be read. Choose it again, pick a different photo, or continue without one.';
        } finally {
            if (current === selection) reading = false;
        }
    });

    form.addEventListener('submit', event => {
        if (!reading) return;
        event.preventDefault();
        hint.textContent = 'Your photo is still being prepared. Try again in a moment.';
    }, true);
})();
