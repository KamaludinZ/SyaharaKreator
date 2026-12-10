<?php

namespace App\Modules\Affiliate;

use App\Enums\ActiveStatus;
use App\Models\ActivityLog;
use App\Models\AffiliateLink;

/**
 * Mengaktifkan/menonaktifkan link affiliate dengan aturan yang sama di semua halaman:
 * link hanya boleh aktif bila programnya aktif dan domainnya diizinkan.
 */
class AffiliateLinkActivator
{
    public function __construct(private AffiliateUrlGuard $guard) {}

    /** @return string|null Pesan kesalahan, atau null bila berhasil. */
    public function toggle(AffiliateLink $link): ?string
    {
        if ($link->status === ActiveStatus::Active) {
            $link->update(['status' => ActiveStatus::Inactive]);
            ActivityLog::record('affiliate_link.deactivated', $link);

            return null;
        }

        if ($link->program->status !== ActiveStatus::Active) {
            return 'Program '.$link->program->name.' sedang nonaktif, jadi link ini tidak bisa diaktifkan.';
        }

        if (! $this->guard->isAllowed($link->affiliate_url, $link->program)) {
            return 'Domain link ini tidak diizinkan oleh program '.$link->program->name.', jadi tidak bisa diaktifkan.';
        }

        $link->update(['status' => ActiveStatus::Active]);
        ActivityLog::record('affiliate_link.activated', $link);

        return null;
    }
}
