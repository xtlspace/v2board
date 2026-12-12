import {
    geoOrthographic,
    geoPath,
    geoGraticule10,
    geoDistance,
} from '../vendor/d3-geo.js';

const TAU = Math.PI * 2;
const HALF = Math.PI / 2;
const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const PALETTE = {
    ring: '#fffdf8',
    ink: '#4a2c1a',
    ocean: ['#b8f3ff', '#4fc0ef', '#1879c6'],
    land: '#a8e276',
    coast: '#ffe49c',
    border: 'rgba(58, 96, 36, .42)',
    grat: 'rgba(255, 255, 255, .3)',
    shade: 'rgba(8, 36, 92, .3)',
    label: '#fffaf0',
    labelText: '#4a2c1a',
};

let worldPromise = null;
function loadWorld() {
    if (!worldPromise) {
        worldPromise = fetch(new URL('../data/world-110m.json?v=2', import.meta.url), { cache: 'force-cache' })
            .then(response => (response.ok ? response.json() : null))
            .catch(() => null);
    }
    return worldPromise;
}

function hash(value) {
    let result = 0;
    const text = String(value || '');
    for (let i = 0; i < text.length; i += 1) result = (result * 31 + text.charCodeAt(i)) | 0;
    return (result % 1000) / 159;
}

function roundRect(ctx, x, y, width, height, radius) {
    const r = Math.min(radius, width / 2, height / 2);
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + width, y, x + width, y + height, r);
    ctx.arcTo(x + width, y + height, x, y + height, r);
    ctx.arcTo(x, y + height, x, y, r);
    ctx.arcTo(x, y, x + width, y, r);
    ctx.closePath();
}

function intersects(a, b) {
    return a.x < b.x + b.w && a.x + a.w > b.x && a.y < b.y + b.h && a.y + a.h > b.y;
}

function drawPin(ctx, x, y, fill, dot, size) {
    const r = 8.5 * size;
    const hy = y - 19 * size;
    ctx.beginPath();
    ctx.moveTo(x, y);
    ctx.bezierCurveTo(x - 2 * size, y - 6 * size, x - r, hy + 7 * size, x - r, hy);
    ctx.arc(x, hy, r, Math.PI, 0);
    ctx.bezierCurveTo(x + r, hy + 7 * size, x + 2 * size, y - 6 * size, x, y);
    ctx.closePath();
    ctx.fillStyle = fill;
    ctx.fill();
    ctx.lineWidth = 2.2;
    ctx.strokeStyle = PALETTE.ink;
    ctx.stroke();

    ctx.beginPath();
    ctx.arc(x, hy, 3.8 * size, 0, TAU);
    ctx.fillStyle = dot;
    ctx.fill();
    ctx.lineWidth = 1.6;
    ctx.strokeStyle = '#ffffff';
    ctx.stroke();

    ctx.beginPath();
    ctx.ellipse(x - r * 0.45, hy - r * 0.45, r * 0.28, r * 0.16, -0.7, 0, TAU);
    ctx.fillStyle = 'rgba(255,255,255,.75)';
    ctx.fill();
}

export function mountGlobe(container, locations = [], options = {}) {
    if (!container) return null;
    const points = (locations || [])
        .map(item => ({
            ...item,
            lat: Number(item.lat),
            lng: Number(item.lng),
            count: Number(item.count || 1),
            nodes: Array.isArray(item.nodes) ? item.nodes : [],
        }))
        .filter(item => Number.isFinite(item.lat) && Number.isFinite(item.lng));

    const canvas = document.createElement('canvas');
    canvas.className = 'globe-canvas';
    canvas.setAttribute('aria-label', options.label || 'Node locations');
    const tip = document.createElement('div');
    tip.className = 'globe-tip';
    tip.style.display = 'none';
    container.replaceChildren(canvas, tip);

    const ctx = canvas.getContext('2d');
    if (!ctx) return null;

    let width = 0;
    let height = 0;
    let dpr = Math.min(2.5, window.devicePixelRatio || 1);
    let projection = null;
    let path = null;
    let land = null;
    let borders = null;
    let raf = null;
    let stopped = false;
    let lastTime = 0;
    let hovered = null;
    let dragging = false;
    let moved = false;
    let lastX = 0;
    let lastY = 0;
    let startX = 0;
    let startY = 0;
    let rotation = initialRotation(points);
    const rotationSpeed = reduceMotion ? 0 : Number(options.speed ?? 0.045);
    let screenPins = [];

    function initialRotation(list) {
        if (!list.length) return [-128, -24, 0];
        const primary = list.reduce((best, item) => (item.count > best.count ? item : best), list[0]);
        return [-primary.lng, Math.max(-60, Math.min(60, -primary.lat * 0.55)), 0];
    }

    function resize() {
        const rect = container.getBoundingClientRect();
        const size = Math.max(220, Math.floor(Math.min(rect.width || 420, rect.height || rect.width || 420)));
        width = size;
        height = size;
        dpr = Math.min(2.5, window.devicePixelRatio || 1);
        canvas.width = Math.round(size * dpr);
        canvas.height = Math.round(size * dpr);
        canvas.style.width = `${size}px`;
        canvas.style.height = `${size}px`;
        const radius = size / 2 - Math.max(24, size * 0.075);
        projection = geoOrthographic()
            .translate([size / 2, size / 2])
            .scale(radius)
            .clipAngle(90)
            .precision(0.5)
            .rotate(rotation);
        path = geoPath(projection, ctx);
    }

    function geometry() {
        return {
            cx: width / 2,
            cy: height / 2,
            r: width / 2 - Math.max(24, width * 0.075),
        };
    }

    function project(location) {
        return projection([location.lng, location.lat]);
    }

    function draw(timestamp) {
        if (stopped) return;
        if (!width) resize();
        const dt = lastTime ? Math.min(64, timestamp - lastTime) : 16;
        lastTime = timestamp;

        if (rotationSpeed && !dragging && !hovered && !document.hidden) {
            rotation = [rotation[0] + rotationSpeed * dt / 16, rotation[1], rotation[2]];
            projection.rotate(rotation);
        }

        const { cx, cy, r } = geometry();
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, width, height);
        const center = [-rotation[0], -rotation[1]];

        // 贴纸外圈
        ctx.beginPath();
        ctx.arc(cx, cy, r + 7, 0, TAU);
        ctx.fillStyle = PALETTE.ring;
        ctx.fill();
        ctx.lineWidth = 3;
        ctx.strokeStyle = PALETTE.ink;
        ctx.stroke();

        // 海洋
        const ocean = ctx.createRadialGradient(cx - r * 0.35, cy - r * 0.4, r * 0.05, cx, cy, r);
        ocean.addColorStop(0, PALETTE.ocean[0]);
        ocean.addColorStop(0.55, PALETTE.ocean[1]);
        ocean.addColorStop(1, PALETTE.ocean[2]);
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, TAU);
        ctx.fillStyle = ocean;
        ctx.fill();

        // 经纬线
        ctx.beginPath();
        path(geoGraticule10());
        ctx.lineWidth = 1;
        ctx.strokeStyle = PALETTE.grat;
        ctx.stroke();

        // 陆地：黄色海岸线 + 绿色填充 + 深色国界 + 深色外轮廓
        if (land) {
            ctx.save();
            ctx.beginPath();
            path(land);
            ctx.lineJoin = 'round';
            ctx.lineCap = 'round';
            ctx.lineWidth = Math.max(4, r * 0.032);
            ctx.strokeStyle = PALETTE.coast;
            ctx.stroke();

            ctx.beginPath();
            path(land);
            ctx.fillStyle = PALETTE.land;
            ctx.fill();

            if (borders) {
                ctx.beginPath();
                path(borders);
                ctx.lineWidth = 0.8;
                ctx.strokeStyle = PALETTE.border;
                ctx.stroke();
            }

            ctx.beginPath();
            path(land);
            ctx.lineWidth = 1.6;
            ctx.strokeStyle = PALETTE.ink;
            ctx.stroke();
            ctx.restore();
        }

        // 球面阴影与高光
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, TAU);
        ctx.clip();
        const shade = ctx.createRadialGradient(cx - r * 0.3, cy - r * 0.35, r * 0.55, cx, cy, r * 1.05);
        shade.addColorStop(0, 'rgba(0,0,0,0)');
        shade.addColorStop(1, PALETTE.shade);
        ctx.fillStyle = shade;
        ctx.fillRect(cx - r, cy - r, r * 2, r * 2);
        ctx.restore();

        // 球体描边
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, TAU);
        ctx.lineWidth = 3;
        ctx.strokeStyle = PALETTE.ink;
        ctx.stroke();

        const visiblePoints = [];
        points.forEach(point => {
            const distance = geoDistance([point.lng, point.lat], center);
            if (distance > HALF - 0.05) return;
            const pos = project(point);
            if (!pos) return;
            if (Math.hypot(pos[0] - cx, pos[1] - cy) > r - 2) return;
            visiblePoints.push({
                point,
                x: pos[0],
                y: pos[1],
                alpha: Math.min(1, (HALF - 0.05 - distance) / 0.25),
            });
        });

        screenPins = [];
        const labelRects = [];
        visiblePoints.sort((a, b) => b.point.count - a.point.count);
        const markerScale = visiblePoints.length > 18 ? 0.76 : visiblePoints.length > 10 ? 0.88 : 1;
        ctx.font = '600 10px "Fredoka", "PingFang SC", "Microsoft YaHei", sans-serif';
        visiblePoints.forEach(item => {
            drawMarker(item, timestamp, true, markerScale, labelRects);
        });

        if (hovered) {
            const stillVisible = visiblePoints.some(item => item.point.key === hovered.key);
            if (!stillVisible) {
                hovered = null;
                tip.style.display = 'none';
            }
        }
    }

    function drawMarker({ point, x, y, alpha }, timestamp, showLabels, densityScale = 1, labelRects = []) {
        const online = Boolean(point.online);
        const anyOn = online || (point.nodes || []).some(node => node.online);
        const isHovered = hovered && hovered.key === point.key;
        const scale = (isHovered ? 1.22 : 1) * densityScale;
        const bob = reduceMotion ? 0 : Math.sin(timestamp / 420 + hash(point.key || point.lng)) * 2;
        const baseY = y - bob;
        ctx.globalAlpha = alpha;

        if (anyOn && !reduceMotion) {
            for (let k = 0; k < 2; k += 1) {
                const phase = (timestamp / 1700 + k * 0.5) % 1;
                const radius = 6 + phase * 24;
                ctx.beginPath();
                ctx.ellipse(x, y, radius, radius * 0.55, 0, 0, TAU);
                ctx.lineWidth = 2.2;
                ctx.strokeStyle = online ? '#35dc95' : '#ffbe3a';
                ctx.globalAlpha = alpha * (1 - phase);
                ctx.stroke();
            }
            ctx.globalAlpha = alpha;
        }

        // 阴影
        ctx.beginPath();
        ctx.ellipse(x, y, 6, 2.6, 0, 0, TAU);
        ctx.fillStyle = 'rgba(0,0,0,.28)';
        ctx.fill();

        const statusDot = online ? '#35dc95' : anyOn ? '#ffbe3a' : '#9aa3b5';
        drawPin(ctx, x, baseY, '#ff4d5e', statusDot, scale);

        if (showLabels || isHovered) {
            const text = point.label || point.city || '';
            if (text) {
                const textWidth = ctx.measureText(text).width;
                const pillWidth = textWidth + 12;
                const pillHeight = 17;
                const labelOffset = 12;
                const candidates = [
                    [1, -16],
                    [1, -31],
                    [1, 3],
                    [1, 18],
                    [-1, -16],
                    [-1, 3],
                    [-1, -31],
                    [-1, 18],
                    [1, -46],
                    [-1, -46]
                ];
                let chosen = null;
                for (const [side, dy] of candidates) {
                    let lx = side > 0
                        ? x + labelOffset * scale
                        : x - labelOffset * scale - pillWidth;
                    let top = baseY + dy * scale - pillHeight / 2;
                    lx = Math.max(4, Math.min(width - pillWidth - 4, lx));
                    top = Math.max(4, Math.min(height - pillHeight - 4, top));
                    const rect = { x: lx - 2, y: top - 2, w: pillWidth + 4, h: pillHeight + 4 };
                    if (isHovered || !labelRects.some(item => intersects(item, rect))) {
                        chosen = { lx, top, rect };
                        break;
                    }
                }
                if (!chosen) {
                    let lx = Math.max(4, Math.min(width - pillWidth - 4, x + labelOffset * scale));
                    let top = Math.max(4, Math.min(height - pillHeight - 4, baseY - 16 * scale - pillHeight / 2));
                    chosen = { lx, top, rect: { x: lx - 2, y: top - 2, w: pillWidth + 4, h: pillHeight + 4 } };
                }
                if (chosen) {
                    roundRect(ctx, chosen.lx, chosen.top, pillWidth, pillHeight, 8.5);
                    ctx.fillStyle = PALETTE.label;
                    ctx.fill();
                    ctx.lineWidth = 1.5;
                    ctx.strokeStyle = PALETTE.ink;
                    ctx.stroke();
                    ctx.fillStyle = PALETTE.labelText;
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(text, chosen.lx + 6, chosen.top + pillHeight / 2 + 0.5);
                    labelRects.push(chosen.rect);
                }
            }
        }

        ctx.globalAlpha = 1;
        screenPins.push({ point, x, y: baseY, scale });
    }

    function hitTest(x, y) {
        let best = null;
        let bestDistance = 18;
        screenPins.forEach(item => {
            const distance = Math.hypot(item.x - x, item.y - y);
            if (distance < bestDistance) {
                bestDistance = distance;
                best = item.point;
            }
        });
        return best;
    }

    function updateTip(point, x, y) {
        if (!point) {
            tip.style.display = 'none';
            return;
        }
        tip.innerHTML = '';
        const label = point.label || point.city || '';
        if (!label) {
            tip.style.display = 'none';
            return;
        }
        const title = document.createElement('div');
        title.className = 'globe-tip-title';
        title.textContent = label;
        tip.appendChild(title);
        tip.style.display = 'block';
        const pad = 12;
        const tipWidth = tip.offsetWidth || 100;
        const left = Math.min(Math.max(x + 14, pad), width - tipWidth - pad);
        const top = Math.max(pad, y - (tip.offsetHeight || 34) - 12);
        tip.style.left = `${left}px`;
        tip.style.top = `${top}px`;
    }

    function pointerPos(event) {
        const rect = canvas.getBoundingClientRect();
        return [event.clientX - rect.left, event.clientY - rect.top];
    }

    function onPointerDown(event) {
        if (event.button !== undefined && event.button !== 0) return;
        dragging = true;
        moved = false;
        startX = lastX = event.clientX;
        startY = lastY = event.clientY;
        canvas.setPointerCapture && canvas.setPointerCapture(event.pointerId);
    }

    function onPointerMove(event) {
        if (dragging) {
            const dx = event.clientX - lastX;
            const dy = event.clientY - lastY;
            if (Math.abs(event.clientX - startX) + Math.abs(event.clientY - startY) > 4) moved = true;
            lastX = event.clientX;
            lastY = event.clientY;
            rotation = [rotation[0] + dx * 0.28, Math.max(-80, Math.min(80, rotation[1] - dy * 0.24)), 0];
            projection.rotate(rotation);
            if (moved) {
                hovered = null;
                tip.style.display = 'none';
                canvas.style.cursor = 'grabbing';
            }
            return;
        }
        const [x, y] = pointerPos(event);
        const hit = hitTest(x, y);
        hovered = hit;
        canvas.style.cursor = hit ? 'pointer' : 'grab';
        updateTip(hit, x, y);
    }

    function onPointerUp(event) {
        dragging = false;
        if (canvas.releasePointerCapture && event.pointerId !== undefined) {
            try {
                canvas.releasePointerCapture(event.pointerId);
            } catch (e) {
                /* ignore */
            }
        }
        if (canvas.style.cursor === 'grabbing') canvas.style.cursor = 'grab';
    }

    function onPointerLeave() {
        if (dragging) return;
        hovered = null;
        tip.style.display = 'none';
    }

    function loop(timestamp) {
        if (stopped) return;
        draw(timestamp);
        raf = window.requestAnimationFrame(loop);
    }

    const resizeObserver = 'ResizeObserver' in window ? new ResizeObserver(() => resize()) : null;
    if (resizeObserver) resizeObserver.observe(container);

    canvas.addEventListener('pointerdown', onPointerDown);
    canvas.addEventListener('pointermove', onPointerMove);
    canvas.addEventListener('pointerup', onPointerUp);
    canvas.addEventListener('pointercancel', onPointerUp);
    canvas.addEventListener('pointerleave', onPointerLeave);
    canvas.style.cursor = 'grab';

    resize();
    loadWorld().then(data => {
        if (!data || stopped) return;
        land = data.land || null;
        borders = data.borders || null;
    });

    raf = window.requestAnimationFrame(loop);

    return function destroy() {
        stopped = true;
        if (raf) window.cancelAnimationFrame(raf);
        if (resizeObserver) resizeObserver.disconnect();
        canvas.removeEventListener('pointerdown', onPointerDown);
        canvas.removeEventListener('pointermove', onPointerMove);
        canvas.removeEventListener('pointerup', onPointerUp);
        canvas.removeEventListener('pointercancel', onPointerUp);
        canvas.removeEventListener('pointerleave', onPointerLeave);
        container.replaceChildren();
    };
}
