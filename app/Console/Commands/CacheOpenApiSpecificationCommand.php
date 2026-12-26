<?php

namespace App\Console\Commands;

use App\Support\OpenApiSpecificationCache;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('guardrail:cache-openapi')]
#[Description('Gera e grava a especificação OpenAPI em cache')]
class CacheOpenApiSpecificationCommand extends Command
{
    public function handle(OpenApiSpecificationCache $openApiSpecificationCache): int
    {
        $openApiSpecificationCache->remember();

        $this->info('Especificação OpenAPI em cache.');

        return self::SUCCESS;
    }
}
