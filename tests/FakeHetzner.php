<?php
/**
 * Scripted stand-in for the Hetzner API.
 *
 * Routes are matched in registration order by "METHOD path" (query string
 * ignored). A route's response may be a [code, body, headers] triple, or a list
 * of such triples that are consumed one per call (the last one repeats).
 */
final class FakeHetzner
{
    /** @var array<int,array{method:string,path:string,body:mixed,query:string}> */
    public array $calls = [];

    /** @var array<int,array{pattern:string,responses:array}> */
    private array $routes = [];

    /** @var int[] */
    public array $sleeps = [];

    public function install(): void
    {
        $GLOBALS['HETZNERCLOUD_TRANSPORT'] = [$this, 'handle'];
        $GLOBALS['HETZNERCLOUD_SLEEP'] = function ($seconds) {
            $this->sleeps[] = $seconds;
        };
    }

    public static function uninstall(): void
    {
        unset($GLOBALS['HETZNERCLOUD_TRANSPORT'], $GLOBALS['HETZNERCLOUD_SLEEP']);
    }

    /**
     * @param array|array[] $response [code, body, headers] or a list of those
     */
    public function on(string $pattern, array $response): self
    {
        $this->routes[] = [
            'pattern' => $pattern,
            'responses' => is_array($response[0] ?? null) ? $response : [$response],
        ];

        return $this;
    }

    public function handle($method, $url, $token, $body = null): array
    {
        $parts = parse_url($url);
        $path = preg_replace('#^/v1/#', '', $parts['path']);
        $this->calls[] = ['method' => $method, 'path' => $path, 'body' => $body, 'query' => $parts['query'] ?? ''];

        foreach ($this->routes as &$route) {
            if ($route['pattern'] === "{$method} {$path}") {
                $response = count($route['responses']) > 1
                    ? array_shift($route['responses'])
                    : $route['responses'][0];

                return [
                    'raw' => json_encode($response[1] ?? new stdClass()),
                    'code' => $response[0],
                    'error' => '',
                    'headers' => $response[2] ?? [],
                ];
            }
        }

        return ['raw' => json_encode(['error' => ['code' => 'not_found', 'message' => "unscripted {$method} {$path}"]]), 'code' => 404, 'error' => '', 'headers' => []];
    }

    /** "METHOD path" strings in call order. */
    public function sequence(): array
    {
        return array_map(fn ($c) => "{$c['method']} {$c['path']}", $this->calls);
    }
}
