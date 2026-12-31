/* =====================================================================
   dashboard.js - Member & admin dashboard features
   - Lightweight animated charts drawn on <canvas> (no external library)
     <canvas class="chart" data-chart="line|bar|doughnut" data-values='{"labels":[],"values":[]}'>
   - Live table search   (<input class="table-search" data-target="#tableId">)
   - Print buttons       (<button data-print>)
   - Image preview for file inputs
   ===================================================================== */
'use strict';

const CHART_COLORS = ['#f7b928', '#ff7a18', '#ff3b3b', '#2ee59d', '#4ea8ff', '#b46bff'];

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('canvas.chart').forEach(canvas => new MiniChart(canvas));
    initTableSearch();
    initPrint();
    initFilePreview();
});

/**
 * MiniChart - a small chart class written for this project.
 * It reads its data from data-* attributes and redraws on resize.
 */
class MiniChart {
    constructor(canvas) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.type = canvas.dataset.chart || 'line';
        this.unit = canvas.dataset.unit || '';
        this.prefixUnit = canvas.dataset.prefix === '1';
        try {
            this.data = JSON.parse(canvas.dataset.values);
        } catch (e) {
            this.data = { labels: [], values: [] };
        }
        this.cssHeight = parseInt(canvas.getAttribute('height'), 10) || 260;
        this.points = [];
        this.tooltip = MiniChart.getTooltip();
        this.progress = 0;

        this.resize();
        window.addEventListener('resize', () => { this.resize(); this.draw(1); });
        canvas.addEventListener('mousemove', (e) => this.onHover(e));
        canvas.addEventListener('mouseleave', () => this.tooltip.classList.remove('show'));

        // Animate when the chart becomes visible
        const start = () => this.animate();
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) { start(); io.disconnect(); }
            }, { threshold: 0.3 });
            io.observe(canvas);
        } else {
            start();
        }
    }

    static getTooltip() {
        let tip = document.querySelector('.chart-tooltip');
        if (!tip) {
            tip = document.createElement('div');
            tip.className = 'chart-tooltip';
            document.body.appendChild(tip);
        }
        return tip;
    }

    /** Supports high-DPI screens so the chart stays sharp. */
    resize() {
        const ratio = window.devicePixelRatio || 1;
        this.width = this.canvas.parentElement.clientWidth;
        this.height = this.cssHeight;
        this.canvas.style.width = this.width + 'px';
        this.canvas.style.height = this.height + 'px';
        this.canvas.width = this.width * ratio;
        this.canvas.height = this.height * ratio;
        this.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    }

    animate() {
        const startTime = performance.now();
        const step = (now) => {
            this.progress = Math.min((now - startTime) / 1200, 1);
            const eased = 1 - Math.pow(1 - this.progress, 3);
            this.draw(eased);
            if (this.progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }

    format(value) {
        const v = Number.isInteger(value) ? value : value.toFixed(1);
        return this.prefixUnit ? `${this.unit}${v}` : `${v} ${this.unit}`.trim();
    }

    draw(t) {
        const { ctx, width, height } = this;
        ctx.clearRect(0, 0, width, height);
        if (!this.data.values || !this.data.values.length) return;
        if (this.type === 'doughnut') this.drawDoughnut(t);
        else this.drawAxisChart(t);
    }

    /** Line and bar charts share the same axis logic. */
    drawAxisChart(t) {
        const { ctx, width, height, data } = this;
        const pad = { top: 20, right: 16, bottom: 34, left: 52 };
        const w = width - pad.left - pad.right;
        const h = height - pad.top - pad.bottom;
        const values = data.values;
        let min = Math.min(...values), max = Math.max(...values);
        if (this.type === 'bar') min = 0;
        const range = (max - min) || 1;
        min = this.type === 'bar' ? 0 : min - range * 0.15;
        max = max + range * 0.15;

        // Grid lines and Y labels
        ctx.font = '11px Inter, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (let i = 0; i <= 4; i++) {
            const y = pad.top + h - (h * i / 4);
            const val = min + (max - min) * i / 4;
            ctx.strokeStyle = 'rgba(255,255,255,.06)';
            ctx.beginPath(); ctx.moveTo(pad.left, y); ctx.lineTo(width - pad.right, y); ctx.stroke();
            ctx.fillStyle = '#8a8790';
            ctx.fillText(val >= 1000 ? (val / 1000).toFixed(1) + 'k' : val.toFixed(val < 10 ? 1 : 0), pad.left - 10, y);
        }

        // X labels (skip some when there are many)
        const stepX = values.length > 1 ? w / (values.length - (this.type === 'bar' ? 0 : 1)) : w;
        const every = Math.ceil(values.length / Math.max(1, Math.floor(w / 70)));
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        data.labels.forEach((label, i) => {
            if (i % every !== 0) return;
            const x = this.type === 'bar' ? pad.left + stepX * i + stepX / 2 : pad.left + stepX * i;
            ctx.fillStyle = '#8a8790';
            ctx.fillText(label, x, height - pad.bottom + 12);
        });

        const yOf = (v) => pad.top + h - ((v - min) / (max - min)) * h * t;
        this.points = [];

        if (this.type === 'bar') {
            const barW = Math.min(46, stepX * 0.55);
            values.forEach((v, i) => {
                const x = pad.left + stepX * i + (stepX - barW) / 2;
                const y = yOf(v);
                const grad = ctx.createLinearGradient(0, y, 0, pad.top + h);
                grad.addColorStop(0, '#ffd66b');
                grad.addColorStop(0.5, '#ff7a18');
                grad.addColorStop(1, 'rgba(255,59,59,.35)');
                ctx.fillStyle = grad;
                this.roundRect(x, y, barW, pad.top + h - y, 8);
                this.points.push({ x: x + barW / 2, y, value: v, label: data.labels[i], hitW: stepX / 2 });
            });
            return;
        }

        // Line chart: gradient area + smooth line + points
        const pts = values.map((v, i) => ({ x: pad.left + stepX * i, y: yOf(v), value: v, label: data.labels[i] }));
        const area = ctx.createLinearGradient(0, pad.top, 0, pad.top + h);
        area.addColorStop(0, 'rgba(247,185,40,.35)');
        area.addColorStop(1, 'rgba(247,185,40,0)');
        ctx.beginPath();
        ctx.moveTo(pts[0].x, pad.top + h);
        this.smoothPath(pts, true);
        ctx.lineTo(pts[pts.length - 1].x, pad.top + h);
        ctx.closePath();
        ctx.fillStyle = area;
        ctx.fill();

        const line = ctx.createLinearGradient(pad.left, 0, width - pad.right, 0);
        line.addColorStop(0, '#ffd66b');
        line.addColorStop(0.5, '#ff7a18');
        line.addColorStop(1, '#ff3b3b');
        ctx.beginPath();
        ctx.moveTo(pts[0].x, pts[0].y);
        this.smoothPath(pts, false);
        ctx.strokeStyle = line;
        ctx.lineWidth = 3;
        ctx.shadowColor = 'rgba(247,185,40,.6)';
        ctx.shadowBlur = 12;
        ctx.stroke();
        ctx.shadowBlur = 0;

        pts.forEach(p => {
            ctx.beginPath(); ctx.arc(p.x, p.y, 4.5, 0, Math.PI * 2);
            ctx.fillStyle = '#08080a'; ctx.fill();
            ctx.lineWidth = 2.5; ctx.strokeStyle = '#f7b928'; ctx.stroke();
            this.points.push({ ...p, hitW: Math.max(12, stepX / 2) });
        });
    }

    /** Smooth curve through points (simple bezier midpoint technique). */
    smoothPath(pts, fromBottom) {
        const ctx = this.ctx;
        if (fromBottom) ctx.lineTo(pts[0].x, pts[0].y);
        for (let i = 0; i < pts.length - 1; i++) {
            const midX = (pts[i].x + pts[i + 1].x) / 2;
            ctx.bezierCurveTo(midX, pts[i].y, midX, pts[i + 1].y, pts[i + 1].x, pts[i + 1].y);
        }
    }

    roundRect(x, y, w, h, r) {
        const ctx = this.ctx;
        r = Math.min(r, h / 2, w / 2);
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + w - r, y); ctx.quadraticCurveTo(x + w, y, x + w, y + r);
        ctx.lineTo(x + w, y + h); ctx.lineTo(x, y + h);
        ctx.lineTo(x, y + r); ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
        ctx.fill();
    }

    drawDoughnut(t) {
        const { ctx, width, height, data } = this;
        const total = data.values.reduce((a, b) => a + b, 0) || 1;
        // Wide panel: legend on the right. Narrow panel: legend under the chart.
        const legendW = width > 360 ? 150 : 0;
        const legendH = legendW ? 0 : data.labels.length * 18 + 8;
        const cx = (width - legendW) / 2;
        const cy = (height - legendH) / 2;
        const radius = Math.max(20, Math.min(cx, cy) - 10);
        let angle = -Math.PI / 2;
        this.points = [];

        data.values.forEach((v, i) => {
            const slice = (v / total) * Math.PI * 2 * t;
            ctx.beginPath();
            ctx.arc(cx, cy, radius, angle, angle + slice);
            ctx.arc(cx, cy, radius * 0.62, angle + slice, angle, true);
            ctx.closePath();
            ctx.fillStyle = CHART_COLORS[i % CHART_COLORS.length];
            ctx.fill();
            this.points.push({ start: angle, end: angle + slice, value: v, label: data.labels[i] });
            angle += slice;
        });

        // Centre text
        ctx.fillStyle = '#f4f1ea';
        ctx.font = '28px "Bebas Neue", Impact, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(Math.round(total * t), cx, cy - 6);
        ctx.font = '11px Inter, sans-serif';
        ctx.fillStyle = '#8a8790';
        ctx.fillText('TOTAL', cx, cy + 16);

        // Legend
        if (legendW) {
            ctx.textAlign = 'left';
            ctx.font = '12px Inter, sans-serif';
            data.labels.forEach((label, i) => {
                const y = cy - (data.labels.length * 22) / 2 + i * 22 + 11;
                ctx.fillStyle = CHART_COLORS[i % CHART_COLORS.length];
                ctx.fillRect(width - legendW, y - 5, 10, 10);
                ctx.fillStyle = '#cfcbd3';
                ctx.fillText(`${label} (${data.values[i]})`, width - legendW + 18, y);
            });
        } else {
            ctx.textAlign = 'left';
            ctx.font = '12px Inter, sans-serif';
            data.labels.forEach((label, i) => {
                const y = height - legendH + 12 + i * 18;
                ctx.fillStyle = CHART_COLORS[i % CHART_COLORS.length];
                ctx.fillRect(12, y - 5, 10, 10);
                ctx.fillStyle = '#cfcbd3';
                ctx.fillText(`${label} (${data.values[i]})`, 30, y);
            });
        }
        this.center = { cx, cy, radius };
    }

    onHover(e) {
        const rect = this.canvas.getBoundingClientRect();
        const mx = e.clientX - rect.left;
        const my = e.clientY - rect.top;
        let hit = null;

        if (this.type === 'doughnut' && this.center) {
            const dx = mx - this.center.cx, dy = my - this.center.cy;
            const dist = Math.hypot(dx, dy);
            if (dist <= this.center.radius && dist >= this.center.radius * 0.62) {
                let a = Math.atan2(dy, dx);
                if (a < -Math.PI / 2) a += Math.PI * 2;
                hit = this.points.find(p => a >= p.start && a < p.end);
            }
        } else {
            hit = this.points.find(p => Math.abs(p.x - mx) <= p.hitW);
        }

        if (hit) {
            this.tooltip.textContent = '';
            const title = document.createElement('strong');
            title.textContent = hit.label;               // textContent = safe from HTML injection
            this.tooltip.append(title, document.createElement('br'), this.format(hit.value));
            this.tooltip.style.left = (e.clientX + 14) + 'px';
            this.tooltip.style.top = (e.clientY - 10) + 'px';
            this.tooltip.classList.add('show');
        } else {
            this.tooltip.classList.remove('show');
        }
    }
}

/* ---------- Live table / grid search ---------- */
function initTableSearch() {
    document.querySelectorAll('.table-search').forEach(input => {
        const target = document.querySelector(input.dataset.target);
        if (!target) return;
        input.addEventListener('input', () => {
            const term = input.value.toLowerCase().trim();
            target.querySelectorAll('.searchable').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    });
}

function initPrint() {
    document.querySelectorAll('[data-print]').forEach(btn => btn.addEventListener('click', () => window.print()));
}

/* ---------- Preview an image before upload (coach photo) ---------- */
function initFilePreview() {
    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        input.addEventListener('change', () => {
            const img = document.querySelector(input.dataset.preview);
            const file = input.files[0];
            if (img && file && file.type.startsWith('image/')) {
                img.src = URL.createObjectURL(file);
            }
        });
    });
}
