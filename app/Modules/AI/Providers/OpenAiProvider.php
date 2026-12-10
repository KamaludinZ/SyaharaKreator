<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\AiProvider;
use App\Modules\AI\AiProviderException;
use App\Modules\AI\AiRequest;
use App\Modules\AI\AiResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** OpenAI lewat Responses API (HTTP biasa, tanpa paket tambahan). */
class OpenAiProvider implements AiProvider
{
    public function __construct(private array $config) {}

    public function model(): string
    {
        return $this->config['model'];
    }

    public function generate(AiRequest $request): AiResponse
    {
        if (empty($this->config['api_key'])) {
            throw new AiProviderException('OPENAI_API_KEY belum diisi di .env server.');
        }

        try {
            $response = Http::baseUrl(rtrim($this->config['base_url'], '/'))
                ->withToken($this->config['api_key'])
                ->acceptJson()
                ->timeout((int) config('ai.timeout_seconds'))
                // Ulangi hanya untuk gangguan sementara: koneksi, 429, dan 5xx.
                ->retry(
                    (int) config('ai.max_retries') + 1,
                    fn (int $attempt) => $attempt * 2000,
                    fn ($e) => $e instanceof ConnectionException
                        || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->serverError())),
                )
                ->post('/responses', [
                    'model' => $this->model(),
                    'instructions' => $request->system,
                    'input' => $request->prompt,
                    'max_output_tokens' => $request->maxOutputTokens,
                    'store' => false,
                ])
                ->throw();
        } catch (RequestException $e) {
            $msg = $e->response->json('error.message') ?? 'tanpa pesan';
            throw new AiProviderException('OpenAI menolak permintaan (HTTP '.$e->response->status().'): '.$msg, previous: $e);
        } catch (ConnectionException $e) {
            throw new AiProviderException('Gagal menghubungi OpenAI: '.$e->getMessage(), previous: $e);
        }

        $data = $response->json();
        $text = '';
        $refused = false;

        foreach ($data['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'output_text') {
                    $text .= $part['text'] ?? '';
                } elseif (($part['type'] ?? null) === 'refusal') {
                    $refused = true;
                    $text .= $part['refusal'] ?? '';
                }
            }
        }

        $status = $data['status'] ?? null;
        $truncated = $status === 'incomplete' && ($data['incomplete_details']['reason'] ?? null) === 'max_output_tokens';

        if ($status === 'failed') {
            throw new AiProviderException('OpenAI gagal: '.($data['error']['message'] ?? 'tanpa pesan'));
        }

        return new AiResponse(
            text: trim($text),
            inputTokens: (int) ($data['usage']['input_tokens'] ?? 0),
            outputTokens: (int) ($data['usage']['output_tokens'] ?? 0),
            stopReason: $refused ? 'refusal' : ($truncated ? 'max_tokens' : $status),
            refused: $refused,
            truncated: $truncated,
        );
    }
}
