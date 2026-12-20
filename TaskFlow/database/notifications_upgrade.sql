-- TaskFlow notification categories upgrade
-- Run this ONCE in phpMyAdmin after selecting the existing `taskflow` database.
ALTER TABLE notifications
    ADD COLUMN category VARCHAR(20) NOT NULL DEFAULT 'system' AFTER link;

UPDATE notifications
SET category = CASE
    WHEN LOWER(title) LIKE '%comment%' THEN 'comments'
    WHEN LOWER(title) LIKE '%task%' OR LOWER(title) LIKE '%deadline%' THEN 'tasks'
    WHEN LOWER(title) LIKE '%project%' THEN 'projects'
    WHEN LOWER(title) LIKE '%member%' OR LOWER(title) LIKE '%user%' OR LOWER(title) LIKE '%role%' OR LOWER(title) LIKE '%account%' THEN 'members'
    ELSE 'system'
END;

ALTER TABLE notifications
    ADD KEY idx_notifications_category (user_id, category, created_at);
