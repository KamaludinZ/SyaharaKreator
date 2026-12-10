<?php

namespace App\Modules\AI;

use App\Enums\GenerationStatus;
use App\Models\AiGeneration;
use App\Models\AiUsageLog;
use Illuminate\Support\Carbon;

/** Menjaga agar biaya AI per bulan tidak melewati batas di config/ai.php. */
class AiBudget
{
    public function limitIdr(): int
    {
        return (int) config('ai.monthly_budget_idr');
    }

    /** Awal bulan berjalan (zona waktu situs), dalam UTC. */
    public function monthStart(): Carbon
    {
        return now(config('syahara.timezone'))->startOfMonth()->utc();
    }

    public function spentThisMonthIdr(): float
    {
        return (float) AiUsageLog::where('created_at', '>=', $this->monthStart())->sum('cost_idr');
    }

    /** Perkiraan biaya permintaan yang masih antre/diproses (sudah "dipesan"). */
    public function reservedIdr(): float
    {
        return (float) AiGeneration::whereIn('status', [GenerationStatus::Queued, GenerationStatus::Running])
            ->sum('estimated_cost_idr');
    }

    public function remainingIdr(): float
    {
        return max(0, $this->limitIdr() - $this->spentThisMonthIdr() - $this->reservedIdr());
    }

    /** Biaya nyata dari jumlah token, dalam USD dan IDR. */
    public static function cost(float $inPerMtok, float $outPerMtok, int $inputTokens, int $outputTokens): array
    {
        $usd = round(($inputTokens * $inPerMtok + $outputTokens * $outPerMtok) / 1_000_000, 6);

        return ['usd' => $usd, 'idr' => round($usd * (float) config('ai.usd_to_idr'), 2)];
    }

    /**
     * Perkiraan biaya maksimum (batas atas): token masuk ~ jumlah karakter / 3,
     * token keluar = batas maksimum.
     */
    public function estimateIdr(string $providerKey, int $inputChars, int $maxOutputTokens): float
    {
        $cfg = config("ai.providers.{$providerKey}");

        return self::cost(
            (float) $cfg['input_price_per_mtok'],
            (float) $cfg['output_price_per_mtok'],
            (int) ceil($inputChars / 3) + 500,
            $maxOutputTokens,
        )['idr'];
    }

    public function canAfford(float $estimateIdr): bool
    {
        return $estimateIdr <= $this->remainingIdr();
    }
}
