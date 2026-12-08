<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

/**
 * Wspólna baza repozytoriów: połączenie PDO, transakcje i odczyt list zapisanych w bazie jako JSON.
 */
abstract class Repository
{
    public function __construct(protected readonly PDO $database)
    {
    }

    /**
     * Wykonuje operację w jednej transakcji: zatwierdza ją po powrocie z funkcji, a przy wyjątku
     * wycofuje wszystkie zmiany i przekazuje wyjątek dalej. Operacja, która nic nie zmieniła
     * (np. zwraca false, bo wiersz nie istnieje), kończy się zatwierdzeniem pustej transakcji.
     *
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    protected function transaction(callable $operation): mixed
    {
        $this->database->beginTransaction();
        try {
            $result = $operation();
            $this->database->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Zamienia kolumnę z tablicą JSON (np. kategorie z widoku spot_overview) na listę tekstów.
     * Wartości niebędące tekstem i nieprawidłowy JSON dają pustą listę lub są pomijane.
     *
     * @return array<int, string>
     */
    protected static function decodeStringList(mixed $json): array
    {
        $decoded = is_string($json) ? json_decode($json, true) : null;

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}
