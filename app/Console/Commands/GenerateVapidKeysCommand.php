<?php

namespace App\Console\Commands;

use App\Support\VapidKeys;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('guardrail:generate-vapid-keys {--write : Grava as chaves no arquivo .env}')]
#[Description('Gera o par de chaves VAPID usado pelo WebPush')]
class GenerateVapidKeysCommand extends Command
{
    public function handle(): int
    {
        $keys = VapidKeys::generate();
        $privateKey = str_replace(["\r\n", "\n"], '\n', $keys['private_key']);

        $this->line('GUARDRAIL_VAPID_PUBLIC_KEY='.$keys['public_key']);
        $this->line('GUARDRAIL_VAPID_PRIVATE_KEY="'.$privateKey.'"');
        $this->line('GUARDRAIL_VAPID_SUBJECT=mailto:aprovador@guardrailhub.test');

        if ($this->option('write')) {
            $this->writeEnv($keys['public_key'], $privateKey);
            $this->info('Chaves VAPID gravadas em .env.');
        }

        return self::SUCCESS;
    }

    private function writeEnv(string $publicKey, string $privateKey): void
    {
        $path = base_path('.env');

        if (! is_file($path)) {
            return;
        }

        $contents = (string) file_get_contents($path);
        $replacements = [
            'GUARDRAIL_VAPID_PUBLIC_KEY' => $publicKey,
            'GUARDRAIL_VAPID_PRIVATE_KEY' => '"'.$privateKey.'"',
            'GUARDRAIL_VAPID_SUBJECT' => 'mailto:aprovador@guardrailhub.test',
        ];

        foreach ($replacements as $name => $value) {
            $pattern = '/^'.preg_quote($name, '/').'=.*$/m';

            if (preg_match($pattern, $contents) === 1) {
                $contents = (string) preg_replace($pattern, $name.'='.$value, $contents);
            } else {
                $contents = rtrim($contents).PHP_EOL.$name.'='.$value.PHP_EOL;
            }
        }

        file_put_contents($path, $contents);
    }
}
