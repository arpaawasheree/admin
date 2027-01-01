import { animate, createTimeline, stagger } from 'animejs';

const SCRAMBLE_CHARS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!%#_';

function canAnimate(target, reduce) {
    return Boolean(target) && !reduce;
}

function setText(target, text) {
    if (!target || typeof text !== 'string') return;
    if (target.textContent !== text) target.textContent = text;
}

export function revertAnimation(animation) {
    if (!animation) return;
    try {
        if (typeof animation.revert === 'function') animation.revert();
        else if (typeof animation.cancel === 'function') animation.cancel();
    } catch {
        // Animasi mungkin sudah selesai atau elemen sudah dilepas.
    }
}

export function stopAnimation(animation) {
    if (!animation) return;
    try {
        if (typeof animation.cancel === 'function') animation.cancel();
        else if (typeof animation.pause === 'function') animation.pause();
    } catch {
        // abaikan animasi yang sudah selesai
    }
}

/**
 * Teks berubah dari karakter acak menjadi teks asli. Progres digerakkan
 * anime.js lewat objek proxy agar teks akhir selalu bisa dipastikan.
 */
function animateScrambleText(target, text, { delay = 0, duration = 600, ease = 'outCubic' } = {}) {
    if (!target) return null;
    if (!text) {
        target.textContent = '';
        return null;
    }
    const proxy = { progress: 0 };
    let last = '';
    const render = (value) => {
        const progress = Math.max(0, Math.min(1, Number(value) || 0));
        const reveal = Math.floor(progress * text.length);
        let output = '';
        for (let index = 0; index < text.length; index += 1) {
            const char = text[index];
            if (char === ' ' || index < reveal) output += char;
            else output += SCRAMBLE_CHARS[Math.floor(Math.random() * SCRAMBLE_CHARS.length)];
        }
        if (output !== last) {
            last = output;
            target.textContent = output;
        }
    };
    render(0);
    const animation = animate(proxy, {
        progress: [0, 1],
        duration,
        delay,
        ease,
        onUpdate: () => render(proxy.progress),
        onComplete: () => {
            target.textContent = text;
        },
    });
    return animation;
}

function composeContentAnimation({ timeline = null, scrambles = [], finalize = null } = {}) {
    const stopScrambles = () => {
        for (const animation of scrambles) {
            try {
                animation?.cancel?.();
            } catch {
                // abaikan
            }
        }
    };
    return {
        revert() {
            stopScrambles();
            if (typeof finalize === 'function') finalize();
            if (timeline) {
                try {
                    timeline.revert?.();
                } catch {
                    // abaikan
                }
            }
        },
        cancel() {
            stopScrambles();
            if (timeline) {
                try {
                    timeline.cancel?.();
                } catch {
                    // abaikan
                }
            }
        },
    };
}

export function animatePanelOpen(target, { reduce = false } = {}) {
    if (!canAnimate(target, reduce)) return null;
    return animate(target, {
        opacity: [0, 1],
        translateY: [14, 0],
        scale: [0.98, 1],
        duration: 280,
        ease: 'outCubic',
    });
}

export function animatePanelClose(target, { reduce = false, onComplete } = {}) {
    if (!canAnimate(target, reduce)) {
        if (typeof onComplete === 'function') onComplete();
        return null;
    }
    return animate(target, {
        opacity: [1, 0],
        translateY: [0, 10],
        scale: [1, 0.98],
        duration: 190,
        ease: 'inCubic',
        onComplete: () => {
            if (typeof onComplete === 'function') onComplete();
        },
    });
}

export function animateDockEnter(target, { reduce = false } = {}) {
    if (!canAnimate(target, reduce)) return null;
    return animate(target, {
        opacity: [0, 1],
        translateY: [12, 0],
        scale: [0.86, 1],
        duration: 320,
        ease: 'outCubic',
    });
}

/** Animasi isi mini player saat melebar atau berganti lagu. */
export function animateDockContent(target, { reduce = false, title = '', artist = '' } = {}) {
    if (!target) return null;
    const titleEl = target.querySelector('.smp-dock-title');
    const artistEl = target.querySelector('.smp-dock-artist');
    const finalize = () => {
        setText(titleEl, title);
        setText(artistEl, artist);
    };
    if (reduce) {
        finalize();
        return null;
    }
    const timeline = createTimeline({ defaults: { ease: 'outCubic' } });
    const thumb = target.querySelector('.smp-dock-thumb');
    const textItems = Array.from(target.querySelectorAll('.smp-dock-text > *'));
    const actionButtons = Array.from(target.querySelectorAll('.smp-dock-actions button'));
    if (thumb) {
        timeline.add(thumb, {
            opacity: [0, 1],
            scale: [0.8, 1],
            rotate: [-8, 0],
            duration: 380,
            ease: 'outBack',
        }, 0);
    }
    if (textItems.length > 0) {
        timeline.add(textItems, {
            opacity: [0, 1],
            translateY: [6, 0],
            duration: 280,
            delay: stagger(40),
        }, 30);
    }
    if (actionButtons.length > 0) {
        timeline.add(actionButtons, {
            opacity: [0, 1],
            scale: [0.85, 1],
            duration: 240,
            delay: stagger(35),
        }, 70);
    }
    const scrambles = [
        title ? animateScrambleText(titleEl, title, { delay: 50, duration: 560 }) : null,
        artist ? animateScrambleText(artistEl, artist, { delay: 100, duration: 620 }) : null,
    ].filter(Boolean);
    return composeContentAnimation({ timeline, scrambles, finalize });
}

/** Animasi seluruh elemen panel window; judul/artis/album di-scramble. */
export function animatePanelContent(target, { reduce = false, title = '', artist = '', album = '' } = {}) {
    if (!target) return null;
    const titleEl = target.querySelector('.smp-now-meta h2');
    const artistEl = target.querySelector('.smp-now-artist-name');
    const albumEl = target.querySelector('.smp-now-album');
    const finalize = () => {
        setText(titleEl, title);
        setText(artistEl, artist);
        if (albumEl) setText(albumEl, album);
    };
    if (reduce) {
        finalize();
        return null;
    }
    const timeline = createTimeline({ defaults: { ease: 'outCubic' } });
    const head = target.querySelector('.smp-panel-head');
    const cover = target.querySelector('.smp-cover-stage');
    const meta = target.querySelector('.smp-now-meta');
    const favorite = target.querySelector('.smp-favorite');
    const progress = target.querySelector('.smp-progress-block');
    const volume = target.querySelector('.smp-volume');
    const controls = Array.from(target.querySelectorAll('.smp-controls > *'));
    const tabs = Array.from(target.querySelectorAll('.smp-tabs > button'));

    if (head) {
        timeline.add(head, { opacity: [0, 1], translateY: [-8, 0], duration: 260 }, 0);
    }
    if (cover) {
        timeline.add(cover, {
            opacity: [0, 1],
            scale: [0.86, 1],
            rotate: [-5, 0],
            duration: 420,
            ease: 'outBack',
        }, 40);
    }
    if (meta) {
        timeline.add(meta, { opacity: [0, 1], translateX: [10, 0], duration: 320 }, 60);
    }
    if (favorite) {
        timeline.add(favorite, {
            opacity: [0, 1],
            scale: [0.7, 1],
            duration: 300,
            ease: 'outBack',
        }, 120);
    }
    if (progress) {
        timeline.add(progress, { opacity: [0, 1], translateY: [8, 0], duration: 320 }, 120);
    }
    if (volume) {
        timeline.add(volume, { opacity: [0, 1], translateY: [8, 0], duration: 300 }, 150);
    }
    if (controls.length > 0) {
        timeline.add(controls, {
            opacity: [0, 1],
            translateY: [10, 0],
            scale: [0.85, 1],
            duration: 320,
            delay: stagger(35),
        }, 150);
    }
    if (tabs.length > 0) {
        timeline.add(tabs, {
            opacity: [0, 1],
            translateY: [8, 0],
            duration: 280,
            delay: stagger(35),
        }, 190);
    }

    const scrambles = [
        title ? animateScrambleText(titleEl, title, { delay: 80, duration: 700 }) : null,
        artist ? animateScrambleText(artistEl, artist, { delay: 150, duration: 640 }) : null,
        albumEl && album ? animateScrambleText(albumEl, album, { delay: 210, duration: 600 }) : null,
    ].filter(Boolean);
    return composeContentAnimation({ timeline, scrambles, finalize });
}

export function animateNoticeIn(target, { reduce = false } = {}) {
    if (!canAnimate(target, reduce)) return null;
    return animate(target, {
        opacity: [0, 1],
        translateY: [10, 0],
        translateX: [12, 0],
        scale: [0.97, 1],
        duration: 280,
        ease: 'outCubic',
    });
}

export function animateNoticeOut(target, { reduce = false, onComplete } = {}) {
    if (!canAnimate(target, reduce)) {
        if (typeof onComplete === 'function') onComplete();
        return null;
    }
    return animate(target, {
        opacity: [1, 0],
        translateY: [0, 8],
        scale: [1, 0.97],
        duration: 180,
        ease: 'inCubic',
        onComplete: () => {
            if (typeof onComplete === 'function') onComplete();
        },
    });
}

/** Transisi konten tab/layout panel (lirik, daftar lagu, equalizer). */
export function animateAuxContent(target, { reduce = false, rows = false } = {}) {
    if (!canAnimate(target, reduce)) return null;
    const timeline = createTimeline({ defaults: { ease: 'outCubic' } });
    timeline.add(target, {
        opacity: [0, 1],
        translateY: [8, 0],
        duration: 220,
    }, 0);
    const selector = rows
        ? '.smp-track'
        : '.smp-setting-row, .smp-eq-row, .smp-eq-presets button, .smp-eq-actions button, .smp-lyric';
    const items = Array.from(target.querySelectorAll(selector)).slice(0, 16);
    if (items.length > 0) {
        timeline.add(items, {
            opacity: [0, 1],
            translateY: [8, 0],
            duration: 250,
            delay: stagger(24),
        }, 30);
    }
    return timeline;
}
