-- SPDX-License-Identifier: AGPL-3.0-or-later | AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
-- ============================================================
-- HayabusaPress V001011000 (1.11.0) — editor autosave and save conflicts
--
--   1. post_autosaves: what the editor form held, saved every few seconds while writing. One row per
--      post and person (Super User = 0), so two people never overwrite each other's autosave. The
--      post itself is not touched: nothing is rendered, purged or published by an autosave. The row
--      goes when that person saves the post, discards it, or the post is deleted.
--   2. posts.edit_revision: a counter that moves only when someone changes the post (a save, trash
--      and restore, scheduled publishing, series reordering). A save sends the revision its form was
--      based on; if the post moved on in the meantime, the save is refused and the form kept as an
--      autosave instead of overwriting the other person's work. updated_at cannot do this: on MySQL
--      it also moves when a comment is approved or a cache column is refreshed.
-- ============================================================
CREATE TABLE IF NOT EXISTS `post_autosaves` (
  `post_id`        INT UNSIGNED  NOT NULL,
  `user_id`        INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT '0 = Super User (not in users, so no foreign key)',
  `form`           MEDIUMTEXT    NOT NULL COMMENT 'JSON: the editor form fields',
  `base_revision`  INT UNSIGNED  NULL DEFAULT NULL COMMENT 'posts.edit_revision the form was based on',
  `saved_at`       DATETIME      NOT NULL COMMENT 'UTC',
  PRIMARY KEY (`post_id`, `user_id`),
  KEY `idx_post_autosaves_user` (`user_id`, `saved_at`),
  CONSTRAINT `fk_post_autosaves_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `posts` ADD COLUMN `edit_revision` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Moves on every change made by a person (save conflicts)' AFTER `deleted_at`;
