<?php

namespace App\Livewire\Concerns;

/**
 * Pesan sukses/gagal yang langsung tampil di komponen setelah aksi Livewire
 * (session flash biasa baru muncul di halaman berikutnya).
 */
trait HasNotice
{
    public ?string $notice = null;

    public string $noticeType = 'success';

    protected function notify(string $message, string $type = 'success'): void
    {
        $this->notice = $message;
        $this->noticeType = $type;
    }
}
