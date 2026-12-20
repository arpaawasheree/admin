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
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(243, 156, 18, 0.7); }
            70% { transform: scale(1.05); box-shadow: 0 0 0 15px rgba(243, 156, 18, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(243, 156, 18, 0); }
        }
        .flappy-fab { transition: transform 0.2s ease; }
        .flappy-fab:hover { transform: scale(1.08); }
        .flappy-fab:focus-visible, .flappy-close:focus-visible, .flappy-canvas:focus-visible { outline: 3px solid #fde047; outline-offset: 3px; }
        .flappy-close:hover { background-color: #dc2626 !important; }
        @media (prefers-reduced-motion: reduce) {
            .flappy-fab { animation: none !important; }
            .flappy-fab:hover { transform: none; }
        }
    `;
    document.head.appendChild(style);

    const AudioContext = window.AudioContext || window.webkitAudioContext;
    let audioCtx = new AudioContext();

    function playSound(type) {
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
    btn.type = 'button';
    btn.innerHTML = '🎮';
    btn.className = 'flappy-btn-hover flappy-fab';
    btn.setAttribute('aria-label', 'Buka permainan Flappy Bird');
    Object.assign(btn.style, {
        position: 'fixed', bottom: '25px', right: '25px', width: '65px', height: '65px',
        borderRadius: '18px', backgroundColor: '#025beb', color: 'white', display: 'flex',
        justifyContent: 'center', alignItems: 'center', fontSize: '30px', cursor: 'pointer',
        border: '2px solid rgba(255,255,255,.55)', zIndex: '2147483646',
        animation: 'flappyPulse 2.4s ease-out 3'
    });
    document.body.appendChild(btn);

    const modal = document.createElement('div');
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Permainan Flappy Bird');
    Object.assign(modal.style, {
        position: 'fixed', top: '0', left: '0', width: '100vw', height: '100vh',
        backgroundColor: 'rgba(15, 23, 42, 0.86)', zIndex: '2147483647', display: 'none',
        justifyContent: 'center', alignItems: 'center', flexDirection: 'column'
    });
    document.body.appendChild(modal);

    const canvas = document.createElement('canvas');
    canvas.width = 340; canvas.height = 500;
    canvas.className = 'flappy-canvas';
    canvas.tabIndex = 0;
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', 'Layar permainan Flappy Bird. Tekan Spasi atau klik untuk terbang.');
    Object.assign(canvas.style, { backgroundColor: '#70c5ce', border: '5px solid #fff', borderRadius: '16px', boxShadow: '0 10px 30px rgba(0,0,0,0.5)' });
    modal.appendChild(canvas);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'flappy-close';
    closeBtn.innerText = 'Kembali ke Web';
    Object.assign(closeBtn.style, {
        marginTop: '20px', padding: '0 24px', minHeight: '44px', cursor: 'pointer', backgroundColor: '#ef4444',
        color: 'white', border: 'none', borderRadius: '14px', fontSize: '16px', fontWeight: 'bold',
        boxShadow: '0 4px 6px rgba(0,0,0,0.3)', transition: 'background 0.2s'
    });
    modal.appendChild(closeBtn);

    const ctx = canvas.getContext('2d');
    let frames = 0, reqId;
    const state = { getReady: 0, game: 1, over: 2 };
    let currentState = state.getReady;
    let bird = { x: 60, y: 150, w: 34, h: 24, gravity: 0.25, jump: 5.5, speed: 0, rotation: 0 };
    let pipes = { position: [], w: 50, h: 400, dx: 2.5, gap: 130 };
    let score = { value: 0, best: 0 };
    let clouds = [{x: 100, y: 100}, {x: 300, y: 150}, {x: 450, y: 80}];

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

    function loop() { update(); draw(); frames++; reqId = requestAnimationFrame(loop); }
    function flap() {
        if (currentState === state.getReady || currentState === state.game) { currentState = state.game; playSound('flap'); bird.speed = -bird.jump; }
        else if (currentState === state.over && bird.y >= canvas.height - 20) { pipes.position = []; score.value = 0; bird.speed = 0; bird.y = 150; bird.rotation = 0; currentState = state.getReady; }
    }

    function openGame() {
        modal.style.display = 'flex'; document.body.style.overflow = 'hidden';
        if (!reqId) { currentState = state.getReady; loop(); }
        if (audioCtx.state === 'suspended') audioCtx.resume();
        canvas.focus();
    }
    function closeGame() {
        modal.style.display = 'none'; document.body.style.overflow = 'auto';
        cancelAnimationFrame(reqId); reqId = null; pipes.position = []; score.value = 0; bird.y = 150; bird.speed = 0;
        btn.focus();
    }

    canvas.addEventListener('click', flap);
    btn.addEventListener('click', openGame);
    closeBtn.addEventListener('click', closeGame);
    window.addEventListener('keydown', (e) => {
        if (modal.style.display !== 'flex') return;
        if (e.code === 'Space') { e.preventDefault(); flap(); return; }
        if (e.key === 'Escape') { e.preventDefault(); closeGame(); return; }
        if (e.key === 'Tab') {
            const focusables = [canvas, closeBtn];
            const index = focusables.indexOf(document.activeElement);
            e.preventDefault();
            const next = e.shiftKey ? (index <= 0 ? focusables.length - 1 : index - 1) : (index < 0 || index >= focusables.length - 1 ? 0 : index + 1);
            focusables[next].focus();
        }
    });
})();
</script>
