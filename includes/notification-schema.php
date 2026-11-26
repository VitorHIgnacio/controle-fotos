<?php
$db->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS request_notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        request_id INTEGER NOT NULL REFERENCES requests(id) ON DELETE CASCADE,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        event_type TEXT NOT NULL CHECK(event_type IN ('assigned','completed','approved')),
        read_at TEXT
    );
    CREATE INDEX IF NOT EXISTS idx_request_notifications_user ON request_notifications(user_id,id);
    CREATE INDEX IF NOT EXISTS idx_request_notifications_request ON request_notifications(request_id);

    CREATE TRIGGER IF NOT EXISTS notify_request_assigned
    AFTER INSERT ON requests
    BEGIN
        INSERT INTO request_notifications(request_id,user_id,event_type)
        VALUES(NEW.id,NEW.subcontractor_id,'assigned');
    END;

    CREATE TRIGGER IF NOT EXISTS notify_request_reassigned
    AFTER UPDATE OF subcontractor_id ON requests
    WHEN OLD.subcontractor_id <> NEW.subcontractor_id
    BEGIN
        DELETE FROM request_notifications
        WHERE request_id=NEW.id AND user_id=OLD.subcontractor_id;
        INSERT INTO request_notifications(request_id,user_id,event_type)
        VALUES(NEW.id,NEW.subcontractor_id,'assigned');
    END;

    CREATE TRIGGER IF NOT EXISTS notify_request_completed
    AFTER UPDATE OF status ON requests
    WHEN OLD.status='pending' AND NEW.status='done' AND NEW.review_status='pending'
    BEGIN
        INSERT INTO request_notifications(request_id,user_id,event_type)
        SELECT NEW.id,id,'completed' FROM users WHERE role='admin';
    END;

    CREATE TRIGGER IF NOT EXISTS notify_request_approved
    AFTER UPDATE OF review_status ON requests
    WHEN OLD.review_status<>'approved' AND NEW.review_status='approved'
    BEGIN
        INSERT INTO request_notifications(request_id,user_id,event_type)
        VALUES(NEW.id,NEW.subcontractor_id,'approved');
    END;
    SQL);
