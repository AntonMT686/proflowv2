-- ============================================================
-- ALTER TABLE: Add template_path to design_document_templates
-- Run this ONLY if you already ran design_enhancement_migration.sql
-- ============================================================

-- Add template_path column
ALTER TABLE `design_document_templates`
ADD COLUMN `template_path` VARCHAR(500) DEFAULT NULL COMMENT 'Path to DOCX template file for OnlyOffice generation'
AFTER `sections`;

-- Update existing default template to point to new template file
UPDATE `design_document_templates`
SET `template_path` = 'web/uploads/designs/templates/DesignTemplate.docx'
WHERE `is_default` = 1 AND `template_path` IS NULL;
