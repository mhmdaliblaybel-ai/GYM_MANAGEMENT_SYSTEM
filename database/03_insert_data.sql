-- =====================================================================
--  GYM MANAGEMENT SYSTEM  -  SAMPLE DATA
--  File : 03_insert_data.sql   (run AFTER 02_create_tables.sql)
--
--  Demo accounts:
--    Admin  : admin@elitegym.com   /  Admin@123
--    Member : member@elitegym.com  /  Member@123
--    (all other sample members also use  Member@123)
-- =====================================================================

USE gym_management_system;

-- ---------- Website information ----------
INSERT INTO site_settings (setting_key, setting_value) VALUES
('gym_name',      'ELITE FORGE'),
('tagline',       'Forge the strongest version of yourself'),
('hero_title',    'TRAIN LIKE AN ELITE ATHLETE'),
('hero_subtitle', 'Premium equipment, world-class coaches and an AI fitness assistant that builds your nutrition and training plan in seconds.'),
('address',       'Hamra Street, Beirut, Lebanon'),
('phone',         '+961 1 234 567'),
('email',         'info@elitegym.com'),
('opening_hours', 'Mon - Sat: 06:00 - 23:00 | Sun: 08:00 - 20:00'),
('about_text',    'ELITE FORGE is a premium fitness club combining strength training, conditioning and smart technology. Every member receives a personalised plan, progress tracking and direct access to certified coaches.');

-- ---------- Coaches ----------
INSERT INTO coaches (full_name, specialization, bio, experience_years, email, phone, instagram, image) VALUES
('Mohamed Al Ajami', 'Strength & Bodybuilding Coach',
 'Certified strength and conditioning specialist focused on hypertrophy, powerlifting technique and competition preparation. Mohamed designs structured, progressive programs that turn beginners into confident lifters and help advanced athletes break plateaus.',
 9, 'm.alajami@elitegym.com', '+961 70 111 222', '@ajami.strength', 'assets/images/coaches/mohamed-al-ajami.svg'),
('Mohamed Blaybel', 'Fat Loss & Functional Training Coach',
 'Functional training and body-recomposition expert specialised in fat loss, HIIT conditioning and mobility. Mohamed combines smart nutrition coaching with athletic training to deliver sustainable results and a healthier lifestyle.',
 7, 'm.blaybel@elitegym.com', '+961 71 333 444', '@blaybel.fit', 'assets/images/coaches/mohamed-blaybel.svg');

-- ---------- Users (password hashes generated with PHP password_hash) ----------
-- Admin@123  -> $2y$10$thEJi0fj9ptmZFG2iYi71uRsfLdEc3vM8UhMn1jaKjO3Jmmlz9doe
-- Member@123 -> $2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6
INSERT INTO users (full_name, email, password_hash, phone, role, created_at) VALUES
('System Administrator', 'admin@elitegym.com',  '$2y$10$thEJi0fj9ptmZFG2iYi71uRsfLdEc3vM8UhMn1jaKjO3Jmmlz9doe', '+961 1 234 567', 'admin',  '2026-01-02 09:00:00'),
('Ali Hassan',           'member@elitegym.com', '$2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6', '+961 76 100 200', 'member', '2026-06-01 10:00:00'),
('Sara Khalil',          'sara@example.com',    '$2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6', '+961 76 300 400', 'member', '2026-06-15 11:30:00'),
('Omar Haddad',          'omar@example.com',    '$2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6', '+961 70 500 600', 'member', '2026-07-03 17:45:00'),
('Lina Mansour',         'lina@example.com',    '$2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6', '+961 71 700 800', 'member', '2026-08-20 08:15:00'),
('Karim Saad',           'karim@example.com',   '$2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6', '+961 03 900 100', 'member', '2026-09-10 19:00:00'),
('Nour Fakih',           'nour@example.com',    '$2y$10$.0xWUFqgMdr0kzUqo1inwO34Do8msGgdNgeA/heNRy6QxFYN0ZNt6', '+961 03 222 333', 'member', '2026-10-05 12:00:00');

INSERT INTO admins (user_id, job_title, access_level) VALUES
(1, 'Gym General Manager', 'super');

INSERT INTO members (user_id, coach_id, date_of_birth, gender, height_cm, current_weight_kg, fitness_goal, activity_level, experience_level, dietary_preference, dietary_restrictions, join_date) VALUES
(2, 1, '2003-04-12', 'male',   178.0, 84.0, 'muscle_building', 'moderate',    'intermediate', 'no_preference', NULL,              '2026-06-01'),
(3, 2, '2000-09-30', 'female', 165.0, 72.5, 'weight_loss',     'light',       'beginner',     'mediterranean', 'Lactose intolerant','2026-06-15'),
(4, 1, '1997-01-21', 'male',   182.0, 91.0, 'fat_loss',        'active',      'advanced',     'high_protein',  NULL,              '2026-07-03'),
(5, 2, '1999-12-02', 'female', 170.0, 60.0, 'body_fitness',    'active',      'intermediate', 'vegetarian',    NULL,              '2026-08-20'),
(6, NULL,'1985-06-18','male',  175.0, 79.0, 'general_health',  'sedentary',   'beginner',     'no_preference', 'Nut allergy',     '2026-09-10'),
(7, 2, '2004-03-08', 'female', 160.0, 55.0, 'muscle_building', 'moderate',    'beginner',     'no_preference', NULL,              '2026-10-05');

-- ---------- Membership plans ----------
INSERT INTO membership_plans (plan_name, description, price, duration_months, features, is_featured) VALUES
('Starter', 'Everything you need to start your fitness journey.', 39.00, 1,
 'Full gym floor access\nLocker room & showers\nAI fitness assistant\nProgress tracking dashboard', 0),
('Pro', 'Our most popular plan with coaching support.', 99.00, 3,
 'Everything in Starter\nGroup classes (HIIT, Spin, Yoga)\n2 personal coaching sessions / month\nPersonalised nutrition plan\nBody composition scan', 1),
('Elite', 'The full premium experience for serious athletes.', 349.00, 12,
 'Everything in Pro\nUnlimited personal coaching\nRecovery zone: sauna & ice bath\nPriority booking\nFree guest passes (2 / month)', 0);

-- ---------- Subscriptions ----------
INSERT INTO subscriptions (member_id, plan_id, start_date, end_date, status, created_at) VALUES
(1, 2, '2026-06-01', '2026-09-01', 'expired',  '2026-06-01 10:05:00'),
(1, 2, '2026-09-01', '2026-12-01', 'active',   '2026-09-01 09:00:00'),
(2, 1, '2026-06-15', '2026-07-15', 'expired',  '2026-06-15 11:35:00'),
(2, 3, '2026-07-15', '2027-07-15', 'active',   '2026-07-15 10:00:00'),
(3, 3, '2026-07-03', '2027-07-03', 'active',   '2026-07-03 17:50:00'),
(4, 2, '2026-08-20', '2026-11-20', 'active',   '2026-08-20 08:20:00'),
(5, 1, '2026-09-10', '2026-10-10', 'expired',  '2026-09-10 19:05:00'),
(6, 1, '2026-10-05', '2026-11-05', 'expired',  '2026-10-05 12:05:00');

-- ---------- Payments ----------
INSERT INTO payments (member_id, subscription_id, amount, payment_method, status, reference_no, payment_date) VALUES
(1, 1,  99.00, 'card',          'completed', 'PAY-20260601-0001', '2026-06-01 10:06:00'),
(2, 3,  39.00, 'cash',          'completed', 'PAY-20260615-0002', '2026-06-15 11:36:00'),
(3, 5, 349.00, 'bank_transfer', 'completed', 'PAY-20260703-0003', '2026-07-03 17:52:00'),
(2, 4, 349.00, 'card',          'completed', 'PAY-20260715-0004', '2026-07-15 10:02:00'),
(4, 6,  99.00, 'online',        'completed', 'PAY-20260820-0005', '2026-08-20 08:22:00'),
(1, 2,  99.00, 'online',        'completed', 'PAY-20260901-0006', '2026-09-01 09:01:00'),
(5, 7,  39.00, 'cash',          'completed', 'PAY-20260910-0007', '2026-09-10 19:06:00'),
(6, 8,  39.00, 'card',          'completed', 'PAY-20261005-0008', '2026-10-05 12:06:00');

-- ---------- Exercise library ----------
INSERT INTO exercises (exercise_name, muscle_group, equipment, difficulty, instructions) VALUES
('Barbell Bench Press',   'chest',     'Barbell',     'intermediate', 'Lower the bar to mid-chest with elbows at ~45 degrees, then press up explosively.'),
('Incline Dumbbell Press','chest',     'Dumbbells',   'beginner',     'On a 30 degree bench press dumbbells up and slightly together.'),
('Push-Up',               'chest',     'Bodyweight',  'beginner',     'Keep a straight line from head to heels; chest close to the floor.'),
('Deadlift',              'back',      'Barbell',     'advanced',     'Hinge at the hips, flat back, push the floor away and lock out with glutes.'),
('Lat Pulldown',          'back',      'Cable',       'beginner',     'Pull the bar to the upper chest leading with the elbows.'),
('Seated Cable Row',      'back',      'Cable',       'beginner',     'Row the handle to the stomach, squeeze shoulder blades together.'),
('Pull-Up',               'back',      'Pull-up bar', 'intermediate', 'From a dead hang pull until the chin passes the bar.'),
('Back Squat',            'legs',      'Barbell',     'intermediate', 'Brace the core, sit down between the hips, knees track over toes.'),
('Leg Press',             'legs',      'Machine',     'beginner',     'Lower the sled until knees reach ~90 degrees, press without locking knees.'),
('Romanian Deadlift',     'legs',      'Barbell',     'intermediate', 'Soft knees, hinge until you feel the hamstrings stretch, then stand tall.'),
('Walking Lunge',         'legs',      'Dumbbells',   'beginner',     'Long steps, back knee nearly touches the floor, stay upright.'),
('Overhead Press',        'shoulders', 'Barbell',     'intermediate', 'Press the bar overhead in a straight line, squeeze glutes for stability.'),
('Lateral Raise',         'shoulders', 'Dumbbells',   'beginner',     'Raise dumbbells to shoulder height with slightly bent elbows.'),
('Barbell Curl',          'arms',      'Barbell',     'beginner',     'Keep elbows pinned, curl the bar without swinging.'),
('Triceps Rope Pushdown', 'arms',      'Cable',       'beginner',     'Extend the elbows fully and spread the rope at the bottom.'),
('Plank',                 'core',      'Bodyweight',  'beginner',     'Hold a straight line on forearms, brace abs and glutes.'),
('Hanging Leg Raise',     'core',      'Pull-up bar', 'intermediate', 'Raise legs with control, avoid swinging.'),
('Kettlebell Swing',      'full_body', 'Kettlebell',  'intermediate', 'Explosive hip hinge, the bell floats to chest height.'),
('Burpee',                'full_body', 'Bodyweight',  'beginner',     'Squat, kick back to plank, push-up, jump up.'),
('Treadmill Intervals',   'cardio',    'Treadmill',   'beginner',     '30 s fast run / 60 s walk, repeat.'),
('Rowing Machine',        'cardio',    'Rower',       'beginner',     'Legs - body - arms on the drive, reverse on the recovery.'),
('Assault Bike Sprint',   'cardio',    'Air bike',    'intermediate', '20 s all-out sprint, 40 s easy pedalling.');

-- ---------- Workout programs ----------
INSERT INTO workouts (workout_name, fitness_goal, level, days_per_week, duration_weeks, description, coach_id) VALUES
('Hypertrophy Push / Pull / Legs', 'muscle_building', 'intermediate', 3, 12, 'Classic split focused on progressive overload and muscle growth.', 1),
('Fat Burn Metabolic Circuit',     'fat_loss',        'intermediate', 4, 8,  'High-intensity circuits combining strength and conditioning.', 2),
('Lean Start Weight Loss',         'weight_loss',     'beginner',     3, 8,  'Low-impact full body training with cardio intervals.', 2),
('Athletic Body Fitness',          'body_fitness',    'intermediate', 4, 10, 'Balanced strength, power and mobility for an athletic physique.', 1),
('Healthy Life Foundations',       'general_health',  'beginner',     3, 6,  'Gentle full body routine to improve health, posture and energy.', 2);

INSERT INTO workout_exercises (workout_id, exercise_id, day_number, sets, reps, rest_seconds) VALUES
-- Hypertrophy PPL
(1, 1, 1, 4, '6-8', 120), (1, 2, 1, 3, '8-10', 90), (1, 12, 1, 3, '8-10', 90), (1, 13, 1, 3, '12-15', 60), (1, 15, 1, 3, '12', 60),
(1, 4, 2, 3, '5', 180), (1, 7, 2, 4, '6-10', 120), (1, 6, 2, 3, '10-12', 90), (1, 14, 2, 3, '10-12', 60),
(1, 8, 3, 4, '6-8', 150), (1, 10, 3, 3, '8-10', 120), (1, 9, 3, 3, '12', 90), (1, 17, 3, 3, '12', 60),
-- Fat burn circuit
(2, 18, 1, 4, '15', 45), (2, 19, 1, 4, '10', 45), (2, 11, 1, 3, '12/leg', 45), (2, 22, 1, 6, '20 s', 40),
(2, 8, 2, 4, '10', 60), (2, 5, 2, 3, '12', 45), (2, 3, 2, 3, '15', 45), (2, 16, 2, 3, '45 s', 30),
(2, 20, 3, 8, '30 s', 60), (2, 21, 3, 1, '15 min', 0),
(2, 10, 4, 3, '10', 60), (2, 12, 4, 3, '10', 60), (2, 18, 4, 3, '15', 45),
-- Lean start
(3, 9, 1, 3, '12', 60), (3, 5, 1, 3, '12', 60), (3, 16, 1, 3, '30 s', 30), (3, 20, 1, 6, '30 s', 60),
(3, 11, 2, 3, '10/leg', 60), (3, 3, 2, 3, '8-10', 60), (3, 21, 2, 1, '12 min', 0),
(3, 6, 3, 3, '12', 60), (3, 2, 3, 3, '12', 60), (3, 20, 3, 8, '30 s', 60),
-- Athletic body fitness
(4, 8, 1, 4, '6', 120), (4, 7, 1, 4, '8', 90), (4, 16, 1, 3, '45 s', 30),
(4, 1, 2, 4, '8', 90), (4, 6, 2, 4, '10', 90), (4, 13, 2, 3, '15', 45),
(4, 18, 3, 5, '15', 60), (4, 22, 3, 6, '20 s', 40),
(4, 4, 4, 3, '5', 180), (4, 12, 4, 3, '8', 90), (4, 17, 4, 3, '10', 60),
-- Healthy life
(5, 9, 1, 2, '12', 60), (5, 5, 1, 2, '12', 60), (5, 21, 1, 1, '10 min', 0),
(5, 3, 2, 2, '8', 60), (5, 11, 2, 2, '8/leg', 60), (5, 16, 2, 2, '20 s', 30),
(5, 6, 3, 2, '12', 60), (5, 20, 3, 1, '15 min', 0);

-- ---------- Nutrition plan templates ----------
INSERT INTO nutrition_plans (plan_name, fitness_goal, diet_type, daily_calories, protein_g, carbs_g, fats_g, description, sample_meals) VALUES
('Lean Muscle Builder', 'muscle_building', 'high_protein', 2900, 180, 340, 85,
 'Moderate calorie surplus with high protein to support muscle growth.',
 'Breakfast: Oats with whey, banana and peanut butter\nLunch: Chicken breast, rice and vegetables\nSnack: Greek yogurt with berries\nDinner: Salmon, sweet potato and salad'),
('Steady Weight Loss', 'weight_loss', 'balanced', 1700, 120, 170, 55,
 'Calorie deficit of ~500 kcal/day with high-fibre, filling foods.',
 'Breakfast: Egg-white omelette with spinach\nLunch: Grilled chicken salad with quinoa\nSnack: Apple and a handful of almonds\nDinner: Baked fish with steamed vegetables'),
('Shred & Define', 'fat_loss', 'high_protein', 2100, 175, 180, 65,
 'Aggressive but safe deficit with very high protein to preserve muscle.',
 'Breakfast: Eggs, avocado toast\nLunch: Lean beef, brown rice, broccoli\nSnack: Protein shake\nDinner: Turkey breast with roasted vegetables'),
('Athletic Performance', 'body_fitness', 'balanced', 2400, 140, 290, 75,
 'Maintenance calories with carbohydrates timed around training.',
 'Breakfast: Granola, milk and fruit\nLunch: Pasta with chicken and tomato sauce\nSnack: Rice cakes with honey\nDinner: Tuna steak, potatoes and greens'),
('Healthy Balance', 'general_health', 'mediterranean', 2000, 100, 240, 70,
 'Mediterranean-style eating rich in vegetables, olive oil and whole grains.',
 'Breakfast: Labneh, whole-grain bread, cucumber and olives\nLunch: Lentil soup and fattoush\nSnack: Fresh fruit\nDinner: Grilled chicken with tabbouleh');

-- ---------- Progress records (member 1 = Ali, member 2 = Sara, member 3 = Omar) ----------
INSERT INTO progress_records (member_id, record_date, weight_kg, body_fat_pct, chest_cm, waist_cm, arms_cm, notes) VALUES
(1, '2026-06-01', 79.0, 18.5, 98.0, 84.0, 35.0, 'Starting point'),
(1, '2026-07-01', 80.4, 18.2, 99.5, 84.0, 35.6, 'Strength increasing'),
(1, '2026-08-01', 81.6, 17.9, 100.5, 84.5, 36.2, 'New bench PR 100 kg'),
(1, '2026-09-01', 82.5, 17.6, 101.5, 84.5, 36.8, NULL),
(1, '2026-10-01', 83.3, 17.4, 102.0, 85.0, 37.3, 'Feeling great'),
(1, '2026-11-01', 84.0, 17.2, 103.0, 85.0, 37.8, 'Bulk on track'),
(2, '2026-06-15', 78.0, 33.0, NULL, 92.0, NULL, 'Starting point'),
(2, '2026-07-15', 76.2, 32.0, NULL, 90.0, NULL, NULL),
(2, '2026-08-15', 74.8, 31.1, NULL, 88.5, NULL, 'Down 3 kg!'),
(2, '2026-09-15', 73.9, 30.5, NULL, 87.0, NULL, NULL),
(2, '2026-10-15', 72.5, 29.6, NULL, 86.0, NULL, 'Great consistency'),
(3, '2026-07-03', 96.0, 26.0, 110.0, 101.0, 40.0, 'Starting point'),
(3, '2026-08-03', 94.1, 24.8, 109.0, 98.0, 40.0, NULL),
(3, '2026-09-03', 92.5, 23.5, 108.5, 96.0, 39.8, NULL),
(3, '2026-10-03', 91.0, 22.4, 108.0, 94.0, 39.5, 'Visible abs coming');

-- ---------- Reviews ----------
INSERT INTO reviews (user_id, coach_id, rating, title, comment, status, created_at) VALUES
(2, 1, 5, 'Best gym in Beirut', 'Coach Mohamed Al Ajami completely changed my training. I gained 5 kg of quality muscle in five months and the AI plan keeps my nutrition on point.', 'approved', '2026-10-02 18:00:00'),
(3, 2, 5, 'Lost 5.5 kg and kept it off', 'Coach Mohamed Blaybel made fat loss feel easy. The functional classes are intense but fun, and tracking my weight on the dashboard keeps me motivated.', 'approved', '2026-10-20 09:30:00'),
(4, 1, 4, 'Premium equipment', 'Top quality equipment and a great atmosphere. Peak hours can get busy, but the staff are always helpful.', 'approved', '2026-09-12 21:10:00'),
(5, 2, 5, 'Feels like a luxury club', 'Clean, modern, and the coaches really care. The recovery zone is a game changer.', 'approved', '2026-10-28 07:45:00'),
(6, NULL, 4, 'Good start for beginners', 'I had never trained before. The beginner program and AI recommendations helped me build a routine.', 'pending', '2026-11-10 13:00:00');

-- ---------- Coach bookings ----------
INSERT INTO coach_bookings (coach_id, user_id, client_name, client_email, booking_date, booking_time, message, status) VALUES
(1, 2, 'Ali Hassan', 'member@elitegym.com', '2026-11-20', '18:00:00', 'Want to review my squat technique.', 'confirmed'),
(2, 6, 'Karim Saad', 'karim@example.com',  '2026-11-22', '10:00:00', 'First consultation for weight loss.', 'pending');

-- ---------- Contact messages ----------
INSERT INTO contact_messages (full_name, email, subject, message, is_read) VALUES
('Rami Daher', 'rami@example.com', 'Corporate membership', 'Hello, do you offer corporate packages for a team of 15 people?', 0),
('Maya Itani', 'maya@example.com', 'Opening hours on holidays', 'Will the gym be open during the national holiday?', 1);
