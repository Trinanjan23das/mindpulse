-- MindPulse database schema — SHARED HOSTING VERSION
-- Use this file (not schema.sql) when importing via a free host's phpMyAdmin
-- (InfinityFree, 000webhost, etc). Those hosts already create the database
-- for you and don't allow CREATE DATABASE / USE from an import, so those two
-- lines are removed here. Everything else is identical to schema.sql.
--
-- Mental Health Self-Check & Resource Referral Platform — Team Lumen
--
-- Table <-> DFD data store mapping:
--   users              -> D1 User DB        (process 1.0 Manage Users)
--   chat_messages      -> part of 2.0 Self-Check & Resource Referral (AI Chat)
--   self_checks        -> D2 Self-Check DB  (process 2.0)
--   resources          -> D3 Resource DB    (process 2.0, 2.4 Recommend Resources)
--   progress_logs      -> D4 Progress DB    (process 3.0 Track Progress)
--   therapists         -> D5 Therapist DB   (process 4.0 Licensed Therapy)
--   therapist_slots    -> D5 Therapist DB   (availability, 4.2 Schedule Session)
--   bookings           -> process 4.0 Licensed Therapy (session records)


-- ===================================================================
-- D1: User DB  (1.0 Manage Users)
-- ===================================================================
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(120)        NOT NULL,
    email           VARCHAR(190)        NOT NULL UNIQUE,
    password_hash   VARCHAR(255)        NOT NULL,
    preferred_language VARCHAR(40)      DEFAULT 'English',
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    last_login_at   DATETIME            NULL
) ENGINE=InnoDB;

-- ===================================================================
-- Password resets (Forgot Password flow)
-- ===================================================================
CREATE TABLE IF NOT EXISTS password_resets (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    token           VARCHAR(64)         NOT NULL UNIQUE,
    expires_at      DATETIME            NOT NULL,
    used_at         DATETIME            NULL,
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_reset_token (token)
) ENGINE=InnoDB;

-- ===================================================================
-- AI Chat messages (part of process 2.0: 2.1 Start Conversation / 2.2 Analyse Sentiment)
-- ===================================================================
CREATE TABLE IF NOT EXISTS chat_messages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    sender          ENUM('user','assistant') NOT NULL,
    message         TEXT                NOT NULL,
    language        VARCHAR(40)         NULL,
    sentiment_label VARCHAR(20)         NULL,   -- positive / neutral / negative / distressed
    sentiment_score DECIMAL(4,3)        NULL,   -- -1.000 .. 1.000
    topic           VARCHAR(60)         NULL,   -- e.g. anxiety, sleep, academic_stress
    confidence      DECIMAL(4,3)        NULL,
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_chat_user_time (user_id, created_at)
) ENGINE=InnoDB;

-- ===================================================================
-- D2: Self-Check DB  (process 2.3 Evaluate Self-Check)
-- ===================================================================
CREATE TABLE IF NOT EXISTS self_checks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    age_group       VARCHAR(20)         NULL,  -- child/teen/young_adult/adult/midlife/senior
    -- raw answers stored as JSON so the questionnaire can evolve without a migration
    answers_json    JSON                NOT NULL,
    total_score     INT UNSIGNED        NOT NULL,
    concern_band    ENUM('low','mild','moderate','high') NOT NULL,
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_selfcheck_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_selfcheck_user_time (user_id, created_at)
) ENGINE=InnoDB;

-- ===================================================================
-- D3: Resource DB  (process 2.4 Recommend Resources)
-- ===================================================================
CREATE TABLE IF NOT EXISTS resources (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(160)        NOT NULL,
    category        VARCHAR(60)         NOT NULL,   -- anxiety, stress, sleep, academic, crisis, general
    concern_band    ENUM('low','mild','moderate','high','all') NOT NULL DEFAULT 'all',
    resource_type   ENUM('article','video','exercise','hotline','tool') NOT NULL DEFAULT 'article',
    summary         TEXT                NOT NULL,
    url             VARCHAR(500)        NULL,
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ===================================================================
-- D4: Progress DB  (process 3.0 Track Progress)
-- ===================================================================
CREATE TABLE IF NOT EXISTS progress_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    source          ENUM('self_check','chat_session','therapy_session') NOT NULL,
    source_id       INT UNSIGNED        NULL,     -- FK to self_checks.id / bookings.id, nullable for chat summaries
    mood_score      TINYINT             NULL,     -- -5..5 simple mood indicator for trend charting
    note            VARCHAR(255)        NULL,
    logged_at       DATETIME            DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_progress_user_time (user_id, logged_at)
) ENGINE=InnoDB;

-- ===================================================================
-- D5: Therapist DB  (process 4.1 Verify User & Provider / 4.2 Schedule Session)
-- ===================================================================
CREATE TABLE IF NOT EXISTS therapists (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(120)        NOT NULL,
    role            ENUM('psychologist','psychiatrist','counsellor') NOT NULL,
    specialization  VARCHAR(160)        NULL,
    bio             TEXT                NULL,
    email           VARCHAR(190)        NULL,
    is_verified     TINYINT(1)          NOT NULL DEFAULT 1,
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS therapist_slots (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    therapist_id    INT UNSIGNED        NOT NULL,
    slot_start      DATETIME            NOT NULL,
    slot_end        DATETIME            NOT NULL,
    is_booked       TINYINT(1)          NOT NULL DEFAULT 0,
    CONSTRAINT fk_slot_therapist FOREIGN KEY (therapist_id) REFERENCES therapists(id) ON DELETE CASCADE,
    INDEX idx_slot_therapist_time (therapist_id, slot_start)
) ENGINE=InnoDB;

-- ===================================================================
-- Bookings / sessions  (process 4.0 Licensed Therapy, end to end)
-- ===================================================================
CREATE TABLE IF NOT EXISTS bookings (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    therapist_id    INT UNSIGNED        NOT NULL,
    slot_id         INT UNSIGNED        NOT NULL UNIQUE,  -- UNIQUE enforces one booking per slot (no double-booking)
    status          ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    user_note       VARCHAR(255)        NULL,
    session_notes   TEXT                NULL,              -- 4.3 Conduct Session output
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    confirmed_at    DATETIME            NULL,
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_therapist FOREIGN KEY (therapist_id) REFERENCES therapists(id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_slot FOREIGN KEY (slot_id) REFERENCES therapist_slots(id) ON DELETE CASCADE,
    INDEX idx_booking_user (user_id)
) ENGINE=InnoDB;

-- ===================================================================
-- Seed data: resources (D3) and therapists/slots (D5) so the app is
-- demoable immediately after import.
-- ===================================================================

INSERT INTO resources (title, category, concern_band, resource_type, summary, url) VALUES
('Understanding Exam Stress', 'academic', 'mild', 'article', 'A short guide on why exam stress happens and simple ways to manage it before and during exams.', NULL),
('5-Minute Breathing Exercise', 'anxiety', 'all', 'exercise', 'A guided breathing exercise to calm the nervous system during moments of acute anxiety.', NULL),
('Improving Sleep Habits', 'sleep', 'mild', 'article', 'Practical tips for building a consistent, restful sleep routine as a student.', NULL),
('Grounding Technique (5-4-3-2-1)', 'anxiety', 'moderate', 'exercise', 'A sensory grounding exercise to help manage overwhelming thoughts or panic.', NULL),
('When to Talk to Someone', 'general', 'all', 'article', 'How to recognise when self-help isn\'t enough and it\'s time to reach out for professional support.', NULL),
('National Mental Health Helpline (Tele-MANAS)', 'crisis', 'high', 'hotline', 'Free, 24/7 government mental health helpline for India. Call 14416 or 1800-891-4416.', 'tel:14416'),
('Managing Academic Burnout', 'academic', 'moderate', 'article', 'Signs of burnout in students and strategies to recover a sustainable study routine.', NULL),
('Progressive Muscle Relaxation', 'stress', 'all', 'exercise', 'A step-by-step relaxation technique to release physical tension caused by stress.', NULL);

INSERT INTO therapists (full_name, role, specialization, bio, email) VALUES
('Dr. Ananya Sen', 'psychologist', 'Student anxiety & academic stress', 'Clinical psychologist with 8 years of experience supporting college students.', 'ananya.sen@example.com'),
('Dr. Rohit Verma', 'psychiatrist', 'Mood disorders', 'Psychiatrist specialising in mood and sleep-related concerns in young adults.', 'rohit.verma@example.com'),
('Ms. Priyanka Ghosh', 'counsellor', 'General counselling & peer relationships', 'Licensed counsellor focused on everyday stress, relationships and self-esteem.', 'priyanka.ghosh@example.com');

INSERT INTO therapist_slots (therapist_id, slot_start, slot_end) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR + INTERVAL 45 MINUTE),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 15 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 15 HOUR + INTERVAL 45 MINUTE),
(2, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 11 HOUR + INTERVAL 45 MINUTE),
(3, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 17 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 17 HOUR + INTERVAL 45 MINUTE),
(3, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 12 HOUR, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 12 HOUR + INTERVAL 45 MINUTE);
