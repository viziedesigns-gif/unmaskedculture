const page = document.getElementById('jarPage');
const historyPage = document.getElementById('jarHistoryPage');

async function post(url, payload) {
    const csrf = (page || historyPage).dataset.csrf;
    const response = await fetch('/challenge/api/' + url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
        body: JSON.stringify({...payload, csrf_token: csrf})
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.success) {
        if (data.empty && page) {
            updateCount(0);
            page.dispatchEvent(new Event('jar:empty'));
        }
        throw new Error(data.error || 'Please check your connection and try again.');
    }
    return data;
}

function updateCount(value) {
    const n = Number(value);
    page.dataset.entryCount = n;
    document.getElementById('jarEntryCount').textContent = n ? n + (n === 1 ? ' note saved' : ' notes saved') : 'A home for small joys';
    document.getElementById('jarWelcome').hidden = n > 0;
    document.getElementById('jarCycle').hidden = n < 2;
    document.getElementById('jarPullButton').hidden = !n;
    document.getElementById('jarWriteButton').querySelector('span').textContent = n ? 'Write a note' : 'Write your first note';
    document.getElementById('jarObject').setAttribute('aria-label', n ? 'Pull a random note' : 'Write your first note');
}

if (page) {
    const id = name => document.getElementById(name);
    const compose = id('jarCompose');
    const reveal = id('jarRevealModal');
    const form = id('jarAddForm');
    const message = id('jarMessage');
    const submit = form.querySelector('[type=submit]');
    const pull = id('jarPullButton');
    const write = id('jarWriteButton');
    const jar = id('jarObject');
    const feedback = id('jarFeedback');
    const status = id('jarFormStatus');
    const question = id('jarQuestion');
    const promptText = id('jarPromptText');
    const prompts = [
        ['happy_moment', 'What made you smile today?'],
        ['gratitude', 'Who made today a little easier?'],
        ['encouragement', 'What would you tell yourself on a hard day?'],
        ['memory', 'What part of today would you like to relive?'],
        ['gratitude', 'What ordinary thing felt special today?'],
        ['encouragement', 'What’s one small win you’re proud of?'],
        ['memory', 'Which conversation do you want to remember?'],
        ['happy_moment', 'When did you last laugh out loud?']
    ];
    let prompt = Math.floor(Date.parse(page.dataset.day) / 86400000) % prompts.length;
    promptText.textContent = prompts[prompt][1];
    id('jarNextPrompt').addEventListener('click', () => {
        prompt = (prompt + 1) % prompts.length;
        promptText.textContent = prompts[prompt][1];
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            promptText.animate([{opacity:0, transform:'translateY(5px)'}, {opacity:1, transform:'translateY(0)'}], {duration:240});
        }
    });

    let saving = false;
    let drawSource;
    let writeSource;
    let clearFeedback;
    function openComposer(inspired) {
        if (saving || pull.disabled) return;
        feedback.textContent = '';
        if (!message.value) {
            question.hidden = !inspired;
            question.textContent = inspired ? prompts[prompt][1] : '';
            form.elements.entry_type.value = inspired ? prompts[prompt][0] : 'general';
            status.textContent = '';
        }
        writeSource = document.activeElement;
        compose.showModal();
        message.focus();
    }
    write.addEventListener('click', () => openComposer(false));
    id('jarPrompt').addEventListener('click', () => openComposer(true));
    jar.addEventListener('click', () => Number(page.dataset.entryCount) ? pull.click() : openComposer(false));
    message.addEventListener('input', () => {
        id('jarCharacterCount').textContent = message.value.length;
        message.setCustomValidity('');
        status.textContent = '';
    });
    for (const dialog of [compose, reveal]) {
        dialog.addEventListener('click', event => {
            if (event.target === dialog || event.target.closest('[data-close]')) dialog.close();
        });
    }

    // Motion is optional. A rendering problem must never obscure a saved or drawn note.
    async function scene(action, type) {
        const detail = {type};
        page.dispatchEvent(new CustomEvent('jar:' + action, {detail}));
        await detail.animation?.catch(() => {});
    }
    function lock(busy) {
        for (const el of [pull, jar, write, id('jarPrompt')]) el.disabled = busy;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        if (!message.value.trim()) {
            message.setCustomValidity('Write a note before saving.');
            message.reportValidity();
            return;
        }
        clearTimeout(clearFeedback);
        saving = true;
        lock(true);
        const type = form.elements.entry_type.value;
        form.querySelector('fieldset').disabled = submit.disabled = message.readOnly = true;
        status.textContent = '';
        submit.querySelector('span').textContent = 'Saving…';
        try {
            const data = await post('jar_add.php', {entry_type: type, message: message.value});
            compose.close();
            form.reset();
            id('jarCharacterCount').textContent = '0';
            updateCount(data.entry_count);
            window.KintoHaptics?.success?.();
            feedback.textContent = 'Saved to your Jar';
            await scene('save', data.entry.entry_type);
            clearTimeout(clearFeedback);
            clearFeedback = setTimeout(() => { feedback.textContent = ''; }, 2000);
        } catch (error) {
            status.textContent = error instanceof TypeError ? 'Check your connection. Your draft is still here.' : error.message;
            if (!compose.open) {
                feedback.textContent = 'Couldn’t save. Open your draft to try again.';
            }
        } finally {
            submit.querySelector('span').textContent = 'Save to Jar';
            form.querySelector('fieldset').disabled = submit.disabled = message.readOnly = false;
            saving = false;
            lock(false);
            if (!compose.open) (writeSource instanceof HTMLButtonElement ? writeSource : write).focus({preventScroll:true});
        }
    });
    compose.addEventListener('close', () => {
        if (message.value) write.querySelector('span').textContent = 'Resume draft';
        else updateCount(page.dataset.entryCount);
    });

    pull.addEventListener('click', async () => {
        if (!Number(page.dataset.entryCount) || pull.disabled) return;
        clearTimeout(clearFeedback);
        feedback.textContent = '';
        drawSource = document.activeElement === jar ? jar : pull;
        lock(true);
        pull.querySelector('span').textContent = 'Choosing…';
        try {
            const {entry} = await post('jar_pull.php', {});
            await scene('draw', entry.entry_type);
            reveal.dataset.paper = entry.entry_type;
            id('jarRevealType').textContent = entry.entry_type_label;
            id('jarRevealMessage').textContent = entry.message;
            id('jarRevealMessage').classList.toggle('long-note', entry.message.length > 150);
            id('jarRevealAuthor').textContent = entry.author_name === 'You' ? 'From you' : 'From ' + entry.author_name;
            id('jarRevealDate').textContent = entry.created_at_label;
            reveal.showModal();
            reveal.scrollTop = 0;
        } catch (error) {
            lock(false);
            showFlash('error', error instanceof TypeError ? 'Check your connection and try again.' : error.message);
        } finally {
            pull.querySelector('span').textContent = 'Pull a note';
        }
    });
    reveal.addEventListener('close', async () => {
        id('jarRevealMessage').textContent = '';
        id('jarRevealAuthor').textContent = '';
        id('jarRevealDate').textContent = '';
        await scene('return');
        lock(false);
        drawSource?.focus({preventScroll:true});
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && !message.value) location.reload();
    });
}

if (historyPage) {
    const list = document.getElementById('jarHistoryList');
    list.addEventListener('click', async event => {
        const button = event.target.closest('[data-delete-jar-entry]');
        if (!button || button.disabled) return;
        if (!await confirmKinto('Remove this note from your Jar? This cannot be undone.', 'Remove note')) return;
        button.disabled = true;
        try {
            await post('jar_delete.php', {entry_id: Number(button.dataset.deleteJarEntry)});
            // Refill the current page and refresh pagination and note totals.
            location.reload();
        } catch (error) {
            showFlash('error', error.message);
            button.disabled = false;
        }
    });
}
