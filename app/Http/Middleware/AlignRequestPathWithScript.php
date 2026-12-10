<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AlignRequestPathWithScript
{
    public function handle(Request $request, Closure $next): Response
    {
        $aligned = $this->alignedRequestUri($request);

        if ($aligned === null) {
            return $next($request);
        }

        $server = $request->server->all();
        $server['REQUEST_URI'] = $aligned;

        return $next($request->duplicate(server: $server));
    }

    private function alignedRequestUri(Request $request): ?string
    {
        $scriptName = str_replace('\\', '/', (string) $request->server->get('SCRIPT_NAME'));
        $requestUri = (string) $request->server->get('REQUEST_URI');
        $base = rtrim(dirname($scriptName), '/');

        if ($base === '' || $base === '/' || $requestUri === '') {
            return null;
        }

        $query = '';
        $path = $requestUri;
        if (str_contains($requestUri, '?')) {
            [$path, $queryString] = explode('?', $requestUri, 2);
            $query = '?'.$queryString;
        }

        if (stripos($path, $base) !== 0 || str_starts_with($path, $base)) {
            return null;
        }

        return $base.substr($path, strlen($base)).$query;
    }
}
