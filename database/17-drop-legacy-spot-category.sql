-- Kategorie spotów są od migracji 16 przechowywane w tabelach categories i spot_categories.
-- Stara kolumna spots.category dublowała te dane (redundancja), więc zostaje usunięta.
ALTER TABLE spots DROP COLUMN IF EXISTS category;
