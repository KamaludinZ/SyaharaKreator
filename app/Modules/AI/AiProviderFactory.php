<?php

namespace App\Modules\AI;

use App\Modules\AI\Providers\AnthropicProvider;
use App\Modules\AI\Providers\OpenAiProvider;
use InvalidArgumentException;

/** Memilih provider berdasarkan kunci (anthropic / openai). Diganti dengan palsu saat pengujian. */
class AiProviderFactory
{
    public function make(string $key): AiProvider
    {
        $config = config("ai.providers.{$key}");

        return match ($key) {
            'anthropic' => new AnthropicProvider($config),
            'openai' => new OpenAiProvider($config),
            default => throw new InvalidArgumentException("Provider AI tidak dikenal: {$key}"),
        };
    }

    /** @return array<string, string> kunci => nama tampilan */
    public static function available(): array
    {
        return collect(config('ai.providers'))->map(fn ($p) => $p['name'])->all();
    }

    public static function isConfigured(string $key): bool
    {
        return ! empty(config("ai.providers.{$key}.api_key"));
    }
}
