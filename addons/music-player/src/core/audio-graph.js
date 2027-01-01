import {
    EQ_BANDS,
    dbToGain,
    effectiveBands,
    effectivePreampDb,
    normalizeEqState,
} from './equalizer.js';

export function isWebAudioSupported() {
    if (typeof window === 'undefined') return false;
    const Ctor = window.AudioContext || window.webkitAudioContext;
    if (typeof Ctor !== 'function') return false;
    try {
        return typeof Ctor.prototype?.createMediaElementSource === 'function'
            && typeof Ctor.prototype?.createBiquadFilter === 'function';
    } catch {
        return false;
    }
}

export function createAudioGraph(audioElement, { onError = null } = {}) {
    let context = null;
    let source = null;
    let preamp = null;
    let filters = [];
    let analyser = null;
    let ready = false;
    let failed = false;

    const notifyError = (message, error) => {
        try {
            onError?.(message, error);
        } catch {
            // abaikan
        }
    };

    function ensure() {
        if (ready) return api;
        if (failed) return null;
        if (!audioElement || !isWebAudioSupported()) {
            failed = true;
            return null;
        }

        try {
            const Ctor = window.AudioContext || window.webkitAudioContext;
            context = new Ctor();
            preamp = context.createGain();
            filters = EQ_BANDS.map((band) => {
                const filter = context.createBiquadFilter();
                filter.type = band.type;
                filter.frequency.value = band.frequency;
                if (band.q) filter.Q.value = band.q;
                filter.gain.value = 0;
                return filter;
            });
            analyser = context.createAnalyser();
            analyser.fftSize = 512;
            analyser.smoothingTimeConstant = 0.8;

            source = context.createMediaElementSource(audioElement);
            source.connect(preamp);
            let node = preamp;
            for (const filter of filters) {
                node.connect(filter);
                node = filter;
            }
            node.connect(analyser);
            analyser.connect(context.destination);
            ready = true;
            return api;
        } catch (error) {
            failed = true;
            try {
                source?.disconnect?.();
                context?.close?.();
            } catch {
                // abaikan
            }
            context = null;
            source = null;
            preamp = null;
            filters = [];
            analyser = null;
            ready = false;
            notifyError('graph-create', error);
            return null;
        }
    }

    async function resume() {
        if (!ensure()) return false;
        try {
            if (context.state === 'suspended' && typeof context.resume === 'function') {
                await context.resume();
            }
            return context.state !== 'closed';
        } catch (error) {
            notifyError('graph-resume', error);
            return false;
        }
    }

    function setEqualizer(input) {
        const state = normalizeEqState(input);
        if (!ready || !context) return;
        try {
            const gains = effectiveBands(state);
            const now = context.currentTime || 0;
            filters.forEach((filter, index) => {
                const value = gains[index] || 0;
                if (filter.gain && typeof filter.gain.setTargetAtTime === 'function') {
                    filter.gain.setTargetAtTime(value, now, 0.015);
                } else if (filter.gain) {
                    filter.gain.value = value;
                }
            });
            const preampValue = dbToGain(effectivePreampDb(state));
            if (preamp.gain && typeof preamp.gain.setTargetAtTime === 'function') {
                preamp.gain.setTargetAtTime(preampValue, now, 0.015);
            } else if (preamp.gain) {
                preamp.gain.value = preampValue;
            }
        } catch (error) {
            notifyError('eq-apply', error);
        }
    }

    function getAnalyser() {
        return ready ? analyser : null;
    }

    function getContext() {
        return ready ? context : null;
    }

    function isReady() {
        return ready;
    }

    function destroy() {
        try {
            source?.disconnect?.();
            preamp?.disconnect?.();
            filters.forEach((filter) => filter.disconnect?.());
            analyser?.disconnect?.();
        } catch {
            // abaikan
        }
        try {
            if (context && context.state !== 'closed') {
                const closing = context.close?.();
                if (closing && typeof closing.catch === 'function') closing.catch(() => {});
            }
        } catch {
            // abaikan
        }
        context = null;
        source = null;
        preamp = null;
        filters = [];
        analyser = null;
        ready = false;
    }

    const api = {
        ensure,
        resume,
        setEqualizer,
        getAnalyser,
        getContext,
        isReady,
        destroy,
        get supported() {
            return !failed && isWebAudioSupported();
        },
    };

    return api;
}
