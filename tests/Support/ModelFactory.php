<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Model\Report;
use App\Model\Spot;
use App\Model\User;
use DateTimeImmutable;

/**
 * Obiekty modeli do testów z sensownymi wartościami domyślnymi: test podaje tylko pola, które sprawdza.
 */
final class ModelFactory
{
    public static function user(int $id = 3, string $role = User::ROLE_USER): User
    {
        return new User($id, 'user' . $id, 'user' . $id . '@example.com', null, $role);
    }

    /**
     * @param array{
     *     id?: int,
     *     title?: string,
     *     status?: string,
     *     userId?: ?int,
     *     categories?: array<int, string>,
     *     upvotes?: int,
     *     imagePath?: ?string,
     * } $fields
     */
    public static function spot(array $fields = []): Spot
    {
        // array_key_exists, a nie ??: jawnie podane null (spot bez zdjęcia albo bez autora) ma zostać null.
        $imagePath = array_key_exists('imagePath', $fields) ? $fields['imagePath'] : '/uploads/spots/cover.jpg';

        return new Spot(
            $fields['id'] ?? 7,
            $fields['title'] ?? 'Stara hala',
            'Opis spotu',
            $fields['status'] ?? Spot::STATUS_APPROVED,
            null,
            new DateTimeImmutable('2026-10-04 08:15:00+02:00'),
            50.0389,
            19.9136,
            $fields['categories'] ?? ['Industrial', 'Urban'],
            $imagePath,
            $imagePath,
            array_key_exists('userId', $fields) ? $fields['userId'] : 5,
            'autor',
            null,
            $fields['upvotes'] ?? 2,
        );
    }

    public static function report(string $type): Report
    {
        return new Report(
            1,
            7,
            3,
            $type,
            'Opis problemu',
            'pending',
            new DateTimeImmutable('2026-11-01 10:00:00+01:00'),
            'Stara hala',
            5,
            'user3',
            ['Industrial'],
            50.0389,
            19.9136,
            null,
            null,
            [],
        );
    }
}
