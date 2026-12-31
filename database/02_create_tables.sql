-- =====================================================================
--  GYM MANAGEMENT SYSTEM  -  STEP 3 : DATABASE CREATION SCRIPT
--  File   : 02_create_tables.sql
--  Engine : MySQL 8 / MariaDB 10.4+ (XAMPP)
--  Run    : import this file FIRST in phpMyAdmin, then 03_insert_data.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS gym_management_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gym_management_system;

-- Drop old tables (children first) so the script can be re-run safely
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ai_recommendations;
DROP TABLE IF EXISTS coach_bookings;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS progress_records;
DROP TABLE IF EXISTS nutrition_plans;
DROP TABLE IF EXISTS workout_exercises;
DROP TABLE IF EXISTS exercises;
DROP TABLE IF EXISTS workouts;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS membership_plans;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS coaches;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS site_settings;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. USERS : every account that can log in (members AND admins)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    full_name      VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,             -- bcrypt hash, never plain text
    phone          VARCHAR(30)   NULL,
    role           ENUM('member','admin') NOT NULL DEFAULT 'member',
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    last_login     DATETIME      NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. ADMINS : 1-to-1 extension of USERS for staff accounts
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    admin_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    job_title     VARCHAR(100) NOT NULL DEFAULT 'Administrator',
    access_level  ENUM('super','manager','staff') NOT NULL DEFAULT 'manager',
    PRIMARY KEY (admin_id),
    UNIQUE KEY uq_admins_user (user_id),                -- enforces 1:1
    CONSTRAINT fk_admins_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. COACHES
-- ---------------------------------------------------------------------
CREATE TABLE coaches (
    coach_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name         VARCHAR(100) NOT NULL,
    specialization    VARCHAR(150) NOT NULL,
    bio               TEXT         NULL,
    experience_years  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    email             VARCHAR(150) NULL,
    phone             VARCHAR(30)  NULL,
    instagram         VARCHAR(100) NULL,
    image             VARCHAR(255) NULL,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (coach_id),
    UNIQUE KEY uq_coaches_email (email),
    CONSTRAINT chk_coach_experience CHECK (experience_years <= 60)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. MEMBERS : 1-to-1 extension of USERS with fitness profile
-- ---------------------------------------------------------------------
CREATE TABLE members (
    member_id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id               INT UNSIGNED NOT NULL,
    coach_id              INT UNSIGNED NULL,           -- assigned personal coach (optional)
    date_of_birth         DATE         NULL,
    gender                ENUM('male','female','other','prefer_not') NULL,
    height_cm             DECIMAL(5,1) NULL,
    current_weight_kg     DECIMAL(5,1) NULL,
    fitness_goal          ENUM('weight_loss','muscle_building','fat_loss','body_fitness','general_health')
                          NOT NULL DEFAULT 'general_health',
    activity_level        ENUM('sedentary','light','moderate','active','very_active')
                          NOT NULL DEFAULT 'moderate',
    experience_level      ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    dietary_preference    VARCHAR(50)  NOT NULL DEFAULT 'no_preference',
    dietary_restrictions  VARCHAR(255) NULL,
    emergency_contact     VARCHAR(100) NULL,
    join_date             DATE         NOT NULL,
    PRIMARY KEY (member_id),
    UNIQUE KEY uq_members_user (user_id),               -- enforces 1:1
    KEY idx_members_coach (coach_id),
    CONSTRAINT fk_members_user  FOREIGN KEY (user_id)  REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_members_coach FOREIGN KEY (coach_id) REFERENCES coaches(coach_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_member_height CHECK (height_cm IS NULL OR height_cm BETWEEN 50 AND 260),
    CONSTRAINT chk_member_weight CHECK (current_weight_kg IS NULL OR current_weight_kg BETWEEN 20 AND 400)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. MEMBERSHIP PLANS
-- ---------------------------------------------------------------------
CREATE TABLE membership_plans (
    plan_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_name        VARCHAR(60)  NOT NULL,
    description      VARCHAR(255) NULL,
    price            DECIMAL(8,2) NOT NULL,
    duration_months  TINYINT UNSIGNED NOT NULL,
    features         TEXT         NULL,                 -- one feature per line
    is_featured      TINYINT(1)   NOT NULL DEFAULT 0,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (plan_id),
    UNIQUE KEY uq_plan_name (plan_name),
    CONSTRAINT chk_plan_price    CHECK (price >= 0),
    CONSTRAINT chk_plan_duration CHECK (duration_months BETWEEN 1 AND 36)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. SUBSCRIPTIONS : resolves the M:N between MEMBERS and PLANS over time
-- ---------------------------------------------------------------------
CREATE TABLE subscriptions (
    subscription_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id        INT UNSIGNED NOT NULL,
    plan_id          INT UNSIGNED NOT NULL,
    start_date       DATE         NOT NULL,
    end_date         DATE         NOT NULL,
    status           ENUM('active','expired','cancelled','pending') NOT NULL DEFAULT 'active',
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (subscription_id),
    KEY idx_sub_member (member_id),
    KEY idx_sub_plan (plan_id),
    CONSTRAINT fk_sub_member FOREIGN KEY (member_id) REFERENCES members(member_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_sub_plan   FOREIGN KEY (plan_id)   REFERENCES membership_plans(plan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_sub_dates CHECK (end_date > start_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. PAYMENTS
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    payment_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id        INT UNSIGNED NOT NULL,
    subscription_id  INT UNSIGNED NULL,
    amount           DECIMAL(8,2) NOT NULL,
    payment_method   ENUM('cash','card','bank_transfer','online') NOT NULL DEFAULT 'cash',
    status           ENUM('completed','pending','refunded','failed') NOT NULL DEFAULT 'completed',
    reference_no     VARCHAR(30)  NOT NULL,
    payment_date     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (payment_id),
    UNIQUE KEY uq_payment_ref (reference_no),
    KEY idx_pay_member (member_id),
    KEY idx_pay_sub (subscription_id),
    CONSTRAINT fk_pay_member FOREIGN KEY (member_id) REFERENCES members(member_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pay_sub    FOREIGN KEY (subscription_id) REFERENCES subscriptions(subscription_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_pay_amount CHECK (amount >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. WORKOUTS : training programs (optionally designed by a coach)
-- ---------------------------------------------------------------------
CREATE TABLE workouts (
    workout_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    workout_name    VARCHAR(100) NOT NULL,
    fitness_goal    ENUM('weight_loss','muscle_building','fat_loss','body_fitness','general_health') NOT NULL,
    level           ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    days_per_week   TINYINT UNSIGNED NOT NULL DEFAULT 3,
    duration_weeks  TINYINT UNSIGNED NOT NULL DEFAULT 8,
    description     TEXT NULL,
    coach_id        INT UNSIGNED NULL,
    PRIMARY KEY (workout_id),
    KEY idx_workout_coach (coach_id),
    CONSTRAINT fk_workout_coach FOREIGN KEY (coach_id) REFERENCES coaches(coach_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_workout_days CHECK (days_per_week BETWEEN 1 AND 7)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. EXERCISES : exercise library
-- ---------------------------------------------------------------------
CREATE TABLE exercises (
    exercise_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exercise_name  VARCHAR(100) NOT NULL,
    muscle_group   ENUM('chest','back','legs','shoulders','arms','core','full_body','cardio') NOT NULL,
    equipment      VARCHAR(80)  NOT NULL DEFAULT 'Bodyweight',
    difficulty     ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    instructions   TEXT NULL,
    PRIMARY KEY (exercise_id),
    UNIQUE KEY uq_exercise_name (exercise_name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. WORKOUT_EXERCISES : junction table (M:N  WORKOUTS <-> EXERCISES)
-- ---------------------------------------------------------------------
CREATE TABLE workout_exercises (
    workout_id    INT UNSIGNED NOT NULL,
    exercise_id   INT UNSIGNED NOT NULL,
    day_number    TINYINT UNSIGNED NOT NULL,
    sets          TINYINT UNSIGNED NOT NULL DEFAULT 3,
    reps          VARCHAR(20) NOT NULL DEFAULT '10-12',
    rest_seconds  SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    PRIMARY KEY (workout_id, exercise_id, day_number),  -- composite PK
    KEY idx_we_exercise (exercise_id),
    CONSTRAINT fk_we_workout  FOREIGN KEY (workout_id)  REFERENCES workouts(workout_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_we_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(exercise_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_we_day CHECK (day_number BETWEEN 1 AND 7)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. NUTRITION PLANS : reference nutrition templates per goal
-- ---------------------------------------------------------------------
CREATE TABLE nutrition_plans (
    nutrition_plan_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_name          VARCHAR(100) NOT NULL,
    fitness_goal       ENUM('weight_loss','muscle_building','fat_loss','body_fitness','general_health') NOT NULL,
    diet_type          VARCHAR(50)  NOT NULL DEFAULT 'balanced',
    daily_calories     SMALLINT UNSIGNED NOT NULL,
    protein_g          SMALLINT UNSIGNED NOT NULL,
    carbs_g            SMALLINT UNSIGNED NOT NULL,
    fats_g             SMALLINT UNSIGNED NOT NULL,
    description        TEXT NULL,
    sample_meals       TEXT NULL,                       -- one meal per line
    PRIMARY KEY (nutrition_plan_id),
    CONSTRAINT chk_np_calories CHECK (daily_calories BETWEEN 800 AND 6000)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. PROGRESS RECORDS : weight & body measurements over time
-- ---------------------------------------------------------------------
CREATE TABLE progress_records (
    progress_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id      INT UNSIGNED NOT NULL,
    record_date    DATE         NOT NULL,
    weight_kg      DECIMAL(5,1) NOT NULL,
    body_fat_pct   DECIMAL(4,1) NULL,
    chest_cm       DECIMAL(5,1) NULL,
    waist_cm       DECIMAL(5,1) NULL,
    arms_cm        DECIMAL(5,1) NULL,
    notes          VARCHAR(255) NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (progress_id),
    UNIQUE KEY uq_progress_day (member_id, record_date), -- one record per member per day
    CONSTRAINT fk_progress_member FOREIGN KEY (member_id) REFERENCES members(member_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_progress_weight CHECK (weight_kg BETWEEN 20 AND 400),
    CONSTRAINT chk_progress_bf CHECK (body_fat_pct IS NULL OR body_fat_pct BETWEEN 2 AND 70)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. REVIEWS : written by users, optionally about a coach, moderated by admin
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    review_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    coach_id    INT UNSIGNED NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    title       VARCHAR(120) NOT NULL,
    comment     TEXT NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    KEY idx_review_user (user_id),
    KEY idx_review_coach (coach_id),
    CONSTRAINT fk_review_user  FOREIGN KEY (user_id)  REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_review_coach FOREIGN KEY (coach_id) REFERENCES coaches(coach_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. AI RECOMMENDATIONS : history of every AI / fallback analysis
-- ---------------------------------------------------------------------
CREATE TABLE ai_recommendations (
    recommendation_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id             INT UNSIGNED NOT NULL,
    age                   TINYINT UNSIGNED NOT NULL,
    gender                VARCHAR(20)  NULL,
    weight_kg             DECIMAL(5,1) NOT NULL,
    height_cm             DECIMAL(5,1) NOT NULL,
    fitness_goal          VARCHAR(30)  NOT NULL,
    activity_level        VARCHAR(20)  NOT NULL,
    experience_level      VARCHAR(20)  NOT NULL,
    dietary_preference    VARCHAR(50)  NULL,
    dietary_restrictions  VARCHAR(255) NULL,
    bmi                   DECIMAL(4,1) NOT NULL,
    bmi_category          VARCHAR(30)  NOT NULL,
    daily_calories        SMALLINT UNSIGNED NOT NULL,
    protein_g             SMALLINT UNSIGNED NOT NULL,
    carbs_g               SMALLINT UNSIGNED NOT NULL,
    fats_g                SMALLINT UNSIGNED NOT NULL,
    recommendation_json   LONGTEXT NOT NULL,            -- full structured plan (JSON)
    source                ENUM('ai','fallback') NOT NULL DEFAULT 'fallback',
    model_used            VARCHAR(60)  NULL,
    created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (recommendation_id),
    KEY idx_ai_member (member_id, created_at),
    CONSTRAINT fk_ai_member FOREIGN KEY (member_id) REFERENCES members(member_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 15. COACH BOOKINGS : "Book a session" requests from the coaches page
-- ---------------------------------------------------------------------
CREATE TABLE coach_bookings (
    booking_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    coach_id      INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NULL,
    client_name   VARCHAR(100) NOT NULL,
    client_email  VARCHAR(150) NOT NULL,
    booking_date  DATE NOT NULL,
    booking_time  TIME NOT NULL,
    message       VARCHAR(500) NULL,
    status        ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (booking_id),
    KEY idx_booking_coach (coach_id),
    CONSTRAINT fk_booking_coach FOREIGN KEY (coach_id) REFERENCES coaches(coach_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_booking_user  FOREIGN KEY (user_id)  REFERENCES users(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 16. CONTACT MESSAGES : sent from contact.php
-- ---------------------------------------------------------------------
CREATE TABLE contact_messages (
    message_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    subject     VARCHAR(150) NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 17. SITE SETTINGS : editable website information (key / value)
-- ---------------------------------------------------------------------
CREATE TABLE site_settings (
    setting_key    VARCHAR(60) NOT NULL,
    setting_value  TEXT NULL,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB;
