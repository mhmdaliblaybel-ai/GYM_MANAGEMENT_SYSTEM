/* =====================================================================
   ai-assistant.js - Front-end of the Smart Fitness Assistant
   - live BMI while typing
   - sends the form to api/ai_recommendations.php with fetch()
   - renders the personalised plan (BMI, calories, macros, meals,
     weekly schedule, recovery, tips, progress feedback, disclaimer)
   The API key is NEVER here: all AI calls happen in PHP on the server.
   ===================================================================== */
'use strict';

(function () {
    const API_URL = 'api/ai_recommendations.php';
    const form = document.getElementById('aiForm');
    if (!form) return;

    const output = document.getElementById('aiOutput');
    const loading = document.getElementById('aiLoading');
    const emptyBox = document.getElementById('aiEmpty');
    const errorBox = document.getElementById('aiError');
    const submitBtn = document.getElementById('aiSubmit');
    const loadingStep = document.getElementById('aiLoadingStep');
    const csrf = document.getElementById('csrfToken').value;

    /** Escape text before inserting it into HTML (the AI output is treated as untrusted). */
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const list = (items) => Array.isArray(items) && items.length
        ? `<ul class="ai-list">${items.map(i => `<li>${esc(i)}</li>`).join('')}</ul>` : '<p class="muted">—</p>';
    const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());

    /* ---------- Live BMI ---------- */
    const liveBmi = document.getElementById('liveBmi');
    function updateLiveBmi() {
        const w = parseFloat(form.weight_kg.value);
        const h = parseFloat(form.height_cm.value) / 100;
        const strong = liveBmi.querySelector('strong');
        const em = liveBmi.querySelector('em');
        if (w > 0 && h > 0.5) {
            const bmi = w / (h * h);
            strong.textContent = bmi.toFixed(1);
            em.textContent = bmi < 18.5 ? 'Underweight' : bmi < 25 ? 'Normal weight' : bmi < 30 ? 'Overweight' : 'Obesity';
        } else {
            strong.textContent = '—';
            em.textContent = '';
        }
    }
    form.weight_kg.addEventListener('input', updateLiveBmi);
    form.height_cm.addEventListener('input', updateLiveBmi);
    updateLiveBmi();

    /* ---------- UI states ---------- */
    let stepTimer = null;
    function setLoading(on) {
        loading.hidden = !on;
        submitBtn.disabled = on;
        submitBtn.innerHTML = on
            ? '<i class="fa-solid fa-spinner fa-spin"></i> Generating...'
            : '<i class="fa-solid fa-wand-magic-sparkles"></i> Generate my plan';
        if (on) {
            output.hidden = true;
            emptyBox.hidden = true;
            const steps = ['Calculating BMI and energy needs', 'Analysing your weight history', 'Designing your nutrition plan',
                'Building your weekly training schedule', 'Adding recovery and goal tips'];
            let i = 0;
            loadingStep.textContent = steps[0];
            stepTimer = setInterval(() => { i = (i + 1) % steps.length; loadingStep.textContent = steps[i]; }, 2200);
        } else {
            clearInterval(stepTimer);
        }
    }
    function showError(message) {
        errorBox.textContent = message;
        errorBox.hidden = !message;
    }

    /* ---------- Client-side validation ---------- */
    function collect() {
        const data = Object.fromEntries(new FormData(form).entries());
        const errors = [];
        if (!(data.age >= 14 && data.age <= 100)) errors.push('Age must be between 14 and 100.');
        if (!(data.weight_kg >= 20 && data.weight_kg <= 400)) errors.push('Weight must be between 20 and 400 kg.');
        if (!(data.height_cm >= 100 && data.height_cm <= 260)) errors.push('Height must be between 100 and 260 cm.');
        return { data, errors };
    }

    /* ---------- Submit ---------- */
    async function generate() {
        const { data, errors } = collect();
        if (errors.length) { showError(errors.join(' ')); return; }
        showError('');
        setLoading(true);
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify(data),
                credentials: 'same-origin'
            });
            const json = await response.json().catch(() => ({ success: false, error: 'Unexpected server response.' }));
            if (!response.ok || !json.success) throw new Error(json.error || 'Request failed.');
            render(json.recommendation, json.notice);
            output.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            showError(err.message);
            if (output.hidden) emptyBox.hidden = false;
        } finally {
            setLoading(false);
        }
    }
    form.addEventListener('submit', (e) => { e.preventDefault(); generate(); });

    /* ---------- Load the latest saved plan on page load ---------- */
    async function loadLatest() {
        try {
            const res = await fetch(API_URL + '?action=latest', { credentials: 'same-origin' });
            const json = await res.json();
            if (json.success && json.recommendation) render(json.recommendation, null);
        } catch (e) { /* keep the empty state */ }
        // Coming from the profile/progress page with new data -> refresh automatically
        if (form.dataset.autorun === '1') generate();
    }
    loadLatest();

    /* ---------- Rendering ---------- */
    function render(rec, notice) {
        const plan = rec.plan || {};
        const m = rec.metrics;
        const metrics = plan.metrics || {};
        const nutrition = plan.nutrition || {};
        const training = plan.training || {};
        const trend = plan.trend || {};

        // Macro donut using a CSS conic-gradient (percent of calories)
        const pCal = m.protein_g * 4, cCal = m.carbs_g * 4, fCal = m.fats_g * 9;
        const total = pCal + cCal + fCal || 1;
        const p1 = (pCal / total * 100).toFixed(1);
        const p2 = ((pCal + cCal) / total * 100).toFixed(1);
        const donut = `conic-gradient(#f7b928 0 ${p1}%, #ff7a18 ${p1}% ${p2}%, #ff3b3b ${p2}% 100%)`;

        const sourceBadge = rec.source === 'ai'
            ? `<span class="badge badge-gold"><i class="fa-solid fa-bolt"></i> AI · ${esc(rec.model)}</span>`
            : '<span class="badge badge-info"><i class="fa-solid fa-gears"></i> Fallback engine</span>';

        const meals = (nutrition.meals || []).map(meal => `
            <li><strong>${esc(meal.name)}</strong><span>${esc(meal.foods)}</span><em>${meal.calories ? esc(meal.calories) + ' kcal' : ''}</em></li>`).join('');

        const today = new Date().toLocaleDateString('en-US', { weekday: 'long' });
        const days = (training.weekly_schedule || []).map(day => {
            const type = ['training', 'cardio', 'rest'].includes(day.type) ? day.type : 'training';
            const exercises = (day.exercises || []).map(ex =>
                `<li><span>${esc(ex.name)}</span><small>${esc(ex.sets)}×${esc(ex.reps)}</small></li>`).join('');
            const isToday = String(day.day).toLowerCase() === today.toLowerCase();
            return `<article class="day-card type-${type} ${isToday ? 'is-today' : ''}">
                <header><strong>${esc(day.day)}</strong>${isToday ? '<span class="today-tag">Today</span>' : ''}</header>
                <p class="day-focus">${esc(day.focus)}</p>
                ${exercises ? `<ul>${exercises}</ul>` : '<p class="rest-icon"><i class="fa-solid fa-bed"></i></p>'}
            </article>`;
        }).join('');

        const trendText = trend.summary ? `<p class="muted"><i class="fa-solid fa-chart-line"></i> ${esc(trend.summary)}</p>` : '';

        output.innerHTML = `
        <div class="ai-output">
            <div class="ai-result-head">
                <h3><i class="fa-solid fa-clipboard-check text-gold"></i> Your personalised plan</h3>
                <span>${sourceBadge} <small class="muted">${esc(rec.created_at)}</small></span>
            </div>
            ${notice ? `<div class="notice"><i class="fa-solid fa-circle-info"></i> ${esc(notice)}</div>` : ''}

            <div class="result-grid">
                <div class="metric-card glass">
                    <div class="metric-label">Body Mass Index</div>
                    <div class="metric-value">${esc(m.bmi)}</div>
                    <div class="metric-sub">${esc(m.bmi_category)}</div>
                </div>
                <div class="metric-card glass">
                    <div class="metric-label">Daily calories</div>
                    <div class="metric-value">${esc(m.daily_calories)}</div>
                    <div class="metric-sub muted">BMR ${esc(metrics.bmr ?? '—')} · TDEE ${esc(metrics.tdee ?? '—')}</div>
                </div>
                <div class="macro-card glass">
                    <div class="macro-donut" style="background:${donut}"></div>
                    <div class="macro-legend">
                        <span><i style="background:#f7b928"></i>Protein <strong>${esc(m.protein_g)} g</strong></span>
                        <span><i style="background:#ff7a18"></i>Carbs <strong>${esc(m.carbs_g)} g</strong></span>
                        <span><i style="background:#ff3b3b"></i>Fats <strong>${esc(m.fats_g)} g</strong></span>
                        <span class="muted"><i style="background:#4ea8ff"></i>Water ${esc(metrics.water_liters ?? '—')} L</span>
                    </div>
                </div>
            </div>

            <section class="ai-section glass">
                <h4><i class="fa-solid fa-user-check"></i> Summary</h4>
                <p>${esc(plan.summary)}</p>
            </section>

            <div class="two-col">
                <section class="ai-section glass">
                    <h4><i class="fa-solid fa-heart-pulse"></i> Your BMI explained</h4>
                    <p>${esc(plan.bmi_explanation)}</p>
                </section>
                <section class="ai-section glass">
                    <h4><i class="fa-solid fa-magnifying-glass-chart"></i> Profile analysis</h4>
                    ${list(plan.analysis)}
                </section>
            </div>

            <section class="ai-section glass">
                <h4><i class="fa-solid fa-bowl-food"></i> Nutrition plan</h4>
                <p class="muted">${esc(nutrition.strategy)}</p>
                <ul class="meal-list">${meals}</ul>
                <div class="two-col">
                    <div><h4 class="mt-1"><i class="fa-solid fa-lightbulb"></i> Tips</h4>${list(nutrition.tips)}</div>
                    <div><h4 class="mt-1"><i class="fa-solid fa-ban"></i> Limit</h4>${list(nutrition.foods_to_limit)}</div>
                </div>
            </section>

            <section class="ai-section glass">
                <h4><i class="fa-solid fa-calendar-week"></i> Weekly training schedule</h4>
                <p class="muted">${esc(training.days_per_week)} training days · ${esc(training.session_minutes)} min per session — ${esc(training.frequency_note)}</p>
                <div class="week-grid mt-1">${days}</div>
            </section>

            <div class="two-col">
                <section class="ai-section glass">
                    <h4><i class="fa-solid fa-spa"></i> Recovery</h4>
                    ${list(training.recovery)}
                </section>
                <section class="ai-section glass">
                    <h4><i class="fa-solid fa-bullseye"></i> ${esc(label(plan.goal_label || 'Goal'))} recommendations</h4>
                    ${list(plan.goal_tips)}
                </section>
            </div>

            <section class="ai-section glass">
                <h4><i class="fa-solid fa-arrow-trend-up"></i> Progress tracking</h4>
                ${trendText}
                <p>${esc(plan.progress_feedback)}</p>
                <a href="progress.php" class="btn btn-outline btn-sm mt-1"><i class="fa-solid fa-plus"></i> Log a new weight</a>
            </section>

            <p class="disclaimer"><i class="fa-solid fa-shield-heart"></i> ${esc(plan.disclaimer)}</p>
        </div>`;
        output.hidden = false;
        emptyBox.hidden = true;
    }
})();
