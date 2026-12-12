<?php

declare(strict_types=1);

namespace App\Model;

/** Status uruchomienia zadania cyklicznego (kolumna maintenance_runs.status). */
enum MaintenanceStatus: string
{
    /** Zadanie trwa. Wiersz z tym statusem bez blokady w bazie oznacza przerwane uruchomienie. */
    case Running = 'running';
    case Succeeded = 'succeeded';
    /** Błąd albo plik, którego nie udało się usunąć. Pozostałe kroki zadania zostały wykonane. */
    case Failed = 'failed';
    /** Pominięte, bo poprzednie uruchomienie jeszcze trwa. */
    case Skipped = 'skipped';
}
