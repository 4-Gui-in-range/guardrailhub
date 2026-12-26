<?php

namespace App\Support;

use Dedoc\Scramble\CacheableGenerator;
use Dedoc\Scramble\GeneratorResult;
use Dedoc\Scramble\Scramble;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

class OpenApiSpecificationCache
{
    public const CACHE_KEY = 'guardrail.openapi.spec';

    /**
     * @return array{spec: array<string, mixed>, result: GeneratorResult|null}
     */
    public function remember(): array
    {
        $cached = $this->get();

        if ($cached !== null) {
            return ['spec' => $cached, 'result' => null];
        }

        $config = Scramble::getGeneratorConfig(Scramble::DEFAULT_API);
        $result = app(CacheableGenerator::class)->generate($config);
        $spec = $result->spec($config->openApiVersion());
        $this->put($spec);

        return ['spec' => $spec, 'result' => $result];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(): ?array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached)) {
            return null;
        }

        if (($cached['fingerprint'] ?? null) !== $this->fingerprint()) {
            return null;
        }

        return is_array($cached['spec'] ?? null) ? $cached['spec'] : null;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    public function put(array $spec): void
    {
        Cache::forever(self::CACHE_KEY, [
            'fingerprint' => $this->fingerprint(),
            'spec' => $spec,
        ]);
    }

    public function fingerprint(): string
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            $routes[] = implode('|', $route->methods()).' '.$route->uri().' '.$route->getActionName();
        }

        sort($routes);

        $files = array_merge(
            [
                base_path('routes/api.php'),
                config_path('scramble.php'),
            ],
            File::glob(app_path('Http/Controllers/Api/V1/*.php')) ?: [],
            File::glob(app_path('Http/Requests/*.php')) ?: [],
            File::glob(app_path('Http/Resources/*.php')) ?: [],
        );

        $hashes = [];

        foreach ($files as $file) {
            if (is_file($file)) {
                $hashes[] = $file.':'.hash_file('sha256', $file);
            }
        }

        sort($hashes);

        return hash('sha256', implode("\n", $routes)."\n".implode("\n", $hashes));
    }
}
