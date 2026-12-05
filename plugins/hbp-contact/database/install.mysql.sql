-- SPDX-License-Identifier: AGPL-3.0-or-later | AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
-- hbp-contact: the inbox. Every accepted message is stored here; mail is sent as well when a
-- recipient is configured (CONTACT_MAIL_TO). Idempotent: run again on activation and by system:init.
CREATE TABLE IF NOT EXISTS contact_inquiries (
    id           INT           AUTO_INCREMENT PRIMARY KEY,
    lang         VARCHAR(5)    NOT NULL,
    name         VARCHAR(100)  NOT NULL,
    email        VARCHAR(255)  NOT NULL,
    message      TEXT          NOT NULL,
    status       VARCHAR(20)   NOT NULL DEFAULT 'new',      -- new / in_progress / done / spam
    mail_status  VARCHAR(10)   NOT NULL DEFAULT 'pending',  -- pending / sent / failed / skipped
    ip_address   VARCHAR(45)   NULL,
    created_at   DATETIME      NOT NULL,
    updated_at   DATETIME      NOT NULL,
    INDEX idx_contact_inquiries_status (status, id),
    INDEX idx_contact_inquiries_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Handling notes: appended only (never edited), so the history can be trusted. A status change is
-- a note too (status_from / status_to). user_id 0 is the Super User, who has no users row: no
-- foreign key, and the author's name is copied so the history stays readable after a user is deleted.
CREATE TABLE IF NOT EXISTS contact_notes (
    id           INT           AUTO_INCREMENT PRIMARY KEY,
    inquiry_id   INT           NOT NULL,
    user_id      INT           NOT NULL,
    author_name  VARCHAR(255)  NOT NULL,
    body         TEXT          NOT NULL,
    status_from  VARCHAR(20)   NULL,
    status_to    VARCHAR(20)   NULL,
    created_at   DATETIME      NOT NULL,
    INDEX idx_contact_notes_inquiry (inquiry_id, id),
    CONSTRAINT fk_contact_notes_inquiry FOREIGN KEY (inquiry_id) REFERENCES contact_inquiries (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
