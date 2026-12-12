(() => {
    const setup = document.querySelector('.setup');
    const form = setup.querySelector('form');
    const pages = [...form.querySelectorAll('section')];
    const track = setup.querySelector('.track');
    const next = document.getElementById('next');
    const back = document.getElementById('back');
    const start = Number(setup.dataset.start);
    const total = Number(setup.dataset.total);
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let busy = false;
    window.lucide?.createIcons();

    function show(i, initial = false) {
        if (!pages[i]) return;
        const page = pages[i];
        form.classList.toggle('reverse', i < index);
        pages.forEach(item => { item.hidden = item !== page; });
        index = i;
        const count = start + i;
        track.firstElementChild.style.width = (100 * count / total) + '%';
        track.setAttribute('aria-valuenow', count);
        document.getElementById('stepNumber').textContent = count;
        back.hidden = i === 0;
        next.querySelector('span').textContent = i === pages.length - 1 ? next.dataset.last : 'Continue';
        if (form.querySelector('.invite')) form.querySelector('.invite').hidden = i > 0;
        if (!initial) {
            form.querySelector(':scope > .alert')?.remove();
            const heading = page.querySelector('h1');
            heading.tabIndex = -1;
            heading.focus({preventScroll: true});
            window.scrollTo({top: 0, behavior: 'instant'});
        }
    }
    back.addEventListener('click', () => show(index - 1));
    // Keep the independent photo File and all other answers in memory when
    // the server rejects a code, age, or upload. No drafts in browser storage.
    async function saveProfile() {
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: {Accept:'application/json'}
            });
            if (response.redirected) {
                location.replace(response.url);
                return;
            }
            const data = await response.json();
            if (data.success) {
                location.replace('/challenge/onboarding/tour.php');
                return;
            }
            if (data.reload) {
                location.reload();
                return;
            }
            if (data.photoFailed) {
                form.elements.profile_pic.value = '';
                form.elements.profile_pic.dispatchEvent(new Event('change'));
            }
            show(data.step - start);
            showError(data.error);
        } catch {
            showError('We couldn’t confirm the save. Check your connection and try again.');
        }
    }
    function showError(message) {
        let alert = form.querySelector(':scope > .alert');
        if (!alert) {
            alert = document.createElement('p');
            alert.className = 'alert';
            alert.setAttribute('role','alert');
            form.prepend(alert);
        }
        alert.textContent = message;
        busy = false;
        back.disabled = next.disabled = false;
        next.querySelector('span').textContent = index === pages.length - 1 ? next.dataset.last : 'Continue';
        window.scrollTo({top:0, behavior:'instant'});
    }
    form.noValidate = true;
    form.addEventListener('submit', event => {
        if (event.defaultPrevented || busy) return event.preventDefault();
        const skip = event.submitter?.name === 'skip';
        if (!skip) {
            if (form.elements.year && pages[index].contains(form.elements.year) &&
                document.getElementById('birthday').dataset.entered !== '1') {
                event.preventDefault();
                const hint = document.querySelector('.date-hint');
                hint.textContent = 'Set your birthday with the sliders before continuing.';
                hint.classList.add('error');
                form.elements.year.focus();
                return;
            }
            for (let i = 0; i <= index; i++) {
                const invalid = pages[i].querySelector(':invalid');
                if (invalid) {
                    event.preventDefault();
                    if (i !== index) show(i);
                    invalid.reportValidity();
                    return;
                }
            }
            if (index < pages.length - 1) {
                event.preventDefault();
                show(index + 1);
                return;
            }
        }
        busy = true;
        back.disabled = next.disabled = true;
        next.querySelector('span').textContent = 'Saving…';
        if (form.id === 'profileOnboardingForm' && window.fetch) {
            event.preventDefault();
            saveProfile();
        }
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && busy) location.reload();
    });

    const name = form.elements.first_name;
    name?.addEventListener('input', () => {
        name.setCustomValidity(name.value.trim() ? '' : 'Please enter a name.');
        const initial = document.getElementById('previewInitial');
        if (initial) initial.textContent = Array.from(name.value.trim())[0]?.toUpperCase() || 'K';
    });

    const password = form.elements.password;
    if (password) {
        const reveal = document.getElementById('reveal');
        reveal.addEventListener('click', () => {
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            reveal.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            [...reveal.children].forEach((icon, i) => icon.toggleAttribute('hidden', Boolean(i) !== visible));
        });
        const rules = [...document.querySelectorAll('#rules li')];
        function checkPassword() {
            const value = password.value;
            const checks = [Array.from(value).length >= 8, /[A-Z]/.test(value), /[a-z]/.test(value), /[0-9]/.test(value)];
            rules.forEach((rule, i) => {
                rule.classList.toggle('met', checks[i]);
                rule.setAttribute('aria-label', rule.textContent + (checks[i] ? ' met' : ' needed'));
            });
            password.setCustomValidity(new TextEncoder().encode(value).length > 72
                ? 'Please shorten this password to 72 bytes or fewer.'
                : checks.every(Boolean) ? '' : 'Meet all four requirements to continue.');
        }
        password.addEventListener('input', checkPassword);
        password.addEventListener('change', checkPassword);
        checkPassword();
    }

    const zone = form.elements.timezone;
    if (zone) {
        const detected = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (detected && form.dataset.detect === '1') {
            if (![...zone.options].some(o => o.value === detected)) {
                zone.add(new Option(detected.replaceAll('_', ' '), detected));
            }
            zone.value = detected;
        }
        const clock = () => {
            if (!zone.value) return;
            let time;
            try {
                time = new Date().toLocaleTimeString('en-US', {timeZone: zone.value, hour:'numeric', minute:'2-digit'});
            } catch {
                document.getElementById('clock').textContent = 'Time preview unavailable on this device.';
                return;
            }
            document.getElementById('clock').textContent = (zone.value === detected ? 'Device time' : 'Local time') + ' · ' + time;
        };
        clock();
        setInterval(clock, 30000);
        zone.addEventListener('change', clock);

        const {year, month, day} = form.elements;
        const hint = document.querySelector('.date-hint');
        const help = hint.textContent;
        const format = new Intl.DateTimeFormat('en-US', {dateStyle:'long'});
        function refreshDate(changed = true) {
            const output = document.getElementById('birthday');
            if (changed) output.dataset.entered = '1';
            day.max = new Date(+year.value, +month.value, 0).getDate();
            const birth = new Date(+year.value, +month.value - 1, +day.value);
            const today = new Date();
            const age = today.getFullYear() - birth.getFullYear() -
                Number(new Date(today.getFullYear(), birth.getMonth(), birth.getDate()) > today);
            month.setAttribute('aria-valuetext', birth.toLocaleString('en-US', {month:'long'}));
            output.textContent = output.dataset.entered === '1' ? format.format(birth) : 'Set your birthday';
            const message = age < 13 ? 'You must be at least 13 to use Kinto.' : '';
            hint.textContent = message || help;
            hint.classList.toggle('error', Boolean(message));
            year.setCustomValidity(message);
        }
        for (const slider of [year,month,day]) slider.addEventListener('input', refreshDate);
        for (const button of document.querySelectorAll('[data-adjust]')) {
            button.addEventListener('click', () => {
                const slider = button.parentElement.querySelector('input');
                slider.stepUp(+button.dataset.adjust);
                refreshDate();
            });
        }
        refreshDate(false);

        const photo = form.elements.profile_pic;
        const preview = document.getElementById('previewPhoto');
        const remove = document.getElementById('removeProfilePhoto');
        const photoHint = document.getElementById('profilePicHint');
        const clear = () => {
            photo.value = '';
            photo.dispatchEvent(new Event('change'));
        };
        let url;
        remove.addEventListener('click', () => { clear(); photo.focus(); });
        photo.addEventListener('profilephotoready', event => {
            if (url) URL.revokeObjectURL(url);
            url = null;
            preview.hidden = true;
            preview.removeAttribute('src');
            remove.hidden = !photo.files.length;
            document.querySelector('.pick span').textContent = 'Choose a photo';
            if (!event.detail) return;
            url = URL.createObjectURL(event.detail);
            preview.src = url;
        });
        preview.addEventListener('load', () => {
            if (!url) return;
            preview.hidden = false;
            photoHint.textContent = 'Looking good! Your photo is ready.';
            document.querySelector('.pick span').textContent = 'Change photo';
            if (!motion.matches) preview.animate([{opacity:0,transform:'scale(.9)'}, {opacity:1,transform:'scale(1)'}], {duration:260});
        });
        preview.addEventListener('error', () => {
            if (!url) return;
            clear();
            photoHint.textContent = 'Try another image or continue without a photo.';
        });
        form.querySelectorAll('[name="profile_tone"]').forEach(input => input.addEventListener('change', () => {
            document.querySelector('.portrait').dataset.tone = input.value;
        }));
        function syncChoice() {
            for (const panel of form.querySelectorAll('[data-choice]')) {
                panel.hidden = panel.dataset.choice !== form.elements.circle_choice.value;
                const field = panel.querySelector('input');
                field.required = !panel.hidden;
                field.disabled = panel.hidden;
            }
        }
        form.querySelectorAll('[name="circle_choice"]').forEach(el => el.addEventListener('change', syncChoice));
        form.elements.invite_code.addEventListener('input', e => {
            e.target.nextElementSibling.textContent = 'You’ll review the invitation on Daily before joining.';
        });
        syncChoice();
    }

    const copy = document.getElementById('copyLink');
    copy?.addEventListener('click', async () => {
        const link = copy.previousElementSibling;
        try {
            await navigator.clipboard.writeText(link.value);
            copy.querySelector('span').textContent = 'Link copied';
        } catch {
            link.hidden = false;
            link.focus();
            link.select();
            copy.querySelector('span').textContent = 'Select link';
        }
    });
    form.classList.add('ready');
    if (form.id === 'tourForm') {
        try { sessionStorage.setItem('kintoSplashSeen', '1'); } catch {}
    }
    show(Number(form.dataset.step || start) - start, true);
})();
