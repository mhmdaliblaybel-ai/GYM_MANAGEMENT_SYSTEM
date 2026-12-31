# 🏋️ GYM MANAGEMENT SYSTEM — "ELITE FORGE"

A full-stack, AI-powered gym management web application built with **HTML5, CSS3, JavaScript, PHP and MySQL**.
University Computer Engineering project. Includes all five project stages:
idea → ER diagram → database → website → AI integration.

---

## 1. Installation (XAMPP, about 5 minutes)

1. **Install XAMPP** (PHP 8.0 or newer) from <https://www.apachefriends.org>.
2. **Copy the folder** `GYM_MANAGEMENT_SYSTEM` into `C:\xampp\htdocs\`
   → you get `C:\xampp\htdocs\GYM_MANAGEMENT_SYSTEM\index.php`.
3. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
4. Open <http://localhost/phpmyadmin> → tab **Import**:
   1. choose `database/02_create_tables.sql` → **Import** (creates the database `gym_management_system` and all tables)
   2. choose `database/03_insert_data.sql` → **Import** (sample data and demo accounts)
   3. *(optional)* `database/04_queries.sql` → example reports, a view and useful queries
5. Open **<http://localhost/GYM_MANAGEMENT_SYSTEM/>** in your browser. 🎉

If your MySQL root user has a password, edit `config.php` (`DB_USER`, `DB_PASS`).

### Demo accounts

| Role   | Email                 | Password     |
|--------|-----------------------|--------------|
| Admin  | `admin@elitegym.com`  | `Admin@123`  |
| Member | `member@elitegym.com` | `Member@123` |

Other sample members (`sara@example.com`, `omar@example.com`, …) also use `Member@123`.

---

## 2. Enabling the real AI (optional, recommended for the demo)

The assistant works in two modes:

| Mode | When | What happens |
|------|------|--------------|
| **AI mode** | an Anthropic API key is configured | PHP calculates BMI / calories / macros, then sends the profile to the **Claude API** (`claude-opus-5-5`), which writes a personalised analysis, meal plan, 7-day schedule, recovery and goal advice. |
| **Fallback mode** | no key, no internet, or API error | A built-in **rule-based engine** (`api/ai_engine.php`) builds the plan from formulas and the exercise database. It is clearly labelled "Fallback engine" in the interface. |

To enable AI mode:

1. Create an API key at <https://console.anthropic.com>.
2. Either set a Windows environment variable `ANTHROPIC_API_KEY` (then restart Apache),
   **or** paste the key in `config.php`:
   ```php
   define('AI_API_KEY', getenv('ANTHROPIC_API_KEY') ?: 'sk-ant-...your key...');
   ```
3. Make sure the PHP **curl** extension is enabled (it is by default in XAMPP).

🔒 **Security:** the key is only read by PHP on the server (`api/ai_engine.php`). The browser talks to
`api/ai_recommendations.php`, never to the AI provider, so the key is never exposed in JavaScript.
Never upload a `config.php` containing your real key to GitHub.

The request enables Anthropic's server-side fallback (`fallbacks: "default"`): if the main model declines a
request, the API retries it on a fallback model. If your account does not support that option the
code automatically retries without it.

---

## 3. Features

### Public website
- `index.php` — cinematic hero, animated statistics, AI teaser with live BMI calculator, programs, coaches, plans, testimonials
- `coaches.php` — premium animated profiles of **Mohamed Al Ajami** and **Mohamed Blaybel** (+ any coach added by the admin), **session booking** form
- `membership.php` — plans, comparison table, FAQ accordion
- `reviews.php` — rating summary, approved reviews, review form (moderated)
- `contact.php` — contact form saved in the database
- `login.php`, `register.php`, `logout.php` — secure authentication

### Member area
- `dashboard.php` — membership ring (days left), weight / BMI / calories cards, weight chart, today's workout, coach, payments
- `nutrition.php` — **Smart AI Fitness Assistant** + nutrition template + recommendation history
- `workout.php` — AI weekly schedule, gym programs (M:N workouts ↔ exercises), searchable exercise library
- `progress.php` — log weight & measurements, charts, history (add / delete)
- `profile.php` — personal & fitness data, change password (changing fitness data refreshes the AI plan automatically)
- `payments.php` — payment history, subscriptions timeline, print
- `renew.php` — renew / buy a plan (new period starts when the current one ends)

### Admin area
- `admin.php` — statistics, revenue chart, members-by-goal and plan charts, expiring subscriptions; views for
  **payments**, **members' progress**, **reviews moderation**, **bookings & messages**, **website settings**
- `members.php` — add / edit / delete / search members (optionally with a first plan)
- `manage_coaches.php` — add / edit / hide / delete coaches with photo upload
- `manage_memberships.php` — CRUD plans + subscriptions monitor (add, change status, filter)

### AI Fitness Assistant (Step 5)
Inputs: age, gender (optional), weight, height, goal, activity level, experience, dietary preference, restrictions.
1. BMI calculated automatically + plain-language explanation and healthy weight range
2. BMR (Mifflin-St Jeor) and TDEE (activity factor) → daily calories adjusted to the goal
3. Protein / carbs / fats in grams (keto supported, safe calorie floor)
4. Personalised analysis, meal plan respecting restrictions, tips and foods to limit
5. 7-day schedule with training / cardio / rest days, exercises, sets & reps, session length
6. Recovery recommendations and goal-specific tips
7. Weight-trend tracking from `progress_records` (kg/week) with feedback
8. Saved in `ai_recommendations` (history); regenerated when the profile or weight changes
9. Health disclaimer on every result

---

## 4. Security measures
- Passwords hashed with `password_hash()` (bcrypt) and checked with `password_verify()`
- **PDO prepared statements** everywhere (no SQL injection)
- Output escaped with `e()` / `htmlspecialchars` (no XSS); AI text is escaped before display
- **CSRF token** on every form and AJAX request
- Session: `httponly` + `SameSite` cookie, ID regenerated on login, inactivity timeout
- Role checks: `require_login()`, `require_member()`, `require_admin()` in `session.php`
- Server-side validation on every form (+ client-side validation for user experience)
- File upload: MIME check, size limit, random file name
- Members can only read / delete their own data (`member_id` in every WHERE clause)

---

## 5. Project structure

```
GYM_MANAGEMENT_SYSTEM/
├── config.php              ← settings (DB + AI key)
├── db.php                  ← PDO connection
├── functions.php           ← reusable helpers (escape, flash, CSRF, BMI, subscriptions...)
├── session.php             ← secure session + access control
├── header.php / footer.php ← shared layout (public + dashboard)
├── index.php, login.php, register.php, logout.php
├── coaches.php, membership.php, reviews.php, contact.php
├── dashboard.php, profile.php, workout.php, nutrition.php, progress.php, payments.php, renew.php
├── admin.php, members.php, manage_coaches.php, manage_memberships.php
├── api/
│   ├── ai_recommendations.php  ← JSON endpoint called by JavaScript
│   └── ai_engine.php           ← calculations, Claude API call, fallback engine
├── assets/
│   ├── css/  style.css · dashboard.css · responsive.css
│   ├── js/   script.js · dashboard.js · ai-assistant.js
│   └── images/ logo.png · hero.jpg · coaches/ · exercises/
├── database/
│   ├── 01_ER_Diagram.md  (+ ER_Diagram.svg)
│   ├── 02_create_tables.sql
│   ├── 03_insert_data.sql
│   └── 04_queries.sql
└── docs/PROJECT_REPORT.md   ← Step 1 (idea) + summary of every stage
```

---

## 6. Notes
- Fonts (Google Fonts) and icons (Font Awesome) load from a CDN — keep internet on during the demo
  for the best look. Everything else (charts, animations) is local code, no frameworks.
- The images (`hero.jpg`, coach pictures) are generated artwork. To use real photos, replace the files with
  the same names, or upload a coach photo from **Admin → Coaches → Edit**.
- Payments are **simulated** (no card numbers are requested). Cash / bank transfer = *pending* until the admin
  marks them completed in **Admin → Payments**.
- AI recommendations are educational and not a medical diagnosis.
