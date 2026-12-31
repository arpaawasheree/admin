<?php
// Mencegah akses file secara langsung (opsional untuk keamanan)
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    die('Akses langsung tidak diizinkan');
}
?>

<!-- Mulai Plugin Flappy Bird V2 -->
<script>
(function() {
    const style = document.createElement('style');
    style.innerHTML = `
        @keyframes flappyPulse {
            0% { box-shadow: 0 0 0 0 rgba(243, 156, 18, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(243, 156, 18, 0); }
            100% { box-shadow: 0 0 0 0 rgba(243, 156, 18, 0); }
        }
        .flappy-btn-hover { border: 0; padding: 0; }
        .flappy-btn-hover:hover { transform: scale(1.1); transition: transform 0.2s; }
        .flappy-btn-hover:active { transform: scale(.96); }
        .game-chooser { display: grid; grid-template-columns: repeat(2, minmax(110px, 1fr)); gap: 16px; width: min(390px, calc(100vw - 32px)); padding: 22px; border-radius: 22px; background: #f7fbfe; color: #102a3a; box-shadow: 0 16px 48px rgba(0,0,0,.24); }
        .game-chooser h2 { grid-column: 1 / -1; margin: 0; text-align: center; font: 800 1.15rem system-ui, sans-serif; }
        .game-choice { display: flex; flex-direction: column; align-items: center; gap: 8px; border: 0; background: transparent; color: inherit; cursor: pointer; font: 700 .88rem system-ui, sans-serif; }
        .game-choice-circle { display: grid; place-items: center; width: 76px; height: 76px; border: 2px solid rgba(0,119,182,.28); border-radius: 50%; background: #fff; color: #0077b6; box-shadow: 0 8px 18px rgba(0,88,140,.12); font-size: 1.5rem; transition: transform .18s, border-color .18s, background .18s; }
        .game-choice:hover .game-choice-circle { transform: translateY(-3px); border-color: #005f8c; background: #eaf8ff; }
        .game-chooser button:focus-visible, .game-panel button:focus-visible, .game-close:focus-visible, .game-pause:focus-visible, canvas:focus-visible { outline: 3px solid #005f8c; outline-offset: 3px; }
        .game-choice:active .game-choice-circle, .game-panel button:active, .game-close:active, .game-pause:active { transform: scale(.97); }
        .game-panel { width: min(430px, calc(100vw - 28px)); max-height: calc(100vh - 110px); overflow: auto; padding: 20px; border-radius: 20px; background: #f7fbfe; color: #102a3a; font: 500 1rem system-ui, sans-serif; }
        .game-panel h2 { margin: 0 0 8px; text-align: center; font-size: 1.2rem; }
        .game-panel p { margin: 8px 0 14px; text-align: center; }
        .game-panel button { font: inherit; }
        .game-panel .game-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; margin: 12px 0; }
        .game-panel .game-action { min-height: 44px; padding: 8px 14px; border: 1px solid rgba(0,119,182,.38); border-radius: 12px; background: #fff; color: #075985; cursor: pointer; font-weight: 700; }
        .game-panel .game-action:hover { border-color: #005f8c; background: #eaf8ff; }
        .game-panel .game-action:disabled, .game-pad button:disabled, .game-slide-tile:disabled { cursor: not-allowed; opacity: .6; }
        .game-2048-board { display: grid; grid-template-columns: repeat(4, 1fr); gap: 7px; padding: 8px; border-radius: 14px; background: #b7c8d2; }
        .game-2048-cell { display: grid; place-items: center; aspect-ratio: 1; border-radius: 9px; background: rgba(255,255,255,.55); color: #17384a; font-size: clamp(1rem, 6vw, 1.5rem); font-weight: 800; }
        .game-2048-cell[data-value="2"] { background: #f4f1e8; }
        .game-2048-cell[data-value="4"] { background: #e7dfc8; }
        .game-2048-cell[data-value="8"] { background: #f5b66b; color: #fff; }
        .game-2048-cell[data-value="16"], .game-2048-cell[data-value="32"], .game-2048-cell[data-value="64"] { background: #ef8950; color: #fff; }
        .game-snake-canvas { display: block; width: min(320px, 100%); height: auto; margin: 0 auto; border: 4px solid #d5e4ec; border-radius: 14px; background: #102a3a; touch-action: none; }
        .game-slide-board { display: grid; grid-template-columns: repeat(4, 1fr); gap: 7px; width: min(320px, 100%); margin: 0 auto; padding: 8px; border-radius: 14px; background: #b7c8d2; }
        .game-slide-tile { aspect-ratio: 1; border: 0; border-radius: 9px; background: #fff; color: #075985; cursor: pointer; font-size: clamp(1rem, 6vw, 1.4rem); font-weight: 800; }
        .game-slide-tile:hover { background: #eaf8ff; }
        .game-slide-tile:disabled { visibility: hidden; }
        .game-pad { display: grid; grid-template-columns: repeat(3, 46px); justify-content: center; gap: 5px; margin-top: 12px; }
        .game-pad button { min-height: 44px; border: 1px solid rgba(0,119,182,.38); border-radius: 10px; background: #fff; color: #075985; cursor: pointer; font-weight: 800; }
        .game-pad button:hover { border-color: #005f8c; background: #eaf8ff; }
        .game-pad button:active, .game-slide-tile:active { transform: scale(.95); }
        .game-pad [data-dir="up"] { grid-column: 2; }
        .game-pad [data-dir="left"] { grid-column: 1; grid-row: 2; }
        .game-pad [data-dir="down"] { grid-column: 2; grid-row: 2; }
        .game-pad [data-dir="right"] { grid-column: 3; grid-row: 2; }
        .game-close { min-height: 48px; margin-top: 18px; padding: 10px 22px; border: 0; border-radius: 14px; background: #b42318; color: white; cursor: pointer; font: 700 1rem system-ui, sans-serif; }
        .game-close:hover { background: #921d15; }
        .game-pause { position: absolute; top: max(12px, env(safe-area-inset-top)); right: max(12px, env(safe-area-inset-right)); display: none; min-width: 88px; min-height: 48px; padding: 8px 14px; border: 1px solid rgba(255,255,255,.5); border-radius: 12px; background: #fff; color: #075985; cursor: pointer; font: 700 1rem system-ui, sans-serif; }
        .game-pause:hover { background: #eaf8ff; }
        @media (max-width: 420px) {
            .game-chooser { gap: 12px; padding: 18px 12px; }
            .game-choice-circle { width: 68px; height: 68px; }
            .game-panel { padding: 15px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .flappy-btn-hover, .game-choice-circle { animation: none !important; transition: none; }
        }
    `;
    document.head.appendChild(style);

    const AudioContext = window.AudioContext || window.webkitAudioContext;
    let audioCtx = AudioContext ? new AudioContext() : null;

    function playSound(type) {
        if (!audioCtx) return;
        if (audioCtx.state === 'suspended') audioCtx.resume();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        const now = audioCtx.currentTime;
        if (type === 'flap') {
            osc.type = 'sine'; osc.frequency.setValueAtTime(300, now); osc.frequency.exponentialRampToValueAtTime(150, now + 0.1); gain.gain.setValueAtTime(0.1, now); gain.gain.exponentialRampToValueAtTime(0.01, now + 0.1); osc.start(now); osc.stop(now + 0.1);
        } else if (type === 'score') {
            osc.type = 'square'; osc.frequency.setValueAtTime(800, now); osc.frequency.setValueAtTime(1200, now + 0.05); gain.gain.setValueAtTime(0.05, now); gain.gain.exponentialRampToValueAtTime(0.01, now + 0.15); osc.start(now); osc.stop(now + 0.15);
        } else if (type === 'hit') {
            osc.type = 'sawtooth'; osc.frequency.setValueAtTime(150, now); osc.frequency.exponentialRampToValueAtTime(40, now + 0.3); gain.gain.setValueAtTime(0.15, now); gain.gain.exponentialRampToValueAtTime(0.01, now + 0.3); osc.start(now); osc.stop(now + 0.3);
        }
    }

    const btn = document.createElement('button');
    btn.type = 'button'; btn.innerHTML = '🎮'; btn.className = 'flappy-btn-hover';
    btn.setAttribute('aria-label', 'Buka pilihan permainan');
    btn.setAttribute('aria-expanded', 'false');
    btn.setAttribute('aria-controls', 'flappyGameMenu');
    Object.assign(btn.style, {
        position: 'fixed', bottom: '25px', right: '25px', width: '65px', height: '65px',
        borderRadius: '50%', backgroundColor: '#025beb', color: 'white', display: 'flex', 
        justifyContent: 'center', alignItems: 'center', fontSize: '32px', cursor: 'pointer', 
        zIndex: '2147483646', animation: 'flappyPulse 2s infinite'
    });
    document.body.appendChild(btn);

    const modal = document.createElement('div');
    Object.assign(modal.style, {
        position: 'fixed', top: '0', left: '0', width: '100vw', height: '100vh',
        backgroundColor: 'rgba(15, 23, 42, 0.75)', zIndex: '2147483647', display: 'none',
        justifyContent: 'center', alignItems: 'center', flexDirection: 'column', backdropFilter: 'blur(8px)'
    });
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', 'gameDialogTitle');
    document.body.appendChild(modal);

    const chooser = document.createElement('div');
    chooser.id = 'flappyGameMenu';
    chooser.className = 'game-chooser';
    chooser.innerHTML = `
        <h2 id="gameDialogTitle">Pilih permainan</h2>
        <button class="game-choice" type="button" data-game="flappy"><span class="game-choice-circle" aria-hidden="true">🐦</span><span>Flappy Bird</span></button>
        <button class="game-choice" type="button" data-game="2048"><span class="game-choice-circle" aria-hidden="true">2048</span><span>2048</span></button>
        <button class="game-choice" type="button" data-game="snake"><span class="game-choice-circle" aria-hidden="true">↝</span><span>Snake</span></button>
        <button class="game-choice" type="button" data-game="sliding"><span class="game-choice-circle" aria-hidden="true">15</span><span>Sliding Puzzle</span></button>`;
    modal.appendChild(chooser);

    const canvas = document.createElement('canvas');
    canvas.width = 340; canvas.height = 500;
    Object.assign(canvas.style, { backgroundColor: '#70c5ce', border: '5px solid #fff', borderRadius: '16px', boxShadow: '0 10px 30px rgba(0,0,0,0.5)', maxWidth: 'calc(100vw - 28px)', maxHeight: 'calc(100vh - 110px)', height: 'auto' });
    canvas.style.display = 'none';
    canvas.setAttribute('aria-label', 'Permainan Flappy Bird');
    modal.appendChild(canvas);

    const gamePanel = document.createElement('div');
    gamePanel.className = 'game-panel';
    gamePanel.style.display = 'none';
    gamePanel.setAttribute('aria-live', 'polite');
    modal.appendChild(gamePanel);

    const closeBtn = document.createElement('button');
    closeBtn.innerText = 'Tutup permainan';
    closeBtn.setAttribute('aria-label', 'Tutup permainan dan kembali ke dashboard');
    closeBtn.className = 'game-close';
    modal.appendChild(closeBtn);

    const pauseBtn = document.createElement('button');
    pauseBtn.type = 'button';
    pauseBtn.className = 'game-pause';
    pauseBtn.textContent = 'Jeda';
    pauseBtn.setAttribute('aria-label', 'Jeda permainan');
    modal.appendChild(pauseBtn);

    const ctx = canvas.getContext('2d');
    let frames = 0, reqId;
    const state = { getReady: 0, game: 1, over: 2 };
    let currentState = state.getReady;
    let bird = { x: 60, y: 150, w: 34, h: 24, gravity: 0.25, jump: 5.5, speed: 0, rotation: 0 };
    let pipes = { position: [], w: 50, h: 400, dx: 2.5, gap: 130 };
    let score = { value: 0, best: 0 };
    let clouds = [{x: 100, y: 100}, {x: 300, y: 150}, {x: 450, y: 80}];
    let paused = false;

    function drawBird() {
        ctx.save(); ctx.translate(bird.x, bird.y);
        if(currentState === state.game || currentState === state.over) { bird.rotation = Math.min(Math.PI / 4, Math.max(-Math.PI / 4, (bird.speed * 0.1))); } 
        else { bird.rotation = 0; bird.y = 150 + Math.sin(frames * 0.1) * 5; }
        ctx.rotate(bird.rotation);
        
        ctx.fillStyle = '#f1c40f'; ctx.beginPath(); ctx.ellipse(0, 0, 17, 12, 0, 0, Math.PI * 2); ctx.fill(); ctx.lineWidth = 2; ctx.strokeStyle = '#000'; ctx.stroke();
        let wingY = (currentState === state.game && frames % 10 < 5) ? -5 : 0;
        ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.ellipse(-5, wingY, 8, 5, 0, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#e67e22'; ctx.beginPath(); ctx.moveTo(10, 0); ctx.lineTo(22, 4); ctx.lineTo(10, 8); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(8, -4, 5, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#000'; ctx.beginPath(); ctx.arc(10, -4, 2, 0, Math.PI * 2); ctx.fill();
        ctx.restore();
    }

    function drawPipes() {
        for (let i = 0; i < pipes.position.length; i++) {
            let p = pipes.position[i]; let bottomY = p.y + pipes.h + pipes.gap;
            ctx.fillStyle = '#73bf2e'; ctx.lineWidth = 2; ctx.strokeStyle = '#543847';
            const drawSinglePipe = (x, y, h, isTop) => {
                ctx.fillRect(x, y, pipes.w, h); ctx.strokeRect(x, y, pipes.w, h);
                ctx.fillStyle = '#9de659'; ctx.fillRect(x + 5, y, 5, h); ctx.fillStyle = '#73bf2e';
                let capY = isTop ? y + h - 20 : y;
                ctx.fillRect(x - 3, capY, pipes.w + 6, 20); ctx.strokeRect(x - 3, capY, pipes.w + 6, 20);
            };
            drawSinglePipe(p.x, p.y, pipes.h, true); drawSinglePipe(p.x, bottomY, canvas.height - bottomY, false);
        }
    }

    function drawBackground() {
        let grd = ctx.createLinearGradient(0, 0, 0, canvas.height); grd.addColorStop(0, "#4ec0ca"); grd.addColorStop(1, "#ccebf2");
        ctx.fillStyle = grd; ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.7)';
        clouds.forEach((c) => {
            ctx.beginPath(); ctx.arc(c.x, c.y, 20, 0, Math.PI * 2); ctx.arc(c.x + 15, c.y - 10, 25, 0, Math.PI * 2); ctx.arc(c.x + 30, c.y, 20, 0, Math.PI * 2); ctx.fill();
            if(currentState === state.game) c.x -= 0.5; if(c.x + 50 < 0) c.x = canvas.width + Math.random() * 50;
        });
    }

    function update() {
        if (currentState !== state.game) {
            if(currentState === state.over) { bird.speed += bird.gravity; bird.y += bird.speed; if(bird.y >= canvas.height - 20) bird.y = canvas.height - 20; } return;
        }
        bird.speed += bird.gravity; bird.y += bird.speed;
        if (bird.y + 12 >= canvas.height || bird.y - 12 <= 0) { playSound('hit'); currentState = state.over; }
        if (frames % 100 === 0) { pipes.position.push({ x: canvas.width, y: Math.random() * -200 - 150 }); }
        for (let i = 0; i < pipes.position.length; i++) {
            let p = pipes.position[i]; let bottomY = p.y + pipes.h + pipes.gap;
            let hitX = bird.x + 12 > p.x && bird.x - 12 < p.x + pipes.w;
            let hitTop = bird.y - 12 < p.y + pipes.h; let hitBottom = bird.y + 12 > bottomY;
            if (hitX && (hitTop || hitBottom)) { playSound('hit'); currentState = state.over; }
            p.x -= pipes.dx;
            if (p.x + pipes.w === bird.x - 10) { score.value += 1; score.best = Math.max(score.value, score.best); playSound('score'); }
            if (p.x + pipes.w <= 0) { pipes.position.shift(); i--; }
        }
    }

    function draw() {
        drawBackground(); drawPipes(); drawBird();
        ctx.fillStyle = "#FFF"; ctx.strokeStyle = "#000"; ctx.lineWidth = 4; ctx.textAlign = "center";
        if (paused) {
            ctx.fillStyle = 'rgba(15, 23, 42, .68)';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#fff';
            ctx.font = '800 32px system-ui, sans-serif';
            ctx.fillText('DIJEDA', canvas.width / 2, canvas.height / 2);
            return;
        }
        if (currentState === state.getReady) {
            ctx.font = "900 35px 'Impact', sans-serif"; ctx.strokeText("GET READY", canvas.width/2, 180); ctx.fillText("GET READY", canvas.width/2, 180);
            ctx.font = "bold 20px Arial"; ctx.lineWidth = 3; ctx.strokeText("Klik / Spasi Terbang", canvas.width/2, 230); ctx.fillText("Klik / Spasi Terbang", canvas.width/2, 230);
        } else if (currentState === state.over) {
            ctx.font = "900 40px 'Impact', sans-serif"; ctx.strokeText("GAME OVER", canvas.width/2, 180); ctx.fillText("GAME OVER", canvas.width/2, 180);
            ctx.fillStyle = '#ded895'; ctx.fillRect(canvas.width/2 - 70, 220, 140, 80); ctx.strokeRect(canvas.width/2 - 70, 220, 140, 80);
            ctx.fillStyle = '#000'; ctx.font = "bold 18px Arial"; ctx.fillText("SKOR: " + score.value, canvas.width/2, 250); ctx.fillText("BEST: " + score.best, canvas.width/2, 280);
            ctx.fillStyle = '#FFF'; ctx.strokeText("Klik untuk Coba Lagi", canvas.width/2, 340); ctx.fillText("Klik untuk Coba Lagi", canvas.width/2, 340);
        } else { ctx.font = "900 50px 'Impact', sans-serif"; ctx.strokeText(score.value, canvas.width/2, 70); ctx.fillText(score.value, canvas.width/2, 70); }
    }

    function loop() {
        if (paused || activeGame && activeGame !== 'flappy') return;
        update();
        draw();
        frames++;
        if (currentState === state.over) {
            pauseBtn.disabled = true;
            if (bird.y >= canvas.height - 20) return;
        }
        reqId = requestAnimationFrame(loop);
    }
    function flap() {
        if (currentState === state.getReady || currentState === state.game) { currentState = state.game; playSound('flap'); bird.speed = -bird.jump; } 
        else if (currentState === state.over && bird.y >= canvas.height - 20) { pipes.position = []; score.value = 0; bird.speed = 0; bird.y = 150; bird.rotation = 0; currentState = state.getReady; }
        if (currentState === state.getReady) pauseBtn.disabled = false;
    }

    let activeGame = null;
    let activeCleanup = null;
    let activeMove = null;
    let activeReset = null;
    let activePause = null;
    let previousBodyOverflow = '';

    function stopActiveGame() {
        if (typeof activeCleanup === 'function') activeCleanup();
        activeCleanup = null;
        activeMove = null;
        activeReset = null;
        activePause = null;
        activeGame = null;
        paused = false;
        pauseBtn.style.display = 'none';
        pauseBtn.textContent = 'Jeda';
        pauseBtn.setAttribute('aria-label', 'Jeda permainan');
        if (reqId) cancelAnimationFrame(reqId);
        reqId = null;
        pipes.position = [];
        score.value = 0;
        bird.y = 150;
        bird.speed = 0;
        canvas.width = 340;
        canvas.height = 500;
    }

    function showChooser() {
        stopActiveGame();
        modal.setAttribute('aria-labelledby', 'gameDialogTitle');
        chooser.style.display = 'grid';
        canvas.style.display = 'none';
        gamePanel.style.display = 'none';
        pauseBtn.style.display = 'none';
        chooser.querySelector('[data-game]')?.focus();
    }

    function gameShell(title, instructions, content) {
        gamePanel.innerHTML = `
            <h2 id="activeGameTitle">${title}</h2>
            <p>${instructions}</p>
            ${content}
            <div class="game-actions"><button class="game-action" type="button" data-back>Ganti permainan</button></div>`;
    }

    function gamePad() {
        return `<div class="game-pad" aria-label="Kontrol arah">
            <button type="button" data-dir="up" aria-label="Atas">↑</button>
            <button type="button" data-dir="left" aria-label="Kiri">←</button>
            <button type="button" data-dir="down" aria-label="Bawah">↓</button>
            <button type="button" data-dir="right" aria-label="Kanan">→</button>
        </div>`;
    }

    function start2048() {
        let board = Array(16).fill(0);
        let points = 0;
        let ended = false;
        gameShell('2048', 'Geser dengan tombol panah, WASD, atau kontrol layar.', `
            <p id="2048-score">Skor: 0</p>
            <div class="game-2048-board" id="2048-board" role="grid" aria-label="Papan 2048"></div>
            ${gamePad()}
            <div class="game-actions"><button class="game-action" type="button" data-reset>Mulai ulang</button></div>
            <p id="2048-status" role="status" aria-live="polite"></p>`);
        const grid = gamePanel.querySelector('[id="2048-board"]');
        const scoreLabel = gamePanel.querySelector('[id="2048-score"]');
        const status = gamePanel.querySelector('[id="2048-status"]');

        function addTile() {
            const empty = board.map((value, index) => value === 0 ? index : -1).filter(index => index >= 0);
            if (!empty.length) return;
            board[empty[Math.floor(Math.random() * empty.length)]] = Math.random() < 0.9 ? 2 : 4;
        }

        function render() {
            grid.innerHTML = board.map((value, index) => `<div class="game-2048-cell" role="gridcell" data-value="${value}" aria-label="Sel ${index + 1}: ${value || 'kosong'}">${value || ''}</div>`).join('');
            scoreLabel.textContent = `Skor: ${points}`;
        }

        function reset() {
            board = Array(16).fill(0);
            points = 0;
            ended = false;
            status.textContent = '';
            addTile();
            addTile();
            render();
        }

        function canMove() {
            return board.some(value => value === 0) || board.some((value, index) => value && (
                index % 4 < 3 && value === board[index + 1] ||
                index < 12 && value === board[index + 4]
            ));
        }

        function move(direction) {
            if (ended) return;
            const before = board.join(',');
            const next = board.slice();
            const lines = [];
            for (let i = 0; i < 4; i++) {
                const line = [];
                for (let j = 0; j < 4; j++) {
                    if (direction === 'left' || direction === 'right') line.push(i * 4 + j);
                    else line.push(j * 4 + i);
                }
                if (direction === 'right' || direction === 'down') line.reverse();
                lines.push(line);
            }
            lines.forEach(line => {
                const values = line.map(index => next[index]).filter(Boolean);
                for (let i = 0; i < values.length - 1; i++) {
                    if (values[i] === values[i + 1]) {
                        values[i] *= 2;
                        points += values[i];
                        values.splice(i + 1, 1);
                    }
                }
                while (values.length < 4) values.push(0);
                line.forEach((index, i) => { next[index] = values[i]; });
            });
            board = next;
            if (before === board.join(',')) return;
            addTile();
            render();
            if (board.includes(2048)) status.textContent = 'Kamu mencapai 2048!';
            if (!canMove()) {
                ended = true;
                status.textContent = 'Tidak ada langkah lagi. Mulai ulang untuk mencoba lagi.';
            }
        }

        activeMove = move;
        activeReset = reset;
        reset();
    }

    function startSnake() {
        canvas.width = 320;
        canvas.height = 320;
        canvas.className = 'game-snake-canvas';
        gameShell('Snake', 'Gunakan panah, WASD, tombol arah, atau geser papan.', `
            <p id="snake-score" role="status">Skor: 0</p>
            <canvas class="game-snake-canvas" id="snake-board" width="320" height="320" aria-label="Papan permainan Snake"></canvas>
            ${gamePad()}
            <div class="game-actions"><button class="game-action" type="button" data-pause>Jeda</button><button class="game-action" type="button" data-reset>Mulai ulang</button></div>`);
        const boardCanvas = gamePanel.querySelector('#snake-board');
        const boardCtx = boardCanvas.getContext('2d');
        const scoreLabel = gamePanel.querySelector('#snake-score');
        let snake, food, direction, nextDirection, points, timer, over, pausedSnake;
        const size = 20;

        function placeFood() {
            do {
                food = { x: Math.floor(Math.random() * 16), y: Math.floor(Math.random() * 16) };
            } while (snake.some(part => part.x === food.x && part.y === food.y));
        }

        function draw() {
            boardCtx.fillStyle = '#102a3a';
            boardCtx.fillRect(0, 0, boardCanvas.width, boardCanvas.height);
            boardCtx.fillStyle = '#ef7852';
            boardCtx.fillRect(food.x * size + 3, food.y * size + 3, size - 6, size - 6);
            snake.forEach((part, index) => {
                boardCtx.fillStyle = index ? '#25c99a' : '#93f2cf';
                boardCtx.fillRect(part.x * size + 2, part.y * size + 2, size - 4, size - 4);
            });
        }

        function tick() {
            if (over) return;
            direction = nextDirection;
            const head = { x: snake[0].x + direction.x, y: snake[0].y + direction.y };
            const eats = head.x === food.x && head.y === food.y;
            if (head.x < 0 || head.x >= 16 || head.y < 0 || head.y >= 16 ||
                snake.slice(0, eats ? undefined : -1).some(part => part.x === head.x && part.y === head.y)) {
                over = true;
                clearInterval(timer);
                scoreLabel.textContent = `Game over: skor ${points}`;
                return;
            }
            snake.unshift(head);
            if (eats) {
                points++;
                scoreLabel.textContent = `Skor: ${points}`;
                placeFood();
            } else {
                snake.pop();
            }
            draw();
        }

        function setDirection(name) {
            if (pausedSnake || over) return;
            const next = { up: { x: 0, y: -1 }, down: { x: 0, y: 1 }, left: { x: -1, y: 0 }, right: { x: 1, y: 0 } }[name];
            if (next && (next.x !== -direction.x || next.y !== -direction.y)) nextDirection = next;
        }

        function reset() {
            clearInterval(timer);
            snake = [{ x: 7, y: 8 }, { x: 6, y: 8 }, { x: 5, y: 8 }];
            direction = { x: 1, y: 0 };
            nextDirection = direction;
            points = 0;
            over = false;
            pausedSnake = false;
            scoreLabel.textContent = 'Skor: 0';
            placeFood();
            draw();
            updatePauseButton();
            timer = setInterval(tick, 145);
        }

        function updatePauseButton() {
            const button = gamePanel.querySelector('[data-pause]');
            if (!button) return;
            button.disabled = over;
            button.textContent = pausedSnake ? 'Lanjutkan' : 'Jeda';
            button.setAttribute('aria-label', pausedSnake ? 'Lanjutkan Snake' : 'Jeda Snake');
        }

        function togglePause() {
            if (over) return;
            pausedSnake = !pausedSnake;
            if (pausedSnake) clearInterval(timer);
            else timer = setInterval(tick, 145);
            updatePauseButton();
        }

        activeMove = setDirection;
        activeReset = reset;
        activePause = togglePause;
        activeCleanup = () => clearInterval(timer);
        let touchStart = null;
        boardCanvas.addEventListener('pointerdown', event => { touchStart = { x: event.clientX, y: event.clientY }; });
        boardCanvas.addEventListener('pointerup', event => {
            if (!touchStart) return;
            const dx = event.clientX - touchStart.x;
            const dy = event.clientY - touchStart.y;
            if (Math.max(Math.abs(dx), Math.abs(dy)) > 18) setDirection(Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? 'right' : 'left') : (dy > 0 ? 'down' : 'up'));
            touchStart = null;
        });
        reset();
    }

    function startSlidingPuzzle() {
        let tiles = [];
        let moves = 0;
        gameShell('Sliding Puzzle', 'Geser angka yang bersebelahan dengan ruang kosong; susun 1 sampai 15.', `
            <p id="sliding-status" role="status" aria-live="polite">Langkah: 0</p>
            <div class="game-slide-board" id="sliding-board" aria-label="Papan Sliding Puzzle"></div>
            ${gamePad()}
            <div class="game-actions"><button class="game-action" type="button" data-reset>Acak ulang</button></div>`);
        const grid = gamePanel.querySelector('#sliding-board');
        const status = gamePanel.querySelector('#sliding-status');

        function solved() {
            return tiles.every((value, index) => value === (index === 15 ? 0 : index + 1));
        }

        function render() {
            grid.innerHTML = tiles.map((value, index) => `<button class="game-slide-tile" type="button" data-tile="${index}" ${value ? `aria-label="Pindahkan ubin ${value}"` : 'disabled aria-label="Ruang kosong"'}>${value || ''}</button>`).join('');
            status.textContent = solved() && moves ? `Selesai dalam ${moves} langkah!` : `Langkah: ${moves}`;
        }

        function moveTile(index) {
            const blank = tiles.indexOf(0);
            const adjacent = Math.abs(Math.floor(index / 4) - Math.floor(blank / 4)) + Math.abs(index % 4 - blank % 4) === 1;
            if (!adjacent || solved()) return;
            [tiles[index], tiles[blank]] = [tiles[blank], tiles[index]];
            moves++;
            render();
        }

        function moveBlank(direction) {
            const blank = tiles.indexOf(0);
            const target = { up: blank + 4, down: blank - 4, left: blank + 1, right: blank - 1 }[direction];
            if (target < 0 || target > 15 || (direction === 'left' && blank % 4 === 0) || (direction === 'right' && blank % 4 === 3)) return;
            moveTile(target);
        }

        function reset() {
            tiles = Array.from({ length: 16 }, (_, index) => index === 15 ? 0 : index + 1);
            let previous = -1;
            for (let step = 0; step < 120; step++) {
                const blank = tiles.indexOf(0);
                const choices = [blank - 4, blank + 4, blank - 1, blank + 1].filter(index =>
                    index >= 0 && index < 16 &&
                    !(index === blank - 1 && blank % 4 === 0) &&
                    !(index === blank + 1 && blank % 4 === 3) &&
                    index !== previous
                );
                const choice = choices[Math.floor(Math.random() * choices.length)];
                [tiles[blank], tiles[choice]] = [tiles[choice], tiles[blank]];
                previous = blank;
            }
            moves = 0;
            render();
        }

        grid.addEventListener('click', event => {
            const tile = event.target.closest('[data-tile]');
            if (tile) moveTile(Number(tile.dataset.tile));
        });
        activeMove = moveBlank;
        activeReset = reset;
        reset();
    }

    function launchGame(name) {
        stopActiveGame();
        chooser.style.display = 'none';
        canvas.style.display = name === 'flappy' ? 'block' : 'none';
        gamePanel.style.display = name === 'flappy' ? 'none' : 'block';
        activeGame = name;
        paused = false;
        if (name !== 'flappy') modal.setAttribute('aria-labelledby', 'activeGameTitle');
        if (name === 'flappy') {
            canvas.className = '';
            canvas.tabIndex = 0;
            pauseBtn.style.display = 'block';
            pauseBtn.textContent = 'Jeda';
            pauseBtn.setAttribute('aria-label', 'Jeda Flappy Bird');
            currentState = state.getReady;
            frames = 0;
            loop();
            canvas.focus();
            if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
            return;
        }
        if (name === '2048') start2048();
        if (name === 'snake') startSnake();
        if (name === 'sliding') startSlidingPuzzle();
        gamePanel.tabIndex = -1;
        gamePanel.querySelector('button')?.focus();
    }

    chooser.addEventListener('click', event => {
        const choice = event.target.closest('[data-game]');
        if (choice) launchGame(choice.dataset.game);
    });

    gamePanel.addEventListener('click', event => {
        if (event.target.closest('[data-back]')) {
            showChooser();
            return;
        }
        const direction = event.target.closest('[data-dir]');
        if (direction && activeMove) activeMove(direction.dataset.dir);
        if (event.target.closest('[data-reset]') && activeReset) activeReset();
        if (event.target.closest('[data-pause]') && activePause) activePause();
    });

    modal.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const focusable = [...modal.querySelectorAll('button:not(:disabled), canvas[tabindex]')]
            .filter(element => element.getClientRects().length > 0);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    });

    window.addEventListener('keydown', event => {
        if (modal.style.display !== 'flex') return;
        if (event.key === 'Escape') {
            closeBtn.click();
            return;
        }
        if (activeGame === 'flappy' && event.code === 'Space') {
            event.preventDefault();
            flap();
            return;
        }
        const directions = {
            ArrowUp: 'up', w: 'up', W: 'up',
            ArrowDown: 'down', s: 'down', S: 'down',
            ArrowLeft: 'left', a: 'left', A: 'left',
            ArrowRight: 'right', d: 'right', D: 'right'
        };
        const direction = directions[event.key];
        if (direction && activeMove) {
            event.preventDefault();
            activeMove(direction);
        }
    });

    canvas.addEventListener('click', flap);
    pauseBtn.addEventListener('click', () => {
        if (activeGame !== 'flappy' || currentState === state.over) return;
        paused = !paused;
        pauseBtn.textContent = paused ? 'Lanjutkan' : 'Jeda';
        pauseBtn.setAttribute('aria-label', paused ? 'Lanjutkan Flappy Bird' : 'Jeda Flappy Bird');
        if (paused) {
            if (reqId) cancelAnimationFrame(reqId);
            reqId = null;
            draw();
        } else {
            loop();
        }
    });
    btn.addEventListener('click', () => {
        previousBodyOverflow = document.body.style.overflow;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        btn.setAttribute('aria-expanded', 'true');
        showChooser();
    });
    closeBtn.addEventListener('click', () => {
        stopActiveGame();
        modal.style.display = 'none';
        document.body.style.overflow = previousBodyOverflow;
        btn.setAttribute('aria-expanded', 'false');
        btn.focus();
    });
})();
</script>