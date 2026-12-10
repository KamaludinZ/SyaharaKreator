<?php

namespace App\Modules\AI;

final readonly class AiRequest
{
    public function __construct(
        public string $system,
        public string $prompt,
        public int $maxOutputTokens,
    ) {}
}
