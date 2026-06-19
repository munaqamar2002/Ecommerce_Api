<?php

namespace HMsoft\Cms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CmsDynamicConfig
{
    public function handle(Request $request, Closure $next)
    {
        $cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
        if ($cmsConfig->get('dynamic_url.enabled', false)) {

            $host = $request->getHost();
            $scheme = $request->getScheme();
            $port = $request->getPort();
            $basePath = parse_url(config('app.url'), PHP_URL_PATH) ?? '';
            $dynamicAppUrl = "$scheme://$host";
            if (!in_array($port, [80, 443])) {
                $dynamicAppUrl .= ":$port";
            }
            $dynamicAppUrl .= $basePath;

            config([
                'app.url' => $dynamicAppUrl,
                'reverb.apps.apps.0.options.host' => $host,
                'reverb.apps.apps.0.options.port' => $port,
                'reverb.apps.apps.0.options.scheme' => $scheme,
                'reverb.apps.apps.0.options.useTLS' => $scheme === 'https',
            ]);
        }

        return $next($request);
    }
}
