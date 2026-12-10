<?php

namespace App\Modules\AI;

final readonly class AiResponse
{
    public function __construct(
        public string $text,
        public int $inputTokens,
        public int $outputTokens,
        /** Alasan berhenti dari provider (end_turn, max_tokens, refusal, ...). */
        public ?string $stopReason = null,
        /** True bila AI menolak permintaan (alasan keamanan). */
        public bool $refused = false,
        /** True bila jawaban terpotong karena batas token. */
        public bool $truncated = false,
    ) {}
}
