<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class UseRequestAssetOrigin
{
    /**
     * Built assets were published with the local ASSET_URL baked in.
     * Other computers then request CSS, JavaScript, and fonts from their own localhost.
     */
    private const LOCAL_ASSET_ROOT = 'http://localhost/SalesPangea/public';

    public function handle(Request $request, Closure $next): Response
    {
        $origin = $this->origin($request);
        URL::useAssetOrigin($origin);

        $response = $next($request);

        return $this->rewriteBakedAssetUrls($response, $origin);
    }

    private function origin(Request $request): string
    {
        $origin = $request->root();

        if (strcasecmp($request->getHost(), 'crm.pflcompany.com') === 0) {
            $origin = preg_replace('#/public$#', '', $origin) ?? $origin;
        }

        return rtrim($origin, '/');
    }

    private function rewriteBakedAssetUrls(Response $response, string $origin): Response
    {
        $contentType = (string) $response->headers->get('Content-Type');

        if (! str_contains($contentType, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || $content === '') {
            return $response;
        }

        $prefixes = array_unique(array_filter([
            rtrim((string) config('app.asset_url'), '/'),
            self::LOCAL_ASSET_ROOT,
            'http://localhost/Salespangea/public',
            'http://127.0.0.1/SalesPangea/public',
            'http://127.0.0.1/Salespangea/public',
        ]));

        foreach ($prefixes as $prefix) {
            if ($prefix !== $origin && str_contains($content, $prefix)) {
                $content = str_replace($prefix, $origin, $content);
            }
        }

        $response->setContent($content);

        return $response;
    }
}
