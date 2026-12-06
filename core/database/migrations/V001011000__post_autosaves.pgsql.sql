-- SPDX-License-Identifier: AGPL-3.0-or-later | AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
-- ============================================================
-- HayabusaPress V001011000 (1.11.0) — editor autosave and save conflicts
--
-- The same two changes as the MySQL version; see its comments for the reasoning.
-- ============================================================
CREATE TABLE IF NOT EXISTS post_autosaves (
  post_id        INT          NOT NULL REFERENCES posts (id) ON DELETE CASCADE,
  user_id        INT          NOT NULL DEFAULT 0,      -- 0 = Super User (not in users, so no foreign key)
  form           TEXT         NOT NULL,                -- JSON: the editor form fields
  base_revision  INT          NULL,                    -- posts.edit_revision the form was based on
  saved_at       TIMESTAMP    NOT NULL,                -- UTC
  PRIMARY KEY (post_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_post_autosaves_user ON post_autosaves (user_id, saved_at);

ALTER TABLE posts ADD COLUMN IF NOT EXISTS edit_revision INT NOT NULL DEFAULT 0;  -- Moves on every change made by a person (save conflicts)
