<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire emits its own URLs as root-relative paths ("/livewire/livewire.js"
 * for the script, "/livewire/update" for every component update), which 404
 * when the app is served from a subfolder (e.g. XAMPP htdocs/Me/crm/public).
 *
 * The script URL is fixed with livewire.asset_url. The update URI is baked
 * into the script tag attribute by Livewire's frontend assets, so this
 * middleware rewrites that one attribute (and the matching script-config
 * "uri" when Livewire renders one) to an absolute URL built from the current
 * request root. At the domain root the two values are identical and nothing
 * is touched.
 */
class ConfigureAssetUrls
{
    public function handle(Request $request, Closure $next): Response
    {
        if (blank(config('livewire.asset_url'))) {
            config(['livewire.asset_url' => url('/livewire/livewire.js')]);
        }

        $response = $next($request);

        return $this->pointUpdateUriAtTheRequestRoot($response, $request);
    }

    protected function pointUpdateUriAtTheRequestRoot(Response $response, Request $request): Response
    {
        if (! $request->isMethod('GET')) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || ! str_contains($content, 'data-update-uri=')) {
            return $response;
        }

        $relative = app(HandleRequests::class)->getUpdateUri();
        $absolute = url($relative);

        if ($relative === $absolute) {
            return $response;
        }

        $response->setContent(str_replace(
            ['data-update-uri="'.$relative.'"', '"uri":"'.$relative.'"'],
            ['data-update-uri="'.$absolute.'"', '"uri":"'.$absolute.'"'],
            $content
        ));

        return $response;
    }
}
