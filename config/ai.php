<?php

/*
| Pengaturan AI Creator Studio.
| API key HANYA dibaca dari .env — jangan pernah ditulis di kode atau database.
| Harga per 1 juta token (USD) dipakai untuk memperkirakan biaya; cek ulang
| di halaman harga resmi provider bila model diganti.
*/

return [
    // Provider yang dipilih otomatis di form: anthropic atau openai.
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'anthropic'),

    // Batas biaya per bulan (Rupiah). Bila habis, permintaan AI baru ditolak.
    'monthly_budget_idr' => (int) env('AI_MONTHLY_BUDGET_IDR', 200000),

    // Kurs untuk mengubah biaya USD ke Rupiah (perkiraan; perbarui berkala).
    'usd_to_idr' => (float) env('AI_USD_TO_IDR', 16500),

    // Batas teknis per permintaan.
    'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 16000),
    'max_input_chars' => (int) env('AI_MAX_INPUT_CHARS', 60000),
    // Job AI berjalan maks. timeout × (retries + 1) + 60 detik. Pastikan
    // REDIS_QUEUE_RETRY_AFTER (compose.yaml) lebih besar dari angka itu.
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 300),
    'max_retries' => (int) env('AI_MAX_RETRIES', 2),

    // Maksimal permintaan per pengguna per jam (mencegah klik berulang tak sengaja).
    'per_user_hourly_limit' => (int) env('AI_PER_USER_HOURLY_LIMIT', 30),

    'providers' => [
        'anthropic' => [
            'name' => 'Claude (Anthropic)',
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
            'input_price_per_mtok' => (float) env('ANTHROPIC_INPUT_PRICE', 4.00),
            'output_price_per_mtok' => (float) env('ANTHROPIC_OUTPUT_PRICE', 20.00),
            // low | medium | high — semakin tinggi, semakin teliti tapi lebih mahal.
            'effort' => env('ANTHROPIC_EFFORT', 'medium'),
        ],
        'openai' => [
            'name' => 'OpenAI',
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_MODEL', 'gpt-6.2-sol'),
            'input_price_per_mtok' => (float) env('OPENAI_INPUT_PRICE', 2.00),
            'output_price_per_mtok' => (float) env('OPENAI_OUTPUT_PRICE', 10.00),
        ],
    ],
];
