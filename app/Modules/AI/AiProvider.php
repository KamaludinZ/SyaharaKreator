<?php

namespace App\Modules\AI;

/** Kontrak semua provider AI (Claude, OpenAI, atau palsu untuk pengujian). */
interface AiProvider
{
    /** Model yang dipakai provider ini. */
    public function model(): string;

    /** @throws AiProviderException */
    public function generate(AiRequest $request): AiResponse;
}
