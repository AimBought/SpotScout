<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\HttpException;
use App\Repository\UserRepositoryInterface;
use App\Routing;
use App\Tests\Support\RecordingController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoutingTest extends TestCase
{
    private RecordingController $controller;
    private Routing $routing;

    protected function setUp(): void
    {
        $this->controller = RecordingController::create($this->createStub(UserRepositoryInterface::class));
        $this->routing = new Routing();
        $this->routing->get('/', $this->controller, 'index');
        $this->routing->get('/spot/details/{id:\d+}', $this->controller, 'show');
        $this->routing->get('/explore/category/{category:[a-z-]+}', $this->controller, 'category');
        $this->routing->post('/spot/save', $this->controller, 'save');
    }

    /** @param array{0: string, 1: list<int|string>} $expectedCall */
    #[DataProvider('matchingRouteProvider')]
    public function testMatchingRouteCallsTheActionWithTypedParameters(
        string $method,
        string $uri,
        array $expectedCall,
    ): void {
        $this->routing->dispatch($method, $uri);

        self::assertSame([$expectedCall], $this->controller->calls);
    }

    /** @return iterable<string, array{string, string, array{0: string, 1: list<int|string>}}> */
    public static function matchingRouteProvider(): iterable
    {
        yield 'strona główna' => ['GET', '/', ['index', []]];
        yield 'identyfikator jako int' => ['GET', '/spot/details/42', ['show', [42]]];
        yield 'query string pominięty' => ['GET', '/spot/details/42?ref=map', ['show', [42]]];
        yield 'HEAD korzysta z trasy GET' => ['HEAD', '/spot/details/5', ['show', [5]]];
        yield 'parametr tekstowy' => ['GET', '/explore/category/nature', ['category', ['nature']]];
        yield 'metoda małymi literami' => ['post', '/spot/save', ['save', []]];
    }

    #[DataProvider('notFoundProvider')]
    public function testUnknownPathGives404(string $uri): void
    {
        $exception = $this->dispatchExpectingError('GET', $uri);

        self::assertSame(404, $exception->getStatusCode());
        self::assertSame([], $this->controller->calls);
    }

    /** @return iterable<string, array{string}> */
    public static function notFoundProvider(): iterable
    {
        yield 'nieznana ścieżka' => ['/nie-istnieje'];
        yield 'wielka litera poza wzorcem' => ['/explore/category/Nature'];
        yield 'tekst zamiast liczby' => ['/spot/details/abc'];
        yield 'dodatkowy segment' => ['/spot/details/4/edit'];
    }

    public function testWrongMethodGives405WithAllowHeader(): void
    {
        $exception = $this->dispatchExpectingError('POST', '/spot/details/4');

        self::assertSame(405, $exception->getStatusCode());
        self::assertSame(['Allow' => 'GET, HEAD'], $exception->getHeaders());
        self::assertSame('error.method_not_allowed', $exception->getUserMessage()?->key);
        self::assertSame(['method' => 'POST'], $exception->getUserMessage()?->params);
    }

    public function testGetOnPostOnlyRouteAllowsOnlyPost(): void
    {
        $exception = $this->dispatchExpectingError('GET', '/spot/save');

        self::assertSame(['Allow' => 'POST'], $exception->getHeaders());
    }

    #[DataProvider('invalidIdProvider')]
    public function testInvalidIdentifierGives400(string $id): void
    {
        $exception = $this->dispatchExpectingError('GET', '/spot/details/' . $id);

        self::assertSame(400, $exception->getStatusCode());
        self::assertSame('error.invalid_route_id', $exception->getUserMessage()?->key);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidIdProvider(): iterable
    {
        yield 'zero' => ['0'];
        yield 'zera na początku' => ['007'];
        yield 'poza zakresem int' => ['99999999999999999999'];
    }

    private function dispatchExpectingError(string $method, string $uri): HttpException
    {
        try {
            $this->routing->dispatch($method, $uri);
        } catch (HttpException $exception) {
            return $exception;
        }
        self::fail('Oczekiwano HttpException dla ' . $method . ' ' . $uri);
    }
}
