<!-- =========================================================
     ULTRA FLAPPY BIRD PLUGIN
     Paste langsung ke website
========================================================= -->
<script>
(function () {
    'use strict';

    /* =========================================================
       1. BASIC CONFIG
    ========================================================= */
    const CONFIG = {
        width: 360,
        height: 540,
        fps: 60,
        storageKey: 'ultraFlappyBestScore'
    };

    /* =========================================================
       2. REMOVE OLD INSTANCE IF ANY
    ========================================================= */
    if (window.__ULTRA_FLAPPY_BIRD__) {
        try {
            window.__ULTRA_FLAPPY_BIRD__.destroy();
        } catch (e) {}
    }

    const plugin = {};
    window.__ULTRA_FLAPPY_BIRD__ = plugin;

    /* =========================================================
       3. GLOBAL STYLES
    ========================================================= */
    const style = document.createElement('style');

    style.textContent = `
        #ufb-launcher {
            position: fixed;
            right: 22px;
            bottom: 22px;
            width: 62px;
            height: 62px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            z-index: 2147483646;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 29px;
            color: white;

            background:
                linear-gradient(145deg, #ffca3a, #ff8c00);

            box-shadow:
                0 7px 0 #cc6800,
                0 12px 25px rgba(0,0,0,.32);

            transition:
                transform .15s ease,
                box-shadow .15s ease;
        }

        #ufb-launcher:hover {
            transform: translateY(-3px) scale(1.06);
            box-shadow:
                0 10px 0 #cc6800,
                0 16px 30px rgba(0,0,0,.38);
        }

        #ufb-launcher:active {
            transform: translateY(4px) scale(.97);
            box-shadow:
                0 3px 0 #cc6800,
                0 6px 12px rgba(0,0,0,.28);
        }

        #ufb-modal {
            position: fixed;
            inset: 0;
            z-index: 2147483647;

            display: none;

            align-items: center;
            justify-content: center;
            flex-direction: column;

            background:
                radial-gradient(
                    circle at center,
                    rgba(40,50,80,.32),
                    rgba(0,0,0,.93)
                );

            backdrop-filter: blur(7px);
            -webkit-backdrop-filter: blur(7px);

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            user-select: none;
        }

        #ufb-wrap {
            position: relative;

            width: min(92vw, 400px);
            aspect-ratio: 2 / 3;

            max-height: 82vh;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        #ufb-canvas {
            width: 100%;
            height: 100%;

            border-radius: 18px;

            image-rendering: pixelated;

            box-shadow:
                0 25px 60px rgba(0,0,0,.60),
                0 0 0 3px rgba(255,255,255,.14);

            touch-action: manipulation;
        }

        #ufb-controls {
            display: flex;
            gap: 10px;

            margin-top: 15px;
        }

        .ufb-btn {
            border: none;
            border-radius: 12px;

            padding: 10px 16px;

            color: white;

            font-size: 14px;
            font-weight: 700;

            cursor: pointer;

            box-shadow:
                0 4px 0 rgba(0,0,0,.30);

            transition:
                transform .12s ease,
                filter .12s ease;
        }

        .ufb-btn:hover {
            filter: brightness(1.12);
            transform: translateY(-2px);
        }

        .ufb-btn:active {
            transform: translateY(2px);
        }

        #ufb-close {
            background: #e74c3c;
        }

        #ufb-mute {
            background: #34495e;
        }

        #ufb-tip {
            margin-top: 9px;

            color: rgba(255,255,255,.60);

            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 500px) {
            #ufb-launcher {
                right: 15px;
                bottom: 15px;
            }

            #ufb-wrap {
                width: 94vw;
                max-height: 78vh;
            }
        }
    `;

    document.head.appendChild(style);

    /* =========================================================
       4. CREATE UI
    ========================================================= */

    const launcher = document.createElement('button');

    launcher.id = 'ufb-launcher';
    launcher.innerHTML = '🎮';
    launcher.setAttribute('aria-label', 'Open Flappy Bird');

    document.body.appendChild(launcher);

    const modal = document.createElement('div');
    modal.id = 'ufb-modal';

    const wrap = document.createElement('div');
    wrap.id = 'ufb-wrap';

    const canvas = document.createElement('canvas');
    canvas.id = 'ufb-canvas';

    canvas.width = CONFIG.width;
    canvas.height = CONFIG.height;

    const controls = document.createElement('div');
    controls.id = 'ufb-controls';

    const closeBtn = document.createElement('button');
    closeBtn.className = 'ufb-btn';
    closeBtn.id = 'ufb-close';
    closeBtn.textContent = '✕ Tutup';

    const muteBtn = document.createElement('button');
    muteBtn.className = 'ufb-btn';
    muteBtn.id = 'ufb-mute';
    muteBtn.textContent = '🔊 Suara';

    const tip = document.createElement('div');
    tip.id = 'ufb-tip';
    tip.textContent = 'Klik / Tap / Space untuk terbang';

    controls.appendChild(muteBtn);
    controls.appendChild(closeBtn);

    wrap.appendChild(canvas);

    modal.appendChild(wrap);
    modal.appendChild(controls);
    modal.appendChild(tip);

    document.body.appendChild(modal);

    const ctx = canvas.getContext('2d');

    ctx.imageSmoothingEnabled = false;

    /* =========================================================
       5. AUDIO ENGINE
    ========================================================= */

    let audioCtx = null;
    let masterGain = null;

    let muted = false;

    function initAudio() {
        if (audioCtx) return;

        try {
            audioCtx = new (
                window.AudioContext ||
                window.webkitAudioContext
            )();

            masterGain = audioCtx.createGain();
            masterGain.gain.value = 0.18;

            masterGain.connect(audioCtx.destination);
        } catch (e) {
            audioCtx = null;
        }
    }

    function resumeAudio() {
        if (!audioCtx) return;

        if (audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
    }

    function tone(
        frequency,
        duration,
        type = 'square',
        volume = .18,
        slide = 0
    ) {
        if (muted) return;

        initAudio();

        if (!audioCtx || !masterGain) return;

        resumeAudio();

        const oscillator = audioCtx.createOscillator();
        const gain = audioCtx.createGain();

        oscillator.type = type;

        oscillator.frequency.setValueAtTime(
            frequency,
            audioCtx.currentTime
        );

        if (slide !== 0) {
            oscillator.frequency.linearRampToValueAtTime(
                frequency + slide,
                audioCtx.currentTime + duration
            );
        }

        gain.gain.setValueAtTime(
            volume,
            audioCtx.currentTime
        );

        gain.gain.exponentialRampToValueAtTime(
            0.001,
            audioCtx.currentTime + duration
        );

        oscillator.connect(gain);
        gain.connect(masterGain);

        oscillator.start();

        oscillator.stop(
            audioCtx.currentTime + duration
        );
    }

    function sfxFlap() {
        tone(560, .07, 'square', .13, 150);
    }

    function sfxScore() {
        tone(880, .07, 'square', .12, 220);

        setTimeout(() => {
            tone(1180, .08, 'square', .10, 100);
        }, 35);
    }

    function sfxHit() {
        tone(160, .18, 'sawtooth', .16, -90);

        setTimeout(() => {
            tone(90, .22, 'triangle', .13, -35);
        }, 50);
    }

    function sfxStart() {
        tone(440, .08, 'square', .10, 120);

        setTimeout(() => {
            tone(660, .10, 'square', .11, 160);
        }, 80);
    }

    /* =========================================================
       6. GAME STATE
    ========================================================= */

    const STATE = {
        READY: 0,
        PLAYING: 1,
        GAMEOVER: 2
    };

    let state = STATE.READY;

    let animationFrame = null;

    let lastTime = 0;

    let elapsed = 0;

    let score = 0;

    let bestScore =
        Number(
            localStorage.getItem(CONFIG.storageKey)
        ) || 0;

    let screenShake = 0;

    /* =========================================================
       7. BIRD
    ========================================================= */

    const bird = {
        x: 78,
        y: 230,

        w: 34,
        h: 26,

        velocity: 0,

        gravity: 1050,

        flapPower: -380,

        rotation: 0,

        wingTimer: 0
    };

    function resetBird() {
        bird.x = 78;
        bird.y = 230;

        bird.velocity = 0;

        bird.rotation = 0;

        bird.wingTimer = 0;
    }

    /* =========================================================
       8. PIPES
    ========================================================= */

    const pipes = [];

    const PIPE = {
        width: 57,

        gap: 145,

        speed: 175,

        spawnDistance: 210
    };

    function resetPipes() {
        pipes.length = 0;

        pipes.push(
            createPipe(CONFIG.width + 90)
        );

        pipes.push(
            createPipe(CONFIG.width + 90 + PIPE.spawnDistance)
        );
    }

    function createPipe(x) {

        const minTop = -170;

        const maxTop =
            CONFIG.height -
            PIPE.gap -
            150;

        const top =
            Math.random() *
            (maxTop - minTop) +
            minTop;

        return {
            x,
            top,

            scored: false
        };
    }

    /* =========================================================
       9. PARTICLES
    ========================================================= */

    const particles = [];

    function spawnParticle(
        x,
        y,
        color,
        amount = 8,
        spread = 1
    ) {

        for (let i = 0; i < amount; i++) {

            particles.push({
                x,
                y,

                vx:
                    (Math.random() - .5) *
                    120 *
                    spread,

                vy:
                    (Math.random() - .5) *
                    120 *
                    spread,

                life:
                    .35 +
                    Math.random() * .35,

                maxLife:
                    .35 +
                    Math.random() * .35,

                size:
                    2 +
                    Math.random() * 4,

                color
            });
        }
    }

    function updateParticles(dt) {

        for (
            let i = particles.length - 1;
            i >= 0;
            i--
        ) {

            const p = particles[i];

            p.x += p.vx * dt;
            p.y += p.vy * dt;

            p.vy += 400 * dt;

            p.life -= dt;

            if (p.life <= 0) {
                particles.splice(i, 1);
            }
        }
    }

    function drawParticles() {

        for (const p of particles) {

            const alpha =
                Math.max(
                    0,
                    p.life / p.maxLife
                );

            ctx.globalAlpha = alpha;

            ctx.fillStyle = p.color;

            ctx.fillRect(
                Math.round(p.x),
                Math.round(p.y),
                Math.ceil(p.size),
                Math.ceil(p.size)
            );
        }

        ctx.globalAlpha = 1;
    }

    /* =========================================================
       10. CLOUDS
    ========================================================= */

    const clouds = [
        { x: 30, y: 85, s: 1.0 },
        { x: 190, y: 135, s: .7 },
        { x: 310, y: 68, s: .8 }
    ];

    function updateClouds(dt) {

        for (const c of clouds) {

            c.x -= 15 * c.s * dt;

            if (c.x < -100) {
                c.x = CONFIG.width + 80;
            }
        }
    }

    function drawCloud(x, y, scale) {

        ctx.fillStyle = 'rgba(255,255,255,.80)';

        ctx.beginPath();

        ctx.arc(
            x,
            y,
            18 * scale,
            0,
            Math.PI * 2
        );

        ctx.arc(
            x + 20 * scale,
            y - 8 * scale,
            24 * scale,
            0,
            Math.PI * 2
        );

        ctx.arc(
            x + 46 * scale,
            y,
            18 * scale,
            0,
            Math.PI * 2
        );

        ctx.fill();

        ctx.fillRect(
            x - 5 * scale,
            y,
            55 * scale,
            17 * scale
        );
    }

    /* =========================================================
       11. BACKGROUND
    ========================================================= */

    function drawBackground() {

        /* SKY GRADIENT */
        const sky =
            ctx.createLinearGradient(
                0,
                0,
                0,
                CONFIG.height
            );

        sky.addColorStop(
            0,
            '#4cc9f0'
        );

        sky.addColorStop(
            .65,
            '#90e0ef'
        );

        sky.addColorStop(
            1,
            '#caf0f8'
        );

        ctx.fillStyle = sky;

        ctx.fillRect(
            0,
            0,
            CONFIG.width,
            CONFIG.height
        );

        /* SUN */

        ctx.fillStyle =
            'rgba(255,221,89,.85)';

        ctx.beginPath();

        ctx.arc(
            282,
            82,
            31,
            0,
            Math.PI * 2
        );

        ctx.fill();

        /* CLOUDS */

        for (const c of clouds) {
            drawCloud(
                c.x,
                c.y,
                c.s
            );
        }

        /* FAR HILLS */

        ctx.fillStyle = '#78c679';

        ctx.beginPath();

        ctx.moveTo(0, 350);

        for (let x = 0; x <= CONFIG.width; x += 40) {

            const y =
                330 +
                Math.sin(
                    x * .018
                ) * 22;

            ctx.lineTo(
                x,
                y
            );
        }

        ctx.lineTo(
            CONFIG.width,
            CONFIG.height
        );

        ctx.lineTo(
            0,
            CONFIG.height
        );

        ctx.closePath();

        ctx.fill();

        /* NEAR HILLS */

        ctx.fillStyle = '#52b788';

        ctx.beginPath();

        ctx.moveTo(0, 405);

        for (
            let x = 0;
            x <= CONFIG.width;
            x += 35
        ) {

            const y =
                388 +
                Math.sin(
                    x * .035 + 1
                ) * 24;

            ctx.lineTo(
                x,
                y
            );
        }

        ctx.lineTo(
            CONFIG.width,
            CONFIG.height
        );

        ctx.lineTo(
            0,
            CONFIG.height
        );

        ctx.closePath();

        ctx.fill();

        /* GROUND */

        ctx.fillStyle = '#ded26d';

        ctx.fillRect(
            0,
            495,
            CONFIG.width,
            45
        );

        ctx.fillStyle = '#8bc34a';

        ctx.fillRect(
            0,
            495,
            CONFIG.width,
            7
        );

        /* GROUND PATTERN */

        ctx.fillStyle =
            'rgba(120,90,40,.16)';

        for (
            let x = -20;
            x < CONFIG.width + 20;
            x += 32
        ) {

            ctx.fillRect(
                x,
                515,
                14,
                4
            );
        }
    }

    /* =========================================================
       12. PIXEL BIRD SPRITE
    ========================================================= */

    function drawBird() {

        const cx =
            bird.x + bird.w / 2;

        const cy =
            bird.y + bird.h / 2;

        ctx.save();

        ctx.translate(
            cx,
            cy
        );

        ctx.rotate(
            bird.rotation
        );

        /* BODY SHADOW */

        ctx.fillStyle =
            'rgba(0,0,0,.18)';

        ctx.fillRect(
            -15,
            6,
            27,
            8
        );

        /* BODY */

        ctx.fillStyle = '#ffd166';

        ctx.fillRect(
            -16,
            -11,
            28,
            22
        );

        /* BODY HIGHLIGHT */

        ctx.fillStyle =
            '#ffe69a';

        ctx.fillRect(
            -13,
            -8,
            16,
            6
        );

        /* ORANGE BELLY */

        ctx.fillStyle =
            '#ffb703';

        ctx.fillRect(
            -14,
            4,
            25,
            8
        );

        /* WING ANIMATION */

        const wing =
            Math.sin(
                bird.wingTimer * 17
            );

        ctx.save();

        ctx.translate(
            -4,
            wing > 0 ? 1 : 3
        );

        ctx.fillStyle =
            '#f4a261';

        if (wing > 0) {

            ctx.fillRect(
                -10,
                -4,
                14,
                8
            );

        } else {

            ctx.fillRect(
                -10,
                1,
                14,
                8
            );
        }

        ctx.restore();

        /* BEAK */

        ctx.fillStyle =
            '#f77f00';

        ctx.fillRect(
            10,
            -2,
            13,
            7
        );

        ctx.fillStyle =
            '#ff9f1c';

        ctx.fillRect(
            17,
            -2,
            7,
            3
        );

        /* EYE */

        ctx.fillStyle =
            '#ffffff';

        ctx.fillRect(
            3,
            -10,
            9,
            9
        );

        ctx.fillStyle =
            '#111';

        ctx.fillRect(
            8,
            -8,
            4,
            4
        );

        /* OUTLINE PIXELS */

        ctx.fillStyle =
            '#d97706';

        ctx.fillRect(
            -17,
            -10,
            3,
            20
        );

        ctx.fillRect(
            -13,
            -13,
            20,
            2
        );

        ctx.fillRect(
            -13,
            11,
            23,
            2
        );

        ctx.restore();
    }

    /* =========================================================
       13. PIPE SPRITE
    ========================================================= */

    function drawPipe(x, top) {

        const bottom =
            top + PIPE.gap;

        const pipeColor =
            '#38b000';

        const pipeDark =
            '#168500';

        const pipeLight =
            '#70d83f';

        /* UPPER PIPE */

        drawSinglePipe(
            x,
            -50,
            PIPE.width,
            top + 50
        );

        /* LOWER PIPE */

        drawSinglePipe(
            x,
            bottom,
            PIPE.width,
            CONFIG.height -
            bottom +
            20
        );
    }

    function drawSinglePipe(
        x,
        y,
        width,
        height
    ) {

        /* BODY */

        ctx.fillStyle =
            '#38b000';

        ctx.fillRect(
            x,
            y,
            width,
            height
        );

        /* DARK EDGE */

        ctx.fillStyle =
            '#168500';

        ctx.fillRect(
            x,
            y,
            7,
            height
        );

        ctx.fillRect(
            x + width - 7,
            y,
            7,
            height
        );

        /* LIGHT EDGE */

        ctx.fillStyle =
            '#70d83f';

        ctx.fillRect(
            x + 8,
            y,
            8,
            height
        );

        /* PIPE CAP */

        ctx.fillStyle =
            '#2a9d00';

        ctx.fillRect(
            x - 5,
            y,
            width + 10,
            19
        );

        ctx.fillStyle =
            '#71d742';

        ctx.fillRect(
            x + 2,
            y + 2,
            width + 2,
            5
        );

        ctx.fillStyle =
            '#168500';

        ctx.fillRect(
            x - 5,
            y + 16,
            width + 10,
            3
        );
    }

    /* =========================================================
       14. TEXT RENDERING
    ========================================================= */

    function drawText(
        text,
        x,
        y,
        size,
        fill = '#fff'
    ) {

        ctx.font =
            `900 ${size}px Arial`;

        ctx.textAlign = 'center';

        ctx.lineWidth = 6;

        ctx.strokeStyle =
            'rgba(0,0,0,.42)';

        ctx.strokeText(
            text,
            x,
            y
        );

        ctx.fillStyle = fill;

        ctx.fillText(
            text,
            x,
            y
        );

        ctx.textAlign = 'left';
    }

    /* =========================================================
       15. GAME UI
    ========================================================= */

    function drawScorePanel() {

        if (state !== STATE.PLAYING)
            return;

        /* Score */

        drawText(
            score.toString(),
            CONFIG.width / 2,
            63,
            42
        );
    }

    function drawReadyScreen() {

        /* Dark transparent panel */

        ctx.fillStyle =
            'rgba(0,0,0,.16)';

        ctx.fillRect(
            27,
            170,
            CONFIG.width - 54,
            165
        );

        drawText(
            'FLAPPY',
            CONFIG.width / 2,
            215,
            36
        );

        drawText(
            'BIRD',
            CONFIG.width / 2,
            257,
            36,
            '#ffd166'
        );

        ctx.font =
            'bold 17px Arial';

        ctx.textAlign =
            'center';

        ctx.fillStyle =
            '#fff';

        ctx.fillText(
            'TAP / CLICK / SPACE',
            CONFIG.width / 2,
            298
        );

        ctx.font =
            '14px Arial';

        ctx.fillStyle =
            'rgba(255,255,255,.75)';

        ctx.fillText(
            'untuk mulai terbang',
            CONFIG.width / 2,
            321
        );

        ctx.textAlign = 'left';
    }

    function drawGameOver() {

        ctx.fillStyle =
            'rgba(0,0,0,.45)';

        ctx.fillRect(
            0,
            0,
            CONFIG.width,
            CONFIG.height
        );

        /* Panel */

        ctx.fillStyle =
            '#fff';

        ctx.fillRect(
            48,
            145,
            CONFIG.width - 96,
            220
        );

        ctx.fillStyle =
            '#f8f9fa';

        ctx.fillRect(
            53,
            150,
            CONFIG.width - 106,
            210
        );

        drawText(
            'GAME OVER',
            CONFIG.width / 2,
            195,
            30,
            '#e63946'
        );

        ctx.font =
            'bold 17px Arial';

        ctx.fillStyle =
            '#555';

        ctx.textAlign =
            'center';

        ctx.fillText(
            'SKOR',
            CONFIG.width / 2,
            232
        );

        ctx.font =
            '900 38px Arial';

        ctx.fillStyle =
            '#222';

        ctx.fillText(
            score,
            CONFIG.width / 2,
            268
        );

        ctx.font =
            'bold 15px Arial';

        ctx.fillStyle =
            '#777';

        ctx.fillText(
            'BEST',
            CONFIG.width / 2,
            298
        );

        ctx.font =
            '900 24px Arial';

        ctx.fillStyle =
            '#ff9f1c';

        ctx.fillText(
            bestScore,
            CONFIG.width / 2,
            326
        );

        ctx.font =
            'bold 14px Arial';

        ctx.fillStyle =
            '#555';

        ctx.fillText(
            'Tap untuk mencoba lagi',
            CONFIG.width / 2,
            352
        );

        ctx.textAlign =
            'left';
    }

    /* =========================================================
       16. COLLISION
    ========================================================= */

    function collisionRect(
        ax,
        ay,
        aw,
        ah,
        bx,
        by,
        bw,
        bh
    ) {

        return (
            ax < bx + bw &&
            ax + aw > bx &&
            ay < by + bh &&
            ay + ah > by
        );
    }

    function checkCollision(pipe) {

        const padding = 5;

        const bx =
            bird.x + padding;

        const by =
            bird.y + padding;

        const bw =
            bird.w - padding * 2;

        const bh =
            bird.h - padding * 2;

        const topHeight =
            pipe.top + 50;

        const bottomY =
            pipe.top + PIPE.gap;

        const bottomHeight =
            CONFIG.height -
            bottomY +
            20;

        if (
            collisionRect(
                bx,
                by,
                bw,
                bh,
                pipe.x - 5,
                -50,
                PIPE.width + 10,
                topHeight + 50
            )
        ) {
            return true;
        }

        if (
            collisionRect(
                bx,
                by,
                bw,
                bh,
                pipe.x - 5,
                bottomY,
                PIPE.width + 10,
                bottomHeight
            )
        ) {
            return true;
        }

        return false;
    }

    /* =========================================================
       17. GAME OVER
    ========================================================= */

    function gameOver() {

        if (state === STATE.GAMEOVER)
            return;

        state =
            STATE.GAMEOVER;

        screenShake =
            14;

        sfxHit();

        spawnParticle(
            bird.x + 15,
            bird.y + 12,
            '#ffca3a',
            25,
            1.6
        );

        if (score > bestScore) {

            bestScore = score;

            localStorage.setItem(
                CONFIG.storageKey,
                bestScore
            );
        }
    }

    /* =========================================================
       18. START / FLAP
    ========================================================= */

    function flap() {

        resumeAudio();

        if (state === STATE.READY) {

            state =
                STATE.PLAYING;

            resetBird();

            resetPipes();

            score = 0;

            sfxStart();

            bird.velocity =
                bird.flapPower;

            spawnParticle(
                bird.x,
                bird.y + 14,
                '#ffffff',
                5,
                .6
            );

            return;
        }

        if (state === STATE.PLAYING) {

            bird.velocity =
                bird.flapPower;

            sfxFlap();

            spawnParticle(
                bird.x - 2,
                bird.y + 15,
                '#fff3b0',
                5,
                .6
            );

            return;
        }

        if (state === STATE.GAMEOVER) {

            state =
                STATE.READY;

            score = 0;

            resetBird();

            resetPipes();
        }
    }

    /* =========================================================
       19. UPDATE
    ========================================================= */

    function update(dt) {

        if (state === STATE.PLAYING) {

            /* BIRD */

            bird.velocity +=
                bird.gravity * dt;

            bird.y +=
                bird.velocity * dt;

            bird.wingTimer += dt;

            bird.rotation =
                Math.max(
                    -.45,
                    Math.min(
                        1.15,
                        bird.velocity / 480
                    )
                );

            /* PIPE */

            for (
                let i = pipes.length - 1;
                i >= 0;
                i--
            ) {

                const pipe =
                    pipes[i];

                pipe.x -=
                    PIPE.speed * dt;

                if (
                    !pipe.scored &&
                    pipe.x + PIPE.width <
                    bird.x
                ) {

                    pipe.scored = true;

                    score++;

                    sfxScore();

                    spawnParticle(
                        pipe.x + PIPE.width,
                        bird.y,
                        '#ffffff',
                        8,
                        .8
                    );
                }

                if (
                    checkCollision(pipe)
                ) {

                    gameOver();

                    break;
                }

                if (
                    pipe.x + PIPE.width <
                    -40
                ) {

                    pipes.splice(
                        i,
                        1
                    );
                }
            }

            /* SPAWN NEW PIPE */

            if (pipes.length > 0) {

                const last =
                    pipes[pipes.length - 1];

                if (
                    last.x <
                    CONFIG.width -
                    PIPE.spawnDistance
                ) {

                    pipes.push(
                        createPipe(
                            CONFIG.width + 40
                        )
                    );
                }
            }

            /* FLOOR / SKY */

            if (
                bird.y + bird.h >
                495
            ) {

                bird.y =
                    495 - bird.h;

                gameOver();
            }

            if (
                bird.y < -20
            ) {

                bird.y = -20;

                gameOver();
            }
        }

        else if (
            state === STATE.READY
        ) {

            bird.wingTimer += dt;

            bird.y =
                230 +
                Math.sin(
                    elapsed * 2.7
                ) * 9;

            bird.rotation =
                Math.sin(
                    elapsed * 2.7
                ) * .04;
        }

        else if (
            state === STATE.GAMEOVER
        ) {

            bird.wingTimer += dt;

            bird.velocity +=
                bird.gravity * dt;

            bird.y +=
                bird.velocity * dt;

            bird.rotation +=
                2.5 * dt;

            if (
                bird.y + bird.h >
                495
            ) {

                bird.y =
                    495 - bird.h;

                bird.velocity = 0;
            }
        }

        updateParticles(dt);

        updateClouds(dt);

        screenShake *=
            Math.pow(.001, dt);

        if (screenShake < .1)
            screenShake = 0;
    }

    /* =========================================================
       20. DRAW
    ========================================================= */

    function render() {

        ctx.save();

        /* SCREEN SHAKE */

        if (screenShake > 0) {

            ctx.translate(
                (Math.random() - .5) *
                screenShake,

                (Math.random() - .5) *
                screenShake
            );
        }

        drawBackground();

        /* PIPES */

        for (const pipe of pipes) {

            drawPipe(
                pipe.x,
                pipe.top
            );
        }

        /* PARTICLES */

        drawParticles();

        /* BIRD */

        drawBird();

        /* UI */

        drawScorePanel();

        if (state === STATE.READY) {
            drawReadyScreen();
        }

        if (state === STATE.GAMEOVER) {
            drawGameOver();
        }

        ctx.restore();
    }

    /* =========================================================
       21. GAME LOOP
    ========================================================= */

    function loop(time) {

        if (!modalOpen)
            return;

        if (!lastTime)
            lastTime = time;

        let dt =
            (time - lastTime) / 1000;

        lastTime = time;

        dt =
            Math.min(
                dt,
                .033
            );

        elapsed += dt;

        update(dt);

        render();

        animationFrame =
            requestAnimationFrame(loop);
    }

    /* =========================================================
       22. OPEN / CLOSE
    ========================================================= */

    let modalOpen = false;

    function openGame() {

        modalOpen = true;

        modal.style.display =
            'flex';

        document.body.style.overflow =
            'hidden';

        initAudio();

        resumeAudio();

        if (!animationFrame) {

            lastTime = 0;

            animationFrame =
                requestAnimationFrame(
                    loop
                );
        }
    }

    function closeGame() {

        modalOpen = false;

        modal.style.display =
            'none';

        document.body.style.overflow =
            '';

        if (animationFrame) {

            cancelAnimationFrame(
                animationFrame
            );

            animationFrame = null;
        }

        lastTime = 0;
    }

    /* =========================================================
       23. RESET
    ========================================================= */

    function resetGame() {

        state =
            STATE.READY;

        score = 0;

        particles.length = 0;

        resetBird();

        resetPipes();
    }

    /* =========================================================
       24. INPUT
    ========================================================= */

    canvas.addEventListener(
        'pointerdown',
        function (e) {

            e.preventDefault();

            flap();
        }
    );

    window.addEventListener(
        'keydown',
        function (e) {

            if (
                !modalOpen ||
                e.code !== 'Space'
            ) {
                return;
            }

            e.preventDefault();

            flap();
        }
    );

    /* =========================================================
       25. UI EVENTS
    ========================================================= */

    launcher.addEventListener(
        'click',
        openGame
    );

    closeBtn.addEventListener(
        'click',
        closeGame
    );

    muteBtn.addEventListener(
        'click',
        function () {

            muted = !muted;

            muteBtn.textContent =
                muted
                    ? '🔇 Suara'
                    : '🔊 Suara';

            if (!muted) {

                initAudio();

                resumeAudio();

                tone(
                    650,
                    .08,
                    'square',
                    .08,
                    100
                );
            }
        }
    );

    /* =========================================================
       26. BACKGROUND TAB PAUSE
    ========================================================= */

    document.addEventListener(
        'visibilitychange',
        function () {

            if (
                document.hidden &&
                modalOpen
            ) {

                if (animationFrame) {

                    cancelAnimationFrame(
                        animationFrame
                    );

                    animationFrame = null;
                }

            } else if (
                !document.hidden &&
                modalOpen
            ) {

                lastTime = 0;

                if (!animationFrame) {

                    animationFrame =
                        requestAnimationFrame(
                            loop
                        );
                }

                resumeAudio();
            }
        }
    );

    /* =========================================================
       27. MODAL BACKDROP
    ========================================================= */

    modal.addEventListener(
        'click',
        function (e) {

            if (e.target === modal) {
                closeGame();
            }
        }
    );

    /* =========================================================
       28. INITIALIZE
    ========================================================= */

    resetGame();

    /* =========================================================
       29. CLEANUP API
    ========================================================= */

    plugin.destroy = function () {

        closeGame();

        launcher.remove();
        modal.remove();
        style.remove();

        window.removeEventListener(
            'keydown',
            flap
        );

        if (audioCtx) {

            try {
                audioCtx.close();
            } catch (e) {}
        }

        delete window.__ULTRA_FLAPPY_BIRD__;
    };

})();
</script>
<!-- =========================================================
     END ULTRA FLAPPY BIRD
========================================================= -->