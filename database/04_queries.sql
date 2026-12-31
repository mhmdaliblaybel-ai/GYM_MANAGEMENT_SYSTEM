-- =====================================================================
--  GYM MANAGEMENT SYSTEM  -  USEFUL SQL QUERIES & REPORTS
--  File : 04_queries.sql  (run after 02 and 03)
--  These are the same kinds of queries the PHP pages execute.
-- =====================================================================

USE gym_management_system;

-- 1. List all members with their account info and assigned coach (INNER + LEFT JOIN)
SELECT m.member_id, u.full_name, u.email, m.fitness_goal, m.current_weight_kg,
       c.full_name AS coach_name
FROM members m
JOIN users u        ON u.user_id = m.user_id
LEFT JOIN coaches c ON c.coach_id = m.coach_id
ORDER BY u.full_name;

-- 2. Active subscriptions with remaining days
SELECT u.full_name, p.plan_name, s.start_date, s.end_date,
       DATEDIFF(s.end_date, CURDATE()) AS days_left
FROM subscriptions s
JOIN members m          ON m.member_id = s.member_id
JOIN users u            ON u.user_id   = m.user_id
JOIN membership_plans p ON p.plan_id   = s.plan_id
WHERE s.status = 'active'
ORDER BY days_left;

-- 3. Mark subscriptions whose end date has passed as expired (maintenance query)
UPDATE subscriptions SET status = 'expired'
WHERE status = 'active' AND end_date < CURDATE();

-- 4. Total revenue per month (aggregate + GROUP BY)
SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month,
       COUNT(*)    AS payments,
       SUM(amount) AS revenue
FROM payments
WHERE status = 'completed'
GROUP BY month
ORDER BY month;

-- 5. Revenue and number of subscriptions per plan
SELECT p.plan_name, COUNT(s.subscription_id) AS subscriptions,
       COALESCE(SUM(pay.amount), 0) AS revenue
FROM membership_plans p
LEFT JOIN subscriptions s ON s.plan_id = p.plan_id
LEFT JOIN payments pay    ON pay.subscription_id = s.subscription_id AND pay.status = 'completed'
GROUP BY p.plan_id, p.plan_name
ORDER BY revenue DESC;

-- 6. Number of members per coach
SELECT c.full_name, COUNT(m.member_id) AS members
FROM coaches c
LEFT JOIN members m ON m.coach_id = c.coach_id
GROUP BY c.coach_id, c.full_name;

-- 7. Average rating per coach (approved reviews only)
SELECT c.full_name, ROUND(AVG(r.rating), 2) AS avg_rating, COUNT(r.review_id) AS reviews
FROM coaches c
LEFT JOIN reviews r ON r.coach_id = c.coach_id AND r.status = 'approved'
GROUP BY c.coach_id, c.full_name;

-- 8. Weight change of every member (first record vs latest record) - subqueries
SELECT u.full_name,
       (SELECT weight_kg FROM progress_records pr WHERE pr.member_id = m.member_id ORDER BY record_date ASC  LIMIT 1) AS start_weight,
       (SELECT weight_kg FROM progress_records pr WHERE pr.member_id = m.member_id ORDER BY record_date DESC LIMIT 1) AS latest_weight
FROM members m
JOIN users u ON u.user_id = m.user_id
HAVING start_weight IS NOT NULL;

-- 9. Full program of a workout (M:N through workout_exercises)
SELECT w.workout_name, we.day_number, e.exercise_name, e.muscle_group, we.sets, we.reps, we.rest_seconds
FROM workouts w
JOIN workout_exercises we ON we.workout_id = w.workout_id
JOIN exercises e          ON e.exercise_id = we.exercise_id
WHERE w.workout_id = 1
ORDER BY we.day_number, e.muscle_group;

-- 10. Payment history of one member (used by payments.php)
SELECT pay.reference_no, pay.payment_date, pay.amount, pay.payment_method, pay.status, p.plan_name
FROM payments pay
LEFT JOIN subscriptions s     ON s.subscription_id = pay.subscription_id
LEFT JOIN membership_plans p  ON p.plan_id = s.plan_id
WHERE pay.member_id = 1
ORDER BY pay.payment_date DESC;

-- 11. Latest AI recommendation per member
SELECT u.full_name, a.bmi, a.bmi_category, a.daily_calories, a.source, a.created_at
FROM ai_recommendations a
JOIN members m ON m.member_id = a.member_id
JOIN users u   ON u.user_id   = m.user_id
WHERE a.created_at = (SELECT MAX(a2.created_at) FROM ai_recommendations a2 WHERE a2.member_id = a.member_id);

-- 12. Members without an active subscription (NOT EXISTS)
SELECT u.full_name, u.email
FROM members m
JOIN users u ON u.user_id = m.user_id
WHERE NOT EXISTS (
    SELECT 1 FROM subscriptions s
    WHERE s.member_id = m.member_id AND s.status = 'active' AND s.end_date >= CURDATE()
);

-- 13. BMI of every member calculated in SQL
SELECT u.full_name, m.height_cm, m.current_weight_kg,
       ROUND(m.current_weight_kg / POW(m.height_cm / 100, 2), 1) AS bmi
FROM members m
JOIN users u ON u.user_id = m.user_id
WHERE m.height_cm IS NOT NULL AND m.current_weight_kg IS NOT NULL;

-- 14. Dashboard statistics in one query
SELECT
  (SELECT COUNT(*) FROM members)                                   AS total_members,
  (SELECT COUNT(*) FROM subscriptions WHERE status = 'active')     AS active_subscriptions,
  (SELECT COUNT(*) FROM coaches WHERE is_active = 1)               AS active_coaches,
  (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed') AS total_revenue,
  (SELECT COUNT(*) FROM reviews WHERE status = 'pending')          AS pending_reviews;

-- 15. A reusable VIEW for member overview reports
CREATE OR REPLACE VIEW v_member_overview AS
SELECT m.member_id, u.full_name, u.email, u.phone, m.fitness_goal,
       m.current_weight_kg, m.height_cm, c.full_name AS coach_name,
       (SELECT p.plan_name FROM subscriptions s JOIN membership_plans p ON p.plan_id = s.plan_id
         WHERE s.member_id = m.member_id AND s.status = 'active' ORDER BY s.end_date DESC LIMIT 1) AS active_plan
FROM members m
JOIN users u        ON u.user_id = m.user_id
LEFT JOIN coaches c ON c.coach_id = m.coach_id;

SELECT * FROM v_member_overview;
