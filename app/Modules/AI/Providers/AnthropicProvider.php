<?php

namespace App\Modules\AI\Providers;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Modules\AI\AiProvider;
use App\Modules\AI\AiProviderException;
use App\Modules\AI\AiRequest;
use App\Modules\AI\AiResponse;

/** Claude lewat SDK resmi Anthropic untuk PHP. */
class AnthropicProvider implements AiProvider
{
    public function __construct(private array $config) {}

    public function model(): string
    {
        return $this->config['model'];
    }

    public function generate(AiRequest $request): AiResponse
    {
        if (empty($this->config['api_key'])) {
            throw new AiProviderException('ANTHROPIC_API_KEY belum diisi di .env server.');
        }

        // Klien HTTP tiruan hanya dipakai saat pengujian. SDK 1.20+ menolak opsi `timeout`
        // bila klien HTTP diberikan sendiri, jadi timeout hanya diisi untuk klien bawaan SDK.
        $transporter = $this->config['transporter'] ?? null;

        $client = new Client(
            apiKey: $this->config['api_key'],
            requestOptions: array_filter([
                'timeout' => $transporter ? null : (float) config('ai.timeout_seconds'),
                'maxRetries' => (int) config('ai.max_retries'),
                'transporter' => $transporter,
            ], fn ($v) => $v !== null),
        );

        try {
            $message = $client->messages->create(
                model: $this->model(),
                maxTokens: $request->maxOutputTokens,
                system: $request->system,
                messages: [['role' => 'user', 'content' => $request->prompt]],
                thinking: ['type' => 'adaptive'],
                outputConfig: ['effort' => $this->config['effort'] ?? 'medium'],
            );
        } catch (APIStatusException $e) {
            throw new AiProviderException('Claude menolak permintaan: '.$e->getMessage(), previous: $e);
        } catch (AnthropicException $e) {
            throw new AiProviderException('Gagal menghubungi Claude: '.$e->getMessage(), previous: $e);
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return new AiResponse(
            text: trim($text),
            inputTokens: (int) $message->usage->inputTokens,
            outputTokens: (int) $message->usage->outputTokens,
            stopReason: $message->stopReason,
            refused: $message->stopReason === 'refusal',
            truncated: $message->stopReason === 'max_tokens',
        );
    }
}
