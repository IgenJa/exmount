-- Exmount telepítő séma
-- Importálás: phpMyAdmin, karakterkódolás utf8mb4.
-- Üres adatbázisba töltse. Az első adminisztrátort a telepites.php hozza létre.

SET NAMES utf8mb4 COLLATE utf8mb4_hungarian_ci;
SET time_zone = '+01:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS attendance_records;
DROP TABLE IF EXISTS training_registration_participants;
DROP TABLE IF EXISTS training_registrations;
DROP TABLE IF EXISTS training_session_age_groups;
DROP TABLE IF EXISTS program_registration_participants;
DROP TABLE IF EXISTS program_registrations;
DROP TABLE IF EXISTS program_age_groups;
DROP TABLE IF EXISTS promotional_programs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS email_logs;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS rate_limits;
DROP TABLE IF EXISTS faq_items;
DROP TABLE IF EXISTS faq_categories;
DROP TABLE IF EXISTS pricing_items;
DROP TABLE IF EXISTS pricing_categories;
DROP TABLE IF EXISTS instructor_profiles;
DROP TABLE IF EXISTS training_sessions;
DROP TABLE IF EXISTS age_groups;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS site_content;
DROP TABLE IF EXISTS site_settings;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'instructor') NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(40) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE instructor_profiles (
    user_id INT UNSIGNED NOT NULL,
    photo_path VARCHAR(255) NULL,
    short_intro TEXT NULL,
    experience TEXT NULL,
    qualifications TEXT NULL,
    specializations TEXT NULL,
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE age_groups (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_age_groups_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE training_sessions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    session_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    instructor_id INT UNSIGNED NULL,
    skill_level ENUM('kezdo', 'kozephalado', 'halado', 'vegyes') NOT NULL,
    target_audience ENUM('gyerek', 'felnott', 'vegyes') NOT NULL,
    max_participants INT UNSIGNED NOT NULL,
    fee_amount DECIMAL(10,2) NULL,
    location VARCHAR(255) NULL,
    registration_deadline DATETIME NULL,
    cancellation_deadline DATETIME NULL,
    registration_enabled TINYINT(1) NOT NULL DEFAULT 0,
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    show_on_homepage TINYINT(1) NOT NULL DEFAULT 0,
    show_instructor_publicly TINYINT(1) NOT NULL DEFAULT 1,
    internal_notes TEXT NULL,
    status ENUM('piszkozat', 'meghirdetve', 'oktatohoz_rendelve', 'teljesitve', 'lemondva') NOT NULL DEFAULT 'piszkozat',
    cancellation_reason TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_training_public (is_public, status, session_date),
    KEY idx_training_home (show_on_homepage, session_date),
    KEY idx_training_instructor_date (instructor_id, session_date, start_time, end_time),
    KEY idx_training_status_date (status, session_date, start_time),
    CONSTRAINT fk_training_instructor FOREIGN KEY (instructor_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_training_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE training_session_age_groups (
    training_session_id INT UNSIGNED NOT NULL,
    age_group_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (training_session_id, age_group_id),
    CONSTRAINT fk_tsag_session FOREIGN KEY (training_session_id) REFERENCES training_sessions (id) ON DELETE CASCADE,
    CONSTRAINT fk_tsag_age FOREIGN KEY (age_group_id) REFERENCES age_groups (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE training_registrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    training_session_id INT UNSIGNED NOT NULL,
    reference_code VARCHAR(24) NOT NULL,
    contact_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    participant_count INT UNSIGNED NOT NULL,
    comments TEXT NULL,
    privacy_accepted_at DATETIME NOT NULL,
    status ENUM('aktiv', 'lemondva') NOT NULL DEFAULT 'aktiv',
    cancel_token_hash CHAR(64) NULL,
    cancelled_at DATETIME NULL,
    cancellation_source ENUM('participant', 'admin') NULL,
    source ENUM('online', 'manual') NOT NULL DEFAULT 'online',
    created_by INT UNSIGNED NULL,
    anonymized_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_training_reg_ref (reference_code),
    UNIQUE KEY uq_training_reg_token (cancel_token_hash),
    KEY idx_training_reg_session (training_session_id, status),
    KEY idx_training_reg_email (email),
    CONSTRAINT fk_training_reg_session FOREIGN KEY (training_session_id) REFERENCES training_sessions (id) ON DELETE RESTRICT,
    CONSTRAINT fk_training_reg_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE training_registration_participants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    registration_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    age_group_id INT UNSIGNED NULL,
    is_child TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_trp_registration (registration_id),
    CONSTRAINT fk_trp_registration FOREIGN KEY (registration_id) REFERENCES training_registrations (id) ON DELETE CASCADE,
    CONSTRAINT fk_trp_age FOREIGN KEY (age_group_id) REFERENCES age_groups (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE attendance_records (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    registration_participant_id INT UNSIGNED NOT NULL,
    training_session_id INT UNSIGNED NOT NULL,
    status ENUM('jelen', 'hianyzott') NOT NULL,
    recorded_by INT UNSIGNED NULL,
    recorded_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_participant (registration_participant_id),
    KEY idx_attendance_session (training_session_id),
    CONSTRAINT fk_attendance_participant FOREIGN KEY (registration_participant_id) REFERENCES training_registration_participants (id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_session FOREIGN KEY (training_session_id) REFERENCES training_sessions (id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_user FOREIGN KEY (recorded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE promotional_programs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    program_type ENUM('program', 'esemeny') NOT NULL DEFAULT 'program',
    cover_image VARCHAR(255) NULL,
    short_description VARCHAR(600) NOT NULL,
    full_description TEXT NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    location VARCHAR(255) NULL,
    fee_amount DECIMAL(10,2) NULL,
    max_participants INT UNSIGNED NOT NULL,
    registration_deadline DATETIME NULL,
    cancellation_deadline DATETIME NULL,
    registration_enabled TINYINT(1) NOT NULL DEFAULT 0,
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    show_on_homepage TINYINT(1) NOT NULL DEFAULT 0,
    target_audience ENUM('gyerek', 'felnott', 'vegyes') NOT NULL DEFAULT 'vegyes',
    status ENUM('piszkozat', 'publikalt', 'archivalt', 'lemondva') NOT NULL DEFAULT 'piszkozat',
    cancellation_reason TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_program_public (is_public, status, starts_at),
    KEY idx_program_home (show_on_homepage, program_type, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE program_age_groups (
    program_id INT UNSIGNED NOT NULL,
    age_group_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (program_id, age_group_id),
    CONSTRAINT fk_pag_program FOREIGN KEY (program_id) REFERENCES promotional_programs (id) ON DELETE CASCADE,
    CONSTRAINT fk_pag_age FOREIGN KEY (age_group_id) REFERENCES age_groups (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE program_registrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    program_id INT UNSIGNED NOT NULL,
    reference_code VARCHAR(24) NOT NULL,
    contact_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    participant_count INT UNSIGNED NOT NULL,
    comments TEXT NULL,
    privacy_accepted_at DATETIME NOT NULL,
    status ENUM('aktiv', 'lemondva') NOT NULL DEFAULT 'aktiv',
    cancel_token_hash CHAR(64) NULL,
    cancelled_at DATETIME NULL,
    cancellation_source ENUM('participant', 'admin') NULL,
    source ENUM('online', 'manual') NOT NULL DEFAULT 'online',
    created_by INT UNSIGNED NULL,
    anonymized_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_program_reg_ref (reference_code),
    UNIQUE KEY uq_program_reg_token (cancel_token_hash),
    KEY idx_program_reg_program (program_id, status),
    CONSTRAINT fk_program_reg_program FOREIGN KEY (program_id) REFERENCES promotional_programs (id) ON DELETE RESTRICT,
    CONSTRAINT fk_program_reg_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE program_registration_participants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    registration_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    age_group_id INT UNSIGNED NULL,
    is_child TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_prp_registration (registration_id),
    CONSTRAINT fk_prp_registration FOREIGN KEY (registration_id) REFERENCES program_registrations (id) ON DELETE CASCADE,
    CONSTRAINT fk_prp_age FOREIGN KEY (age_group_id) REFERENCES age_groups (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE pricing_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE pricing_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    description TEXT NULL,
    price_amount DECIMAL(10,2) NULL,
    price_label VARCHAR(120) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_price_category (category_id, sort_order),
    CONSTRAINT fk_price_category FOREIGN KEY (category_id) REFERENCES pricing_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE faq_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE faq_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_faq_category (category_id, sort_order),
    CONSTRAINT fk_faq_category FOREIGN KEY (category_id) REFERENCES faq_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    privacy_accepted_at DATETIME NOT NULL,
    status ENUM('uj', 'olvasott', 'archivalt') NOT NULL DEFAULT 'uj',
    ip_hash CHAR(64) NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_messages_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    notification_type VARCHAR(60) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    link_url VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE announcements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_announcements_active (is_active, created_at),
    CONSTRAINT fk_announcements_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    user_role VARCHAR(20) NULL,
    action_type VARCHAR(60) NOT NULL,
    entity_type VARCHAR(40) NULL,
    entity_id INT UNSIGNED NULL,
    description VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_activity_created (created_at),
    KEY idx_activity_action (action_type, created_at),
    KEY idx_activity_user (user_id, created_at),
    KEY idx_activity_entity (entity_type, entity_id),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE site_content (
    content_key VARCHAR(80) NOT NULL,
    content_value MEDIUMTEXT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (content_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE site_settings (
    setting_key VARCHAR(80) NOT NULL,
    setting_value TEXT NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE email_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient VARCHAR(190) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    status ENUM('sent', 'failed') NOT NULL,
    error_message VARCHAR(500) NULL,
    related_type VARCHAR(40) NULL,
    related_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_email_logs_created (created_at),
    KEY idx_email_logs_related (related_type, related_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_login_attempts (email, ip_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

CREATE TABLE rate_limits (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    action_key VARCHAR(40) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_rate_limits (action_key, ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

INSERT INTO age_groups (name, sort_order) VALUES
('5–8 éves', 1),
('8–12 éves', 2),
('12–18 éves', 3);

INSERT INTO pricing_categories (name, sort_order, is_visible) VALUES
('Egyéni edzések', 1, 1),
('Csoportos edzések', 2, 1),
('Gyerekedzések', 3, 1),
('Felnőttedzések', 4, 1),
('Bérletek', 5, 1),
('Speciális programok', 6, 1);

INSERT INTO pricing_items (category_id, name, description, price_amount, price_label, sort_order, is_visible)
SELECT id, 'Minta tétel', 'Helykitöltő leírás. Cserélje ki a valós ajánlatra az adminisztrációs felületen. A díj szándékosan nincs kitöltve.', NULL, 'Ár megadása szükséges', 1, 1
FROM pricing_categories;

INSERT INTO faq_categories (name, sort_order, is_visible) VALUES
('Jelentkezés', 1, 1),
('Edzések', 2, 1),
('Adatkezelés', 3, 1);

INSERT INTO faq_items (category_id, question, answer, sort_order, is_published) VALUES
(1, 'Kell felhasználói fiók a jelentkezéshez?', 'Nem. Az edzésre és a programokra vendégként, fiók létrehozása nélkül lehet jelentkezni. A visszaigazoló e-mail tartalmazza a hivatkozási számot és a lemondási hivatkozást.', 1, 1),
(1, 'Hogyan mondhatom le a jelentkezést?', 'A visszaigazoló e-mailben található egyedi lemondási hivatkozást kell megnyitni, majd megerősíteni a lemondást. Erre csak a megadott lemondási határidőig van lehetőség. A határidő után az adminisztrátor tud segíteni.', 2, 1),
(1, 'Hány helyet foglal egy jelentkezés?', 'Annyi helyet, ahány résztvevőt megad. Három résztvevő három helyet foglal. Lemondáskor ugyanennyi hely szabadul fel.', 3, 1),
(2, 'Mit jelent, hogy egy edzés betelt?', 'Ha az aktív jelentkezések létszáma elérte a maximális létszámot, új jelentkezés nem rögzíthető. A lemondott jelentkezések helye újra elérhető, amíg a jelentkezés nyitva van.', 1, 1),
(2, 'Láthatom, ki az oktató?', 'Az oktató neve akkor jelenik meg, ha az adminisztrátor nyilvánosan is megjeleníti. Az oktató telefonszáma és e-mail címe a nyilvános oldalon nem látható.', 2, 1),
(3, 'Milyen adatot adok meg egy gyermekedzésnél?', 'A szülő vagy gondviselő nevét, e-mail címét és telefonszámát, valamint a gyermek nevét és életkori csoportját. A gyermek saját elérhetőségét nem kérjük.', 1, 1);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('allow_registration_without_instructor', '0'),
('instructor_release_hours', '24'),
('data_retention_months', '24'),
('few_places_threshold', '3'),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_encryption', 'tls'),
('mail_from', ''),
('mail_from_name', 'Exmount Síiskola'),
('notify_admin_email', '');

INSERT INTO site_content (content_key, content_value, updated_at) VALUES
('hero_kicker', 'Síiskola', NOW()),
('hero_title', 'Exmount Síiskola', NOW()),
('hero_text', 'Ez a nyitószöveg helykitöltő. Cserélje ki a valós bemutatkozásra az adminisztrációs felület Weboldal tartalma menüpontjában.', NOW()),
('hero_image', '', NOW()),
('intro_title', 'Bemutatkozás', NOW()),
('intro_text', 'Ez a bemutatkozó bekezdés helykitöltő. Ide kerülhet az Exmount rövid ismertetője. Ne használjon kitalált cégtörténetet: a szöveget a tényleges információkkal kell lecserélni.', NOW()),
('benefit_1_title', 'Előny címe', NOW()),
('benefit_1_text', 'Helykitöltő. Cserélje ki az első előny rövid leírására.', NOW()),
('benefit_2_title', 'Előny címe', NOW()),
('benefit_2_text', 'Helykitöltő. Cserélje ki a második előny rövid leírására.', NOW()),
('benefit_3_title', 'Előny címe', NOW()),
('benefit_3_text', 'Helykitöltő. Cserélje ki a harmadik előny rövid leírására.', NOW()),
('benefit_4_title', 'Előny címe', NOW()),
('benefit_4_text', 'Helykitöltő. Cserélje ki a negyedik előny rövid leírására.', NOW()),
('cta_trainings', 'Edzések megtekintése', NOW()),
('cta_register', 'Jelentkezés edzésre', NOW()),
('cta_programs', 'Aktuális programjaink', NOW()),
('cta_about', 'Ismerj meg minket', NOW()),
('cta_contact', 'Kapcsolatfelvétel', NOW()),
('about_title', 'Rólunk', NOW()),
('about_intro', 'Ez a rólunk oldal bevezetője. Helykitöltő szöveg, a valós bemutatkozás még nincs megadva.', NOW()),
('about_mission_title', 'Küldetés és értékek', NOW()),
('about_mission', 'Helykitöltő. Ide kerül a küldetés és az értékek leírása, ha az üzemeltető megadja.', NOW()),
('about_philosophy_title', 'Edzésfilozófia', NOW()),
('about_philosophy', 'Helykitöltő. Ide kerül az edzésfilozófia, ha az üzemeltető megadja.', NOW()),
('footer_text', 'Exmount Síiskola. A lábléc szövege az adminisztrációs felületen szerkeszthető.', NOW()),
('contact_address', '[Cím megadása szükséges]', NOW()),
('contact_phone', '[Telefonszám megadása szükséges]', NOW()),
('contact_email', '[E-mail cím megadása szükséges]', NOW()),
('contact_hours', '[Nyitvatartás megadása szükséges]', NOW()),
('social_facebook', '', NOW()),
('social_instagram', '', NOW()),
('social_youtube', '', NOW()),
('social_tiktok', '', NOW()),
('map_embed_url', '', NOW()),
('meta_home_title', 'Exmount Síiskola', NOW()),
('meta_home_description', 'Az Exmount Síiskola edzései, programjai és jelentkezés. A bemutatkozó leírás még helykitöltő.', NOW()),
('meta_trainings_title', 'Edzések', NOW()),
('meta_trainings_description', 'Meghirdetett edzések, szabad helyek és online jelentkezés.', NOW()),
('meta_pricing_title', 'Árlista', NOW()),
('meta_pricing_description', 'Edzések és programok díjai. A konkrét árak megadása még szükséges.', NOW()),
('meta_about_title', 'Rólunk', NOW()),
('meta_about_description', 'Az Exmount bemutatkozása és az oktatók.', NOW()),
('meta_faq_title', 'Gyakran ismételt kérdések', NOW()),
('meta_faq_description', 'Válaszok a jelentkezéssel, az edzésekkel és az adatkezeléssel kapcsolatban.', NOW()),
('meta_contact_title', 'Kapcsolat', NOW()),
('meta_contact_description', 'Az Exmount elérhetőségei és üzenetküldés.', NOW()),
('meta_privacy_title', 'Adatkezelési tájékoztató', NOW()),
('meta_privacy_description', 'Tájékoztató a jelentkezés és a kapcsolatfelvétel során kezelt adatokról. Közzététel előtt ellenőrizendő sablon.', NOW()),
('privacy_policy', 'ADATKEZELÉSI TÁJÉKOZTATÓ – SABLON\n\nEz a szöveg helykitöltő. Közzététel előtt cserélje ki a szervezet tényleges adatkezelési tájékoztatójára. A sablon nem jogi tanács, és nem állítja, hogy az oldal megfelel a GDPR előírásainak.\n\n1. Az adatkezelő\nAz adatkezelő megnevezése, címe és elérhetősége a Kapcsolat oldalon és az adminisztrációs felületen megadott adat. Ezek megadása még szükséges.\n\n2. Kezelt adatok\nEdzésre vagy programra jelentkezéskor a kapcsolattartó neve, e-mail címe, telefonszáma, a résztvevők száma és neve, gyermek esetén az életkori csoport, valamint az önként megadott megjegyzés kerül rögzítésre. Gyermek saját e-mail címét és telefonszámát nem kérjük, ha a szülő vagy gondviselő elérhetősége elegendő.\nKapcsolati űrlapon a név, az e-mail cím, a tárgy és az üzenet kerül mentésre.\n\n3. Az adatkezelés célja\nA jelentkezés rögzítése, a létszám kezelése, a visszaigazolás, a lemondás, az oktatás megszervezése és a megkeresések megválaszolása.\n\n4. Megőrzés\nA megőrzési idő az adminisztrációs beállításokban szerepel. A lejárt személyes adatok anonimizálását az adminisztrátor indítja el, automatikus háttérfolyamat nem fut.\n\n5. Hozzáférés\nAz adatokhoz az adminisztrátorok férnek hozzá. Az oktató csak a saját edzésének megtartásához szükséges résztvevői adatokat látja. Az oktató privát elérhetősége a nyilvános oldalon nem jelenik meg.\n\n6. Az érintett kérései\nTájékoztatást, helyesbítést vagy törlést a kapcsolati e-mail címen lehet kérni. Az adminisztrátor a jelentkezést anonimizálhatja, a kapcsolati üzenetet pedig törölheti.\n\n7. Hozzájárulás\nA jelentkezési és a kapcsolati űrlap elküldése előtt a tájékoztató elfogadása kötelező. Az elfogadás időpontját a rendszer tárolja.', NOW());
