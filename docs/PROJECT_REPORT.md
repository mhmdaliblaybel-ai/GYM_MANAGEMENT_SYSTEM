# GYM MANAGEMENT SYSTEM — Project Report

**Course:** Computer Engineering — Web & Database Project
**Coaches featured:** Mohamed Al Ajami · Mohamed Blaybel
**Technologies:** HTML5 · CSS3 · JavaScript · PHP 8 · MySQL/MariaDB · Claude AI API

---

## STEP 1 — Project Idea

### Description
*ELITE FORGE* is a web-based **Gym Management System** for a premium fitness club. It serves three
kinds of users: **visitors** (discover the gym, coaches, plans and reviews), **members** (manage their
membership, follow workouts, log progress and receive AI-generated plans) and **administrators**
(manage members, coaches, plans, payments, reviews and website content).

### Purpose
Many gyms still manage members with paper or spreadsheets, and members get generic programs.
This project centralises gym management in one database-driven website and adds an **AI fitness
assistant** that turns each member's body data into a personalised nutrition and training plan.

### Objectives
1. Design a normalised relational database for all gym data.
2. Build a secure, responsive website with role-based access (member / admin).
3. Implement full CRUD management for members, coaches, plans and subscriptions.
4. Track payments, subscriptions and members' fitness progress with charts.
5. Integrate a real AI model through a secure server-side API, with a fallback engine.
6. Deliver a premium, modern user interface that works on every screen size.

### Main functionalities
| Area | Functionalities |
|------|-----------------|
| Public | Landing page, coaches profiles + booking, membership plans, reviews, contact form, BMI calculator |
| Auth | Registration, login, logout, password hashing, sessions, roles |
| Member | Dashboard, profile, AI assistant & nutrition, workouts, progress tracking, payments, renewal |
| Admin | Statistics & charts, members CRUD, coaches CRUD, plans CRUD, subscriptions, payments, progress monitoring, reviews moderation, bookings/messages, website settings |
| AI | BMI + explanation, calories, macros, meal plan, weekly schedule, recovery, goal tips, weight-trend feedback |

---

## STEP 2 — ER Diagram
See `database/01_ER_Diagram.md` (Mermaid diagram + tables of entities, relationships and constraints)
and `database/ER_Diagram.svg` (printable picture).

Key relationships: USERS 1:1 MEMBERS / ADMINS · COACHES 1:N MEMBERS · MEMBERS M:N MEMBERSHIP_PLANS
(through SUBSCRIPTIONS) · SUBSCRIPTIONS 1:N PAYMENTS · WORKOUTS M:N EXERCISES (through WORKOUT_EXERCISES) ·
MEMBERS 1:N PROGRESS_RECORDS / AI_RECOMMENDATIONS.

## STEP 3 — Database
* `02_create_tables.sql` — 17 InnoDB tables, primary/foreign keys, UNIQUE, CHECK, ENUM, defaults, cascades.
* `03_insert_data.sql` — realistic sample data (users, coaches, plans, subscriptions, payments, exercises,
  workouts, nutrition templates, progress, reviews, bookings, messages, settings).
* `04_queries.sql` — joins, aggregates, sub-queries, NOT EXISTS, a VIEW, maintenance UPDATE.

## STEP 4 — Website
* 25 PHP files (+ 2 in `api/`) sharing `header.php` / `footer.php`, `session.php` for security, `functions.php` for reuse.
* 3 CSS files (main design, dashboard, responsive), 3 JS files (global effects, charts, AI assistant).
* Custom canvas charts, scroll animations, particles, glassmorphism, loaders, modals, accordions.

## STEP 5 — AI Integration
**Architecture**

```
Browser (ai-assistant.js)  --fetch JSON + CSRF-->  api/ai_recommendations.php
                                                     │ validate input, update profile & progress
                                                     ▼
                                                 api/ai_engine.php
                     1. calculate_fitness_metrics()  BMI, BMR, TDEE, calories, macros (exact formulas)
                     2. get_weight_trend()           kg/week from progress_records
                     3. ask_ai_for_plan()  ──HTTPS──► Claude API (key stays on the server)
                     4. build_fallback_plan()        if no key / error  (rule-based engine)
                                                     │
                                                     ▼
                                 saved in ai_recommendations  →  JSON  →  rendered in the page
```

**Formulas used**
* BMI = weight(kg) / height(m)²  — WHO categories
* BMR (Mifflin-St Jeor) = 10·W + 6.25·H − 5·A + s  (s = +5 male, −161 female)
* TDEE = BMR × activity factor (1.2 → 1.9)
* Calories: weight loss −500 kcal · fat loss −20 % · muscle building +300 kcal · others maintenance
* Protein 1.2–2.2 g/kg by goal · fats 25–28 % · carbs = remaining calories

**Why this design?** The numbers are calculated in PHP so they are always correct and explainable;
the language model is used for what it does best — personalised explanations, meal ideas that respect
restrictions, and a coherent weekly program. If the AI is unavailable, the system still works.

**Ethics & safety:** health disclaimer on every plan, the model is instructed not to diagnose and to
recommend a doctor for risky profiles, minimum calorie floors, AI output escaped before display.

## Testing summary
Tested on PHP 8.2 + MariaDB 10.4 (XAMPP): all SQL files execute; every page returns HTTP 200 for the right
role and redirects otherwise; registration, login, logout, password change, all CRUD actions, booking,
contact, reviews, progress logging, renewal and the AI endpoint (fallback mode + validation + CSRF) were
verified; layout checked at desktop and mobile widths without horizontal scrolling.
