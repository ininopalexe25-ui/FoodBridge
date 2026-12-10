/* ============================================================
   JalurPangan — Winter Snowfall Ambient Layer
   Zero-dependency 3-layer canvas snowfall with subtle pointer breeze,
   automatic pause on hidden tab, prefers-reduced-motion compliance,
   and a quiet toggle pill saved in localStorage.
   ============================================================ */
(function () {
    'use strict';

    var STORAGE_KEY = 'jp_winter_snow';
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var saved = null;
    try {
        saved = window.localStorage.getItem(STORAGE_KEY);
    } catch (e) {
        saved = null;
    }

    var active = saved !== null ? saved === 'on' : !reducedMotion;

    var canvas = document.createElement('canvas');
    canvas.id = 'jp-winter-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);

    var ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    var width = 0;
    var height = 0;
    var dpr = 1;
    var flakes = [];
    var rafId = 0;
    var lastTime = 0;
    var breezeTarget = 0;
    var breezeCurrent = 0;

    // Pre-render 1 soft crystal sprite (glacial rim + snow-white core) for fast 60fps drawImage
    var spriteSize = 32;
    var sprite = document.createElement('canvas');
    sprite.width = spriteSize;
    sprite.height = spriteSize;
    var sctx = sprite.getContext('2d');
    if (sctx) {
        var half = spriteSize / 2;
        var g = sctx.createRadialGradient(half, half, 1.5, half, half, half);
        g.addColorStop(0, 'rgba(255, 255, 255, 0.98)');
        g.addColorStop(0.38, 'rgba(235, 246, 255, 0.85)');
        g.addColorStop(0.68, 'rgba(148, 194, 232, 0.34)');
        g.addColorStop(1, 'rgba(148, 194, 232, 0)');
        sctx.fillStyle = g;
        sctx.beginPath();
        sctx.arc(half, half, half, 0, Math.PI * 2);
        sctx.fill();
    }

    function createFlake(randomY) {
        // 3 depth layers: 0 = far mist, 1 = mid crystal, 2 = near soft bokeh
        var layer = Math.random();
        var depth = layer < 0.5 ? 0 : (layer < 0.85 ? 1 : 2);
        var radius = depth === 0
            ? 2.2 + Math.random() * 1.6
            : (depth === 1 ? 3.8 + Math.random() * 2.4 : 6.0 + Math.random() * 3.4);

        return {
            x: Math.random() * width,
            y: randomY ? Math.random() * height : -14 - Math.random() * 44,
            r: radius,
            depth: depth,
            vy: depth === 0
                ? 15 + Math.random() * 14
                : (depth === 1 ? 27 + Math.random() * 20 : 40 + Math.random() * 24),
            swayAmp: 8 + Math.random() * (depth === 2 ? 22 : 14),
            swaySpeed: 0.45 + Math.random() * 0.75,
            phase: Math.random() * Math.PI * 2,
            alpha: depth === 0
                ? 0.45 + Math.random() * 0.25
                : (depth === 1 ? 0.68 + Math.random() * 0.25 : 0.78 + Math.random() * 0.2)
        };
    }

    function resize() {
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        var targetCount = width < 640 ? 44 : (width < 1100 ? 72 : 100);
        while (flakes.length < targetCount) {
            flakes.push(createFlake(true));
        }
        if (flakes.length > targetCount) {
            flakes.length = targetCount;
        }
    }

    function drawFlake(f) {
        var size = f.r * 2;
        ctx.globalAlpha = f.alpha;
        ctx.drawImage(sprite, f.x - f.r, f.y - f.r, size, size);
    }

    function tick(now) {
        if (!active || document.hidden) {
            rafId = 0;
            return;
        }

        if (!lastTime) {
            lastTime = now;
        }
        var dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;

        breezeCurrent += (breezeTarget - breezeCurrent) * Math.min(1, dt * 2.5);
        ctx.clearRect(0, 0, width, height);

        var t = now / 1000;
        for (var i = 0; i < flakes.length; i++) {
            var f = flakes[i];
            var windFactor = f.depth === 0 ? 0.45 : (f.depth === 1 ? 0.85 : 1.25);
            f.y += f.vy * dt;
            f.x += (Math.sin(t * f.swaySpeed + f.phase) * f.swayAmp + breezeCurrent * 28 * windFactor) * dt;

            if (f.y > height + 16) {
                flakes[i] = createFlake(false);
            } else if (f.x > width + 20) {
                f.x = -16;
            } else if (f.x < -20) {
                f.x = width + 16;
            }

            drawFlake(f);
        }

        rafId = window.requestAnimationFrame(tick);
    }

    function start() {
        canvas.style.opacity = '1';
        lastTime = 0;
        if (!rafId) {
            rafId = window.requestAnimationFrame(tick);
        }
    }

    function stop() {
        if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = 0;
        }
        canvas.style.opacity = '0';
        ctx.clearRect(0, 0, width, height);
    }

    // Quiet toggle pill in bottom-right corner (motion.md pause control)
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'winter-toggle';
    btn.setAttribute('aria-label', 'Aktifkan atau jeda efek salju');

    function syncButton() {
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.innerHTML =
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                '<path d="M12 2v20M4.93 4.93l14.14 14.14M2 12h20M4.93 19.07L19.07 4.93"/>' +
            '</svg>' +
            '<span>' + (active ? 'Salju: Aktif' : 'Salju: Jeda') + '</span>';
    }

    btn.addEventListener('click', function () {
        active = !active;
        try {
            window.localStorage.setItem(STORAGE_KEY, active ? 'on' : 'off');
        } catch (e) {
            // ignore storage errors
        }
        syncButton();
        if (active) {
            start();
        } else {
            stop();
        }
    });

    document.body.appendChild(btn);

    window.addEventListener('resize', resize, { passive: true });
    window.addEventListener('mousemove', function (ev) {
        if (width > 0) {
            breezeTarget = (ev.clientX / width - 0.5) * 1.4;
        }
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            if (rafId) {
                window.cancelAnimationFrame(rafId);
                rafId = 0;
            }
        } else if (active) {
            start();
        }
    });

    resize();
    syncButton();
    if (active) {
        start();
    } else {
        stop();
    }
})();
