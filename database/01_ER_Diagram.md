# GYM MANAGEMENT SYSTEM – Entity-Relationship Diagram (Step 2)

Database: **`gym_management_system`** (MySQL / MariaDB, InnoDB, utf8mb4) – 17 tables, normalised to **3NF**.

> The diagram below uses **Mermaid** syntax. It renders automatically on GitHub and in VS Code
> (install the *"Markdown Preview Mermaid Support"* extension, then press `Ctrl+Shift+V`).
> A printable picture of the same diagram is in `ER_Diagram.svg` (same folder) for slides/reports.

```mermaid
erDiagram
    USERS ||--o| MEMBERS : "is a (1:1)"
    USERS ||--o| ADMINS : "is a (1:1)"
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ COACH_BOOKINGS : requests
    COACHES ||--o{ MEMBERS : "trains (1:N)"
    COACHES ||--o{ WORKOUTS : designs
    COACHES ||--o{ REVIEWS : receives
    COACHES ||--o{ COACH_BOOKINGS : "is booked in"
    MEMBERS ||--o{ SUBSCRIPTIONS : holds
    MEMBERS ||--o{ PAYMENTS : makes
    MEMBERS ||--o{ PROGRESS_RECORDS : logs
    MEMBERS ||--o{ AI_RECOMMENDATIONS : receives
    MEMBERSHIP_PLANS ||--o{ SUBSCRIPTIONS : "is sold as"
    SUBSCRIPTIONS ||--o{ PAYMENTS : "is paid by"
    WORKOUTS ||--o{ WORKOUT_EXERCISES : contains
    EXERCISES ||--o{ WORKOUT_EXERCISES : "appears in"

    USERS {
        int user_id PK
        varchar full_name "NOT NULL"
        varchar email UK "NOT NULL"
        varchar password_hash "bcrypt"
        varchar phone
        enum role "member | admin"
        tinyint is_active
        datetime last_login
        datetime created_at
    }
    ADMINS {
        int admin_id PK
        int user_id FK, UK
        varchar job_title
        enum access_level
    }
    MEMBERS {
        int member_id PK
        int user_id FK, UK
        int coach_id FK "nullable"
        date date_of_birth
        enum gender
        decimal height_cm "CHECK 50-260"
        decimal current_weight_kg "CHECK 20-400"
        enum fitness_goal
        enum activity_level
        enum experience_level
        varchar dietary_preference
        varchar dietary_restrictions
        date join_date
    }
    COACHES {
        int coach_id PK
        varchar full_name
        varchar specialization
        text bio
        tinyint experience_years "CHECK <= 60"
        varchar email UK
        varchar phone
        varchar image
        tinyint is_active
    }
    MEMBERSHIP_PLANS {
        int plan_id PK
        varchar plan_name UK
        decimal price "CHECK >= 0"
        tinyint duration_months "CHECK 1-36"
        text features
        tinyint is_featured
        tinyint is_active
    }
    SUBSCRIPTIONS {
        int subscription_id PK
        int member_id FK
        int plan_id FK
        date start_date
        date end_date "CHECK end > start"
        enum status "active|expired|cancelled|pending"
    }
    PAYMENTS {
        int payment_id PK
        int member_id FK
        int subscription_id FK "nullable"
        decimal amount "CHECK >= 0"
        enum payment_method
        enum status
        varchar reference_no UK
        datetime payment_date
    }
    WORKOUTS {
        int workout_id PK
        varchar workout_name
        enum fitness_goal
        enum level
        tinyint days_per_week "CHECK 1-7"
        tinyint duration_weeks
        int coach_id FK "nullable"
    }
    EXERCISES {
        int exercise_id PK
        varchar exercise_name UK
        enum muscle_group
        varchar equipment
        enum difficulty
        text instructions
    }
    WORKOUT_EXERCISES {
        int workout_id PK, FK
        int exercise_id PK, FK
        tinyint day_number PK "CHECK 1-7"
        tinyint sets
        varchar reps
        smallint rest_seconds
    }
    NUTRITION_PLANS {
        int nutrition_plan_id PK
        varchar plan_name
        enum fitness_goal
        varchar diet_type
        smallint daily_calories
        smallint protein_g
        smallint carbs_g
        smallint fats_g
        text sample_meals
    }
    PROGRESS_RECORDS {
        int progress_id PK
        int member_id FK
        date record_date "UK with member_id"
        decimal weight_kg
        decimal body_fat_pct
        decimal chest_cm
        decimal waist_cm
        decimal arms_cm
        varchar notes
    }
    REVIEWS {
        int review_id PK
        int user_id FK
        int coach_id FK "nullable"
        tinyint rating "CHECK 1-5"
        varchar title
        text comment
        enum status "pending|approved|rejected"
    }
    AI_RECOMMENDATIONS {
        int recommendation_id PK
        int member_id FK
        tinyint age
        decimal weight_kg
        decimal height_cm
        varchar fitness_goal
        decimal bmi
        varchar bmi_category
        smallint daily_calories
        smallint protein_g
        smallint carbs_g
        smallint fats_g
        longtext recommendation_json
        enum source "ai | fallback"
        datetime created_at
    }
    COACH_BOOKINGS {
        int booking_id PK
        int coach_id FK
        int user_id FK "nullable"
        varchar client_name
        varchar client_email
        date booking_date
        time booking_time
        enum status
    }
    CONTACT_MESSAGES {
        int message_id PK
        varchar full_name
        varchar email
        varchar subject
        text message
        tinyint is_read
    }
    SITE_SETTINGS {
        varchar setting_key PK
        text setting_value
    }
```

---

## 1. Entities and their purpose

| # | Entity | Purpose | Primary key |
|---|--------|---------|-------------|
| 1 | **USERS** | Every login account (members and admins). Stores email + bcrypt password hash + role. | `user_id` |
| 2 | **ADMINS** | Extra staff information for users whose role is `admin`. | `admin_id` |
| 3 | **MEMBERS** | Fitness profile of users whose role is `member`. | `member_id` |
| 4 | **COACHES** | Gym coaches (Mohamed Al Ajami, Mohamed Blaybel, + any added by admin). | `coach_id` |
| 5 | **MEMBERSHIP_PLANS** | Products sold by the gym (Starter, Pro, Elite...). | `plan_id` |
| 6 | **SUBSCRIPTIONS** | A member buying a plan for a period of time. | `subscription_id` |
| 7 | **PAYMENTS** | Money received for a subscription. | `payment_id` |
| 8 | **WORKOUTS** | Training programs. | `workout_id` |
| 9 | **EXERCISES** | Exercise library. | `exercise_id` |
| 10 | **WORKOUT_EXERCISES** | Junction table: which exercise is done on which day of a program. | (`workout_id`, `exercise_id`, `day_number`) |
| 11 | **NUTRITION_PLANS** | Nutrition templates per fitness goal. | `nutrition_plan_id` |
| 12 | **PROGRESS_RECORDS** | Weight & body measurements over time. | `progress_id` |
| 13 | **REVIEWS** | Customer reviews, moderated by admin. | `review_id` |
| 14 | **AI_RECOMMENDATIONS** | Every analysis produced by the AI fitness assistant (input snapshot + output JSON). | `recommendation_id` |
| 15 | **COACH_BOOKINGS** | Session booking requests for a coach. | `booking_id` |
| 16 | **CONTACT_MESSAGES** | Messages sent from the contact page. | `message_id` |
| 17 | **SITE_SETTINGS** | Editable website information (gym name, phone, address...). | `setting_key` |

## 2. Relationships and cardinality

| Relationship | Type | Implemented by | On delete |
|---|---|---|---|
| USERS – MEMBERS | **1 : 1** (optional) | `members.user_id` FK + UNIQUE | CASCADE |
| USERS – ADMINS | **1 : 1** (optional) | `admins.user_id` FK + UNIQUE | CASCADE |
| COACHES – MEMBERS | **1 : N** (a coach trains many members) | `members.coach_id` FK (nullable) | SET NULL |
| MEMBERS – MEMBERSHIP_PLANS | **M : N** over time | resolved by **SUBSCRIPTIONS** (`member_id`, `plan_id`) | CASCADE / RESTRICT |
| SUBSCRIPTIONS – PAYMENTS | **1 : N** | `payments.subscription_id` | SET NULL |
| MEMBERS – PAYMENTS | **1 : N** | `payments.member_id` | CASCADE |
| WORKOUTS – EXERCISES | **M : N** | resolved by **WORKOUT_EXERCISES** (composite PK) | CASCADE |
| COACHES – WORKOUTS | **1 : N** | `workouts.coach_id` | SET NULL |
| MEMBERS – PROGRESS_RECORDS | **1 : N** | `progress_records.member_id` | CASCADE |
| MEMBERS – AI_RECOMMENDATIONS | **1 : N** | `ai_recommendations.member_id` | CASCADE |
| USERS – REVIEWS | **1 : N** | `reviews.user_id` | CASCADE |
| COACHES – REVIEWS | **1 : N** (optional) | `reviews.coach_id` | SET NULL |
| COACHES – COACH_BOOKINGS | **1 : N** | `coach_bookings.coach_id` | CASCADE |
| USERS – COACH_BOOKINGS | **1 : N** (optional, guests can book) | `coach_bookings.user_id` | SET NULL |

`NUTRITION_PLANS`, `CONTACT_MESSAGES` and `SITE_SETTINGS` are independent reference tables (no FK).

## 3. Constraints used

* **PRIMARY KEY** on every table (one composite PK on `workout_exercises`).
* **FOREIGN KEY** with `ON DELETE CASCADE / SET NULL / RESTRICT` chosen per business rule
  (e.g. a plan that has been sold cannot be deleted → `RESTRICT`).
* **UNIQUE**: `users.email`, `coaches.email`, `membership_plans.plan_name`, `payments.reference_no`,
  `exercises.exercise_name`, `members.user_id`, `admins.user_id`, (`member_id`,`record_date`) in progress.
* **CHECK**: rating 1–5, price ≥ 0, height 50–260 cm, weight 20–400 kg, body-fat 2–70 %,
  subscription `end_date > start_date`, day number 1–7, coach experience ≤ 60 years.
* **NOT NULL** and **DEFAULT** values on all mandatory columns; **ENUM** for closed value lists.

## 4. Normalisation

* **1NF** – every column holds atomic values; repeating groups (exercises of a workout,
  subscriptions of a member) are moved into their own tables.
* **2NF** – the only composite key (`workout_exercises`) has non-key columns (`sets`, `reps`,
  `rest_seconds`) that depend on the *whole* key.
* **3NF** – no transitive dependencies: plan price lives only in `membership_plans`, coach
  data only in `coaches`, login data only in `users`. Members/admins are split from users
  (generalisation / specialisation) so role-specific columns are never NULL for the other role.
* `ai_recommendations` deliberately stores a *snapshot* of the inputs (weight, goal...) so the
  history stays correct even after the member updates their profile.
