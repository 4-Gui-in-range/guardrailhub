<?php

namespace App\Http\Middleware;

use App\Support\OpenApiSpecificationCache;
use Closure;
use Dedoc\Scramble\GeneratorResult;
use Dedoc\Scramble\Scramble;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ServeCachedOpenApiSpecification
{
    public const CACHE_KEY = OpenApiSpecificationCache::CACHE_KEY;

    public function __construct(private OpenApiSpecificationCache $openApiSpecificationCache) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('docs/api') && ! $request->is('docs/api.json')) {
            return $next($request);
        }

        $cached = $this->openApiSpecificationCache->remember();
        $config = Scramble::getGeneratorConfig(Scramble::DEFAULT_API);

        if ($request->is('docs/api.json')) {
            return response()->json($cached['spec']);
        }

        if (! $cached['result'] instanceof GeneratorResult) {
            config(['scramble.dev_tools.enabled' => false]);
        }

        return response()->view($config->renderer()->view, [
            'spec' => $cached['spec'],
            'config' => $config,
            'result' => $cached['result'],
        ]);
    }
}
