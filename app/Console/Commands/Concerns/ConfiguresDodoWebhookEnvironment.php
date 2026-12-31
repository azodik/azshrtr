<?php

namespace App\Console\Commands\Concerns;

use App\Services\Billing\DodoPaymentsClient;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

trait ConfiguresDodoWebhookEnvironment
{
    private function resolveExistingWebhookId(DodoPaymentsClient $dodo, string $envPath, string $url): ?string
    {
        $configuredId = trim((string) (
            config('billing.dodo.webhook_id')
            ?: $this->envValue($envPath, 'DODO_PAYMENTS_WEBHOOK_ID')
            ?: ''
        ));

        $webhooks = $dodo->listWebhooks();

        if ($configuredId !== '') {
            foreach ($webhooks as $webhook) {
                $id = $webhook['id'] ?? $webhook['webhook_id'] ?? null;
                if (is_string($id) && $id === $configuredId) {
                    return $id;
                }
            }
        }

        $normalizedUrl = rtrim($url, '/');
        $urlMatches = [];
        $azshrtrMatches = [];

        foreach ($webhooks as $webhook) {
            $id = $webhook['id'] ?? $webhook['webhook_id'] ?? null;
            if (! is_string($id) || $id === '') {
                continue;
            }

            $webhookUrl = is_string($webhook['url'] ?? null) ? rtrim($webhook['url'], '/') : '';
            if ($webhookUrl !== '' && strcasecmp($webhookUrl, $normalizedUrl) === 0) {
                $urlMatches[] = $id;
            }

            $metadata = is_array($webhook['metadata'] ?? null) ? $webhook['metadata'] : [];
            if (($metadata['azshrtr'] ?? null) === 'true') {
                $azshrtrMatches[] = $id;
            }
        }

        if ($urlMatches !== []) {
            if (count($urlMatches) > 1) {
                $this->components->warn(
                    'Multiple Dodo webhooks share this URL. Updating '.$urlMatches[0].' — disable duplicates in the Dodo dashboard.',
                );
            }

            return $urlMatches[0];
        }

        if ($azshrtrMatches !== []) {
            if (count($azshrtrMatches) > 1) {
                $this->components->warn(
                    'Multiple Azshrtr webhooks found. Updating '.$azshrtrMatches[0].' — disable extras in the Dodo dashboard.',
                );
            }

            return $azshrtrMatches[0];
        }

        return null;
    }

    private function resolveEnvPath(): string
    {
        $custom = $this->option('env-file');
        if (is_string($custom) && $custom !== '') {
            return $custom;
        }

        return base_path('.env');
    }

    private function envValue(string $envPath, string $key): ?string
    {
        $contents = File::get($envPath);
        if (! preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $contents, $matches)) {
            return null;
        }

        $value = trim($matches[1]);
        if (Str::startsWith($value, '"') && Str::endsWith($value, '"')) {
            $value = substr($value, 1, -1);
        }

        return $value;
    }

    private function writeEnv(string $envPath, string $key, string $value): void
    {
        $contents = File::get($envPath);
        $needsQuotes = str_contains($value, ' ') || str_contains($value, '#') || str_contains($value, '"');
        $encoded = $needsQuotes ? '"'.str_replace('"', '\\"', $value).'"' : $value;
        $line = $key.'='.$encoded;

        if (preg_match('/^'.preg_quote($key, '/').'=.*/m', $contents) === 1) {
            $contents = preg_replace('/^'.preg_quote($key, '/').'=.*/m', $line, $contents) ?? $contents;
        } else {
            $contents = rtrim($contents).PHP_EOL.$line.PHP_EOL;
        }

        File::put($envPath, $contents);
    }
}
