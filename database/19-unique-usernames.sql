-- Nazwa użytkownika służy też jako login (logowanie e-mailem albo nazwą), więc musi być
-- unikalna bez względu na wielkość liter, tak jak e-mail. Bez tego konta „anna” i „Anna”
-- mogły istnieć równocześnie, a logowanie nazwą trafiało na przypadkowe z nich.
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM users GROUP BY LOWER(name) HAVING COUNT(*) > 1) THEN
        RAISE EXCEPTION 'W tabeli users są nazwy różniące się tylko wielkością liter. Zmień je przed migracją. Lista: SELECT LOWER(name), COUNT(*) FROM users GROUP BY 1 HAVING COUNT(*) > 1;';
    END IF;
END $$;

CREATE UNIQUE INDEX IF NOT EXISTS users_name_lower_unique_idx ON users (LOWER(name));
