/* =====================================================================
   script.js - Global JavaScript for every page
   1. Page loader             7. Modals & booking
   2. Particle background     8. Accordion (FAQ)
   3. Header & navigation     9. Form validation & password tools
   4. Scroll reveal          10. Flash messages
   5. Animated counters      11. Quick BMI calculator (home page)
   6. Back-to-top            12. 3D tilt on coach photos
   ===================================================================== */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    initLoader();
    initParticles();
    initHeader();
    initReveal();
    initCounters();
    initBackToTop();
    initModals();
    initAccordion();
    initFormValidation();
    initPasswordTools();
    initFlashMessages();
    initQuickBmi();
    initTilt();
    initConfirmForms();
});

/* ---------- 1. Page loader ---------- */
function initLoader() {
    const loader = document.getElementById('pageLoader');
    if (!loader) return;
    const hide = () => {
        loader.classList.add('hidden');              // fade out (CSS transition)
        setTimeout(() => loader.remove(), 700);      // then remove it from the page
    };
    // Short intro animation, then hide (never wait for slow external resources)
    setTimeout(hide, 450);
}

/* ---------- 2. Particle background (canvas) ---------- */
function initParticles() {
    const canvas = document.getElementById('bgCanvas');
    if (!canvas || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const ctx = canvas.getContext('2d');
    let particles = [];
    let width, height;

    function resize() {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
        const count = Math.min(70, Math.floor(width / 22));
        particles = Array.from({ length: count }, () => ({
            x: Math.random() * width,
            y: Math.random() * height,
            r: Math.random() * 1.8 + 0.4,
            vx: (Math.random() - 0.5) * 0.25,
            vy: (Math.random() - 0.5) * 0.25,
            hue: Math.random() > 0.7 ? 15 : 42   // orange or gold
        }));
    }

    function draw() {
        ctx.clearRect(0, 0, width, height);
        particles.forEach((p, i) => {
            p.x += p.vx; p.y += p.vy;
            if (p.x < 0 || p.x > width) p.vx *= -1;
            if (p.y < 0 || p.y > height) p.vy *= -1;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = `hsla(${p.hue}, 95%, 60%, .7)`;
            ctx.fill();
            // connect nearby particles with thin lines
            for (let j = i + 1; j < particles.length; j++) {
                const q = particles[j];
                const dist = Math.hypot(p.x - q.x, p.y - q.y);
                if (dist < 120) {
                    ctx.strokeStyle = `rgba(247, 185, 40, ${0.08 * (1 - dist / 120)})`;
                    ctx.lineWidth = 1;
                    ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y); ctx.stroke();
                }
            }
        });
        requestAnimationFrame(draw);
    }
    resize();
    window.addEventListener('resize', resize);
    draw();
}

/* ---------- 3. Header & navigation ---------- */
function initHeader() {
    const header = document.getElementById('siteHeader');
    const toggle = document.getElementById('navToggle');
    const menu = document.getElementById('navMenu');

    if (header) {
        const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 30);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.classList.toggle('open');
            toggle.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open);
        });
        menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
            menu.classList.remove('open'); toggle.classList.remove('open');
        }));
    }

    // Dashboard sidebar (app layout)
    const sidebar = document.getElementById('sidebar');
    const sideToggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar && sideToggle) {
        const setOpen = (open) => { sidebar.classList.toggle('open', open); backdrop.classList.toggle('show', open); };
        sideToggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
        backdrop.addEventListener('click', () => setOpen(false));
    }
}

/* ---------- 4. Scroll reveal ---------- */
function initReveal() {
    const items = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) {
        items.forEach(el => el.classList.add('visible'));
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // small stagger for elements entering together
                const delay = Array.from(entry.target.parentElement.children).indexOf(entry.target) % 6 * 80;
                setTimeout(() => entry.target.classList.add('visible'), delay);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach(el => observer.observe(el));
}

/* ---------- 5. Animated counters ---------- */
function initCounters() {
    const counters = document.querySelectorAll('.counter[data-target]');
    const animate = (el) => {
        const target = parseFloat(el.dataset.target) || 0;
        const decimals = parseInt(el.dataset.decimals || '0', 10);
        const duration = 1800;
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);         // ease-out cubic
            el.textContent = (target * eased).toFixed(decimals);
            if (progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    if (!('IntersectionObserver' in window)) { counters.forEach(animate); return; }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) { animate(entry.target); observer.unobserve(entry.target); }
        });
    }, { threshold: 0.5 });
    counters.forEach(c => observer.observe(c));
}

/* ---------- 6. Back to top ---------- */
function initBackToTop() {
    const btn = document.getElementById('backToTop');
    if (!btn) return;
    window.addEventListener('scroll', () => btn.classList.toggle('show', window.scrollY > 600), { passive: true });
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

/* ---------- 7. Modals ---------- */
function initModals() {
    document.querySelectorAll('[data-open-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.openModal);
            if (!modal) return;
            // pre-select the coach in the booking form
            if (btn.dataset.coach) {
                const select = modal.querySelector('select[name="coach_id"]');
                if (select) select.value = btn.dataset.coach;
            }
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        });
    });
    const close = (modal) => {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal || e.target.closest('[data-close-modal]')) close(modal);
        });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('.modal.open').forEach(close);
    });
}

/* ---------- 8. Accordion ---------- */
function initAccordion() {
    document.querySelectorAll('.accordion-head').forEach(head => {
        head.addEventListener('click', () => {
            const item = head.parentElement;
            const body = item.querySelector('.accordion-body');
            const open = item.classList.toggle('open');
            body.style.maxHeight = open ? body.scrollHeight + 'px' : null;
        });
    });
}

/* ---------- 9. Form validation (client side, server validates again) ---------- */
function initFormValidation() {
    document.querySelectorAll('form.validate-form').forEach(form => {
        form.addEventListener('submit', (e) => {
            let valid = true;
            form.querySelectorAll('.field-error').forEach(el => el.remove());
            form.querySelectorAll('input, select, textarea').forEach(field => {
                field.classList.remove('invalid');
                let message = '';
                if (!field.checkValidity()) {
                    message = field.validationMessage;
                }
                // "confirm password" fields
                if (field.dataset.match) {
                    const other = form.querySelector('#' + field.dataset.match);
                    if (other && other.value !== field.value) message = 'Passwords do not match.';
                }
                if (message) {
                    valid = false;
                    field.classList.add('invalid');
                    if (field.type !== 'radio' && field.type !== 'checkbox') {
                        const error = document.createElement('small');
                        error.className = 'field-error';
                        error.textContent = message;
                        (field.closest('.input-icon') || field).insertAdjacentElement('afterend', error);
                    }
                }
            });
            if (!valid) {
                e.preventDefault();
                const first = form.querySelector('.invalid');
                if (first) first.focus();
                return;
            }
            // Prevent double submission
            const submit = form.querySelector('button[type="submit"]');
            if (submit) {
                submit.disabled = true;
                submit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Please wait...';
            }
        });
        // remove the red state while typing
        form.addEventListener('input', (e) => {
            e.target.classList.remove('invalid');
            const next = (e.target.closest('.input-icon') || e.target).nextElementSibling;
            if (next && next.classList.contains('field-error')) next.remove();
        });
    });

    // Selects with .auto-submit send their form immediately
    document.querySelectorAll('.auto-submit').forEach(select => {
        select.addEventListener('change', () => select.form.submit());
    });
}

function initPasswordTools() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = `<i class="fa-solid fa-eye${show ? '-slash' : ''}"></i>`;
        });
    });
    // Password strength meter (register page)
    const meter = document.getElementById('pwMeter');
    const pw = document.getElementById('password');
    if (meter && pw) {
        pw.addEventListener('input', () => {
            const v = pw.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            const colors = ['#ff3b3b', '#ff7a18', '#f7b928', '#2ee59d'];
            meter.style.width = (score * 25) + '%';
            meter.style.background = colors[Math.max(0, score - 1)];
        });
    }
}

/* ---------- Confirmation before destructive actions ---------- */
function initConfirmForms() {
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });
}

/* ---------- 10. Flash messages ---------- */
function initFlashMessages() {
    document.querySelectorAll('.flash').forEach((flash, i) => {
        const remove = () => { flash.classList.add('hide'); setTimeout(() => flash.remove(), 500); };
        flash.querySelector('.flash-close').addEventListener('click', remove);
        setTimeout(remove, 6000 + i * 800);
    });
}

/* ---------- 11. Quick BMI calculator (home page) ---------- */
function bmiCategory(bmi) {
    if (bmi < 18.5) return 'Underweight';
    if (bmi < 25) return 'Normal weight';
    if (bmi < 30) return 'Overweight';
    return 'Obesity';
}

function initQuickBmi() {
    const box = document.getElementById('quickBmi');
    if (!box) return;
    const weight = document.getElementById('qbWeight');
    const height = document.getElementById('qbHeight');
    const result = document.getElementById('qbResult');
    const pointer = document.getElementById('qbPointer');

    const update = () => {
        const w = parseFloat(weight.value);
        const h = parseFloat(height.value) / 100;
        if (!w || !h || w < 20 || h < 0.5) {
            result.textContent = 'Enter your weight and height';
            pointer.classList.remove('show');
            return;
        }
        const bmi = w / (h * h);
        // Map BMI 15 -> 0 %, 40 -> 100 % on the gauge
        const pos = Math.min(100, Math.max(0, (bmi - 15) / 25 * 100));
        pointer.style.left = pos + '%';
        pointer.classList.add('show');
        result.innerHTML = `<strong>${bmi.toFixed(1)}</strong> ${bmiCategory(bmi)}`;
    };
    weight.addEventListener('input', update);
    height.addEventListener('input', update);
}

/* ---------- 12. 3D tilt on coach photos ---------- */
function initTilt() {
    if (window.matchMedia('(hover: none)').matches) return;
    document.querySelectorAll('.tilt').forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width;
            const y = (e.clientY - rect.top) / rect.height;
            card.style.transform = `perspective(900px) rotateY(${(x - 0.5) * 12}deg) rotateX(${(0.5 - y) * 12}deg) scale(1.02)`;
            card.style.setProperty('--mx', (x * 100) + '%');
            card.style.setProperty('--my', (y * 100) + '%');
        });
        card.addEventListener('mouseleave', () => { card.style.transform = ''; });
    });
}
