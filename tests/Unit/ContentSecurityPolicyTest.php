<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ContentSecurityPolicy;
use PHPUnit\Framework\TestCase;

final class ContentSecurityPolicyTest extends TestCase
{
    public function testNonceIsRandomAndHasSixteenBytes(): void
    {
        $first = ContentSecurityPolicy::withRandomNonce()->nonce();
        $second = ContentSecurityPolicy::withRandomNonce()->nonce();

        self::assertNotSame($first, $second);
        self::assertSame(16, strlen((string) base64_decode($first, true)));
    }

    public function testScriptSourceAllowsTheNonceButNotInlineScriptsOrEval(): void
    {
        $policy = ContentSecurityPolicy::withRandomNonce();
        $scriptSource = self::directive($policy->headerValue(), 'script-src');

        self::assertStringContainsString("'nonce-" . $policy->nonce() . "'", $scriptSource);
        self::assertStringNotContainsString("'unsafe-inline'", $scriptSource);
        self::assertStringNotContainsString("'unsafe-eval'", $scriptSource);
    }

    public function testPageCannotBeFramedAndFormsPostOnlyToThisSite(): void
    {
        $header = ContentSecurityPolicy::withRandomNonce()->headerValue();

        self::assertSame("frame-ancestors 'none'", self::directive($header, 'frame-ancestors'));
        self::assertSame("form-action 'self'", self::directive($header, 'form-action'));
        self::assertSame("object-src 'none'", self::directive($header, 'object-src'));
    }

    private static function directive(string $header, string $name): string
    {
        foreach (explode('; ', $header) as $directive) {
            if (str_starts_with($directive, $name . ' ')) {
                return $directive;
            }
        }

        return '';
    }
}
