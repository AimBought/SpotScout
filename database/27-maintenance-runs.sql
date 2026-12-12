-- Historia zadań cyklicznych (bin/cleanup.php uruchamiany przez usługę scheduler). Migrację można uruchomić ponownie.
--
-- Każde uruchomienie zapisuje wiersz: start ze statusem running, a na końcu status i wynik w JSON
-- (liczby usuniętych wierszy i plików, pliki, których nie udało się usunąć, komunikat błędu).
-- Uruchomienie pominięte, bo poprzednie jeszcze trwa, zapisuje status skipped.
-- Wiersze starsze niż 90 dni usuwa samo zadanie czyszczenia.
CREATE TABLE IF NOT EXISTS maintenance_runs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    task VARCHAR(64) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'running',
    started_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at TIMESTAMPTZ,
    result JSONB NOT NULL DEFAULT '{}'::jsonb,
    CONSTRAINT maintenance_runs_task_format CHECK (task ~ '^[a-z][a-z_]*$'),
    CONSTRAINT maintenance_runs_status_check CHECK (status IN ('running', 'succeeded', 'failed', 'skipped')),
    -- Tylko trwające uruchomienie nie ma czasu zakończenia, a zakończenie nie może być przed startem.
    CONSTRAINT maintenance_runs_finished_check CHECK (
        (status = 'running') = (finished_at IS NULL) AND (finished_at IS NULL OR finished_at >= started_at)
    ),
    CONSTRAINT maintenance_runs_result_object CHECK (jsonb_typeof(result) = 'object')
);

COMMENT ON TABLE maintenance_runs IS
    'Historia zadań cyklicznych: status i wynik każdego uruchomienia; wiersze starsze niż 90 dni są usuwane.';
COMMENT ON COLUMN maintenance_runs.task IS 'Nazwa zadania, np. cleanup (bin/cleanup.php).';
COMMENT ON COLUMN maintenance_runs.status IS
    'running (trwa albo przerwane), succeeded, failed (błąd lub plik, którego nie udało się usunąć), skipped.';
COMMENT ON COLUMN maintenance_runs.result IS
    'Wynik jako obiekt JSON, np. {"login_attempts_deleted": 3, "orphan_files_deleted": 2, "failed_files": []}.';

-- Ostatnie uruchomienia zadania (podgląd wyników) i usuwanie starych wierszy.
CREATE INDEX IF NOT EXISTS maintenance_runs_task_started_idx ON maintenance_runs (task, started_at DESC);
CREATE INDEX IF NOT EXISTS maintenance_runs_started_idx ON maintenance_runs (started_at);
