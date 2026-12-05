-- SPDX-License-Identifier: AGPL-3.0-or-later | AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
-- hbp-contact: deleting the plugin deletes the inbox (deactivating it keeps everything)
DROP TABLE IF EXISTS contact_notes;
DROP TABLE IF EXISTS contact_inquiries;
