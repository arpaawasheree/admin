import '../css/typing-challenge.css';

const articleLinks = document.querySelectorAll('[data-typing-challenge-trigger]');

if (articleLinks.length) {
    let clickCount = 0;
    let navigationTimer = null;
    let activeDialog = null;

    const prompts = [
        'Kreativitas tumbuh dari rasa ingin tahu dan keberanian untuk mencoba.',
        'Ide sederhana bisa menjadi karya besar jika dikerjakan dengan tekun.',
        'Belajar hal baru dimulai dari satu langkah kecil yang konsisten.'
    ];

    function openChallenge(returnFocus) {
        if (activeDialog) return;

        const previousOverflow = document.body.style.overflow;
        const mobileMenu = document.getElementById('mobileMenu');
        const menuToggle = document.getElementById('menuToggle');
        mobileMenu?.classList.remove('open');
        menuToggle?.setAttribute('aria-expanded', 'false');
        menuToggle?.setAttribute('aria-label', 'Buka menu');
        const overlay = document.createElement('div');
        overlay.className = 'typing-egg-overlay';
        overlay.innerHTML = `
            <section class="typing-egg-dialog" role="dialog" aria-modal="true" aria-labelledby="typing-egg-title">
                <button class="typing-egg-close" type="button" aria-label="Tutup tantangan">×</button>
                <p class="typing-egg-kicker">Easter egg</p>
                <h2 id="typing-egg-title">Typing Challenge</h2>
                <p class="typing-egg-intro">Ketik kalimat di bawah secepat dan seakurat mungkin. Waktu mulai saat kamu mulai mengetik.</p>
                <p class="typing-egg-prompt" aria-live="polite"></p>
                <label class="typing-egg-label" for="typing-egg-input">Ketik kalimat</label>
                <input class="typing-egg-input" id="typing-egg-input" type="text" autocomplete="off" autocapitalize="off" spellcheck="false">
                <div class="typing-egg-stats" aria-live="polite">
                    <span data-typing-time>30 dtk</span>
                    <span data-typing-speed>0 WPM</span>
                    <span data-typing-accuracy>100% akurat</span>
                </div>
                <p class="typing-egg-status" role="status" aria-live="polite">Mulai dengan mengetik kalimat.</p>
                <button class="typing-egg-restart" type="button">Main lagi</button>
            </section>`;
        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';
        activeDialog = overlay;

        const input = overlay.querySelector('#typing-egg-input');
        const prompt = overlay.querySelector('.typing-egg-prompt');
        const timeLabel = overlay.querySelector('[data-typing-time]');
        const speedLabel = overlay.querySelector('[data-typing-speed]');
        const accuracyLabel = overlay.querySelector('[data-typing-accuracy]');
        const status = overlay.querySelector('.typing-egg-status');
        const restart = overlay.querySelector('.typing-egg-restart');
        let phraseIndex = 0;
        let seconds = 30;
        let startedAt = null;
        let interval = null;
        let completedCharacters = 0;
        let attemptedCharacters = 0;
        let currentCorrectCharacters = 0;
        let previousInput = '';
        let finished = false;

        function stopTimer() {
            if (interval !== null) window.clearInterval(interval);
            interval = null;
        }

        function showPrompt() {
            prompt.textContent = prompts[phraseIndex % prompts.length];
            input.value = '';
        }

        function close() {
            stopTimer();
            overlay.remove();
            activeDialog = null;
            document.body.style.overflow = previousOverflow;
            returnFocus?.focus();
        }

        function updateStats() {
            const current = input.value;
            const attempted = attemptedCharacters;
            const correct = completedCharacters + currentCorrectCharacters;
            const elapsed = startedAt ? Math.max(1, (Date.now() - startedAt) / 1000) : 1;
            const wpm = Math.round((correct / 5) / (elapsed / 60));
            const accuracy = attempted ? Math.round((correct / attempted) * 100) : 100;
            speedLabel.textContent = `${wpm} WPM`;
            accuracyLabel.textContent = `${accuracy}% akurat`;
        }

        function finish() {
            if (finished) return;
            finished = true;
            stopTimer();
            input.disabled = true;
            status.textContent = 'Waktu habis. Tekan Main lagi untuk mencoba kembali.';
        }

        function start() {
            stopTimer();
            phraseIndex = 0;
            seconds = 30;
            startedAt = null;
            completedCharacters = 0;
            attemptedCharacters = 0;
            currentCorrectCharacters = 0;
            previousInput = '';
            finished = false;
            input.disabled = false;
            timeLabel.textContent = `${seconds} dtk`;
            status.textContent = 'Mulai dengan mengetik kalimat.';
            showPrompt();
            updateStats();
            input.focus();
        }

        input.addEventListener('input', () => {
            if (finished) return;
            if (!startedAt) {
                startedAt = Date.now();
                status.textContent = 'Teruskan sampai waktu habis.';
                interval = window.setInterval(() => {
                    seconds--;
                    timeLabel.textContent = `${seconds} dtk`;
                    updateStats();
                    if (seconds <= 0) finish();
                }, 1000);
            }
            const current = input.value;
            const target = prompts[phraseIndex % prompts.length];
            let prefix = 0;
            while (prefix < previousInput.length && prefix < current.length && previousInput[prefix] === current[prefix]) prefix++;
            let oldSuffix = previousInput.length;
            let newSuffix = current.length;
            while (oldSuffix > prefix && newSuffix > prefix && previousInput[oldSuffix - 1] === current[newSuffix - 1]) {
                oldSuffix--;
                newSuffix--;
            }
            const inserted = current.slice(prefix, newSuffix);
            attemptedCharacters += inserted.length;
            currentCorrectCharacters = 0;
            for (let index = 0; index < current.length; index++) {
                if (current[index] === target[index]) currentCorrectCharacters++;
            }
            previousInput = current;

            if (current === target) {
                completedCharacters += currentCorrectCharacters;
                phraseIndex++;
                currentCorrectCharacters = 0;
                previousInput = '';
                showPrompt();
            }
            updateStats();
        });

        overlay.querySelector('.typing-egg-close').addEventListener('click', close);
        restart.addEventListener('click', start);
        overlay.addEventListener('click', event => {
            if (event.target === overlay) close();
        });
        overlay.addEventListener('keydown', event => {
            if (event.key === 'Escape') close();
            if (event.key !== 'Tab') return;
            const focusable = [...overlay.querySelectorAll('button:not(:disabled), input:not(:disabled)')]
                .filter(element => element.getClientRects().length > 0);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });

        start();
    }

    articleLinks.forEach(link => {
        link.addEventListener('click', event => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const destination = link.href;
            clickCount++;
            if (navigationTimer !== null) window.clearTimeout(navigationTimer);

            if (clickCount >= 3) {
                clickCount = 0;
                navigationTimer = null;
                openChallenge(link);
                return;
            }

            navigationTimer = window.setTimeout(() => {
                clickCount = 0;
                navigationTimer = null;
                window.location.assign(destination);
            }, 420);
        });
    });
}
