<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Controller\AppController;
use App\I18n\Translator;
use App\Repository\UserRepositoryInterface;
use App\Service\UserSession;

/**
 * Kontroler-atrapa dla testów routingu: zapisuje wywołane akcje i ich argumenty zamiast obsługiwać żądanie.
 * Sesja nie jest uruchamiana (UserSession::start() nie jest wywoływane), więc test nie dotyka $_SESSION.
 */
final class RecordingController extends AppController
{
    /** @var list<array{0: string, 1: list<int|string>}> */
    public array $calls = [];

    public static function create(UserRepositoryInterface $users): self
    {
        return new self(new UserSession($users), new Translator('pl', []), []);
    }

    public function index(): void
    {
        $this->calls[] = ['index', []];
    }

    public function show(int $id): void
    {
        $this->calls[] = ['show', [$id]];
    }

    public function category(string $category): void
    {
        $this->calls[] = ['category', [$category]];
    }

    public function save(): void
    {
        $this->calls[] = ['save', []];
    }
}
