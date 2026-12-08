<?php

declare(strict_types=1);

namespace App;

use App\Controller\AppController;
use App\Exception\HttpException;

/**
 * Router HTTP oparty na wyrażeniach regularnych.
 *
 * Trasa łączy metodę HTTP, wzorzec ścieżki i akcję kontrolera. Segment ścieżki może być:
 * - stały, np. `/explore`;
 * - parametrem z własnym wyrażeniem regularnym, np. `{category:[a-z-]+}`;
 * - parametrem liczbowym `{id:\d+}` (zapis skrócony: `{id}`). Taki parametr jest walidowany
 *   jako liczba całkowita ≥ 1 i przekazywany do akcji jako `int`. Pozostałe parametry
 *   trafiają do akcji jako tekst.
 *
 * Router nie generuje odpowiedzi błędów samodzielnie. Zgłasza HttpException,
 * którą Front Controller zamienia na stronę błędu lub JSON.
 */
final class Routing
{
    private const INTEGER_PATTERN = '\d+';

    /**
     * @var array<int, array{
     *     method: string,
     *     regex: string,
     *     parameters: array<string, string>,
     *     controller: AppController,
     *     action: string,
     * }>
     */
    private array $routes = [];

    /** Rejestruje trasę dla żądań GET (obsługuje też HEAD). */
    public function get(string $path, AppController $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    /** Akcje zmieniające dane mają wyłącznie trasy POST, więc nie wywoła ich link, prefetch ani robot wyszukiwarki. */
    public function post(string $path, AppController $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    /**
     * Dopasowuje żądanie do zarejestrowanych tras i wywołuje akcję kontrolera.
     *
     * @param string $method Metoda HTTP, np. 'GET'
     * @param string $uri    Pełny URI żądania, np. '/spot/details/3?ref=map'
     *
     * @throws HttpException 404, gdy żadna trasa nie pasuje do ścieżki;
     *                       405, gdy ścieżka istnieje tylko dla innej metody;
     *                       400, gdy identyfikator w ścieżce jest nieprawidłowy
     */
    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        // HEAD to GET bez treści odpowiedzi, więc korzysta z tych samych tras.
        $routeMethod = $method === 'HEAD' ? 'GET' : $method;
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        // Metody tras, których wzorzec pasuje do ścieżki, ale metoda jest inna (do odpowiedzi 405).
        $allowedMethods = [];
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }
            if ($route['method'] !== $routeMethod) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            $route['controller']->{$route['action']}(...$this->extractParameters($route['parameters'], $matches));

            return;
        }

        throw $allowedMethods === [] ? new HttpException(404) : self::methodNotAllowed($method, $allowedMethods);
    }

    /**
     * Błąd 405 z nagłówkiem Allow, który wymienia metody obsługiwane pod tym adresem.
     *
     * @param array<int, string> $allowedMethods
     */
    private static function methodNotAllowed(string $method, array $allowedMethods): HttpException
    {
        if (in_array('GET', $allowedMethods, true)) {
            $allowedMethods[] = 'HEAD';
        }

        return new HttpException(
            405,
            'Ten adres nie obsługuje metody ' . $method . '.',
            ['Allow' => implode(', ', array_unique($allowedMethods))],
        );
    }

    private function add(string $method, string $path, AppController $controller, string $action): void
    {
        [$regex, $parameters] = $this->compile($path);
        $this->routes[] = [
            'method' => $method,
            'regex' => $regex,
            'parameters' => $parameters,
            'controller' => $controller,
            'action' => $action,
        ];
    }

    /**
     * Zamienia wzorzec ścieżki na wyrażenie regularne z nazwanymi grupami.
     *
     * Przykład: '/spot/details/{id:\d+}' → '~^/spot/details/(?P<id>\d+)$~'
     *
     * @return array{0: string, 1: array<string, string>} Wyrażenie regularne i wzorce parametrów (nazwa => regex)
     */
    private function compile(string $path): array
    {
        $parameters = [];
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if (preg_match('~^\{([a-zA-Z_]\w*)(?::(.+))?\}$~', $segment, $placeholder) === 1) {
                $name = $placeholder[1];
                $parameters[$name] = $placeholder[2] ?? self::INTEGER_PATTERN;
                $segments[] = '(?P<' . $name . '>' . $parameters[$name] . ')';
                continue;
            }
            $segments[] = preg_quote($segment, '~');
        }

        return ['~^' . implode('/', $segments) . '$~', $parameters];
    }

    /**
     * @param array<string, string> $parameters Wzorce parametrów trasy
     * @param array<int|string, string> $matches Wynik preg_match
     *
     * @return array<string, int|string>
     *
     * @throws HttpException 400, gdy parametr liczbowy nie jest liczbą całkowitą ≥ 1 albo przekracza zakres int
     */
    private function extractParameters(array $parameters, array $matches): array
    {
        $values = [];
        foreach ($parameters as $name => $pattern) {
            if ($pattern !== self::INTEGER_PATTERN) {
                $values[$name] = $matches[$name];
                continue;
            }

            $id = filter_var($matches[$name], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new HttpException(
                    400,
                    'Nieprawidłowy identyfikator w adresie. Identyfikator musi być dodatnią liczbą całkowitą.',
                );
            }
            $values[$name] = $id;
        }

        return $values;
    }
}
