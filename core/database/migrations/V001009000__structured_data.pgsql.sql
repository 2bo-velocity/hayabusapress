-- SPDX-License-Identifier: AGPL-3.0-or-later | AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
-- ============================================================
-- HayabusaPress V001009000 (1.9.0) — structured data from plugins
--
-- The same change as the MySQL version; see its comments for the reasoning.
-- ============================================================
ALTER TABLE posts ADD COLUMN IF NOT EXISTS structured_data TEXT NULL;  -- JSON-LD from plugins, rendered on save
