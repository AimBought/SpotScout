<?php

declare(strict_types=1);

namespace App\Tests\Unit\View;

use App\View\FormErrors;
use PHPUnit\Framework\TestCase;

final class FormErrorsTest extends TestCase
{
    public function testInvalidFieldGetsAriaAttributesWithTheErrorFirst(): void
    {
        $errors = new FormErrors(['title' => 'Podaj nazwę spotu.']);

        self::assertTrue($errors->has('title'));
        self::assertSame(
            ' aria-invalid="true" aria-describedby="title-error title-counter"',
            $errors->attributes('title', 'title-counter'),
        );
    }

    public function testValidFieldKeepsOnlyItsDescriptions(): void
    {
        $errors = new FormErrors(['title' => 'Podaj nazwę spotu.']);

        self::assertFalse($errors->has('description'));
        self::assertSame(
            ' aria-describedby="description-counter"',
            $errors->attributes('description', 'description-counter'),
        );
        self::assertSame('', $errors->attributes('description'));
        self::assertSame('', $errors->message('description'));
    }

    public function testMessageIsEscaped(): void
    {
        $errors = new FormErrors(['bio' => '<script>alert("x")</script>']);

        self::assertSame(
            '<p class="field-error" id="bio-error">&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;</p>',
            $errors->message('bio'),
        );
    }

    public function testFieldsetGetsOnlyDescribedBy(): void
    {
        $errors = new FormErrors(['categories' => 'Wybierz kategorię.']);

        self::assertSame(' aria-describedby="categories-error"', $errors->describedBy('categories'));
    }
}
