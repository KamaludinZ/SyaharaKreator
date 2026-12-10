<?php

namespace App\Livewire\Studio;

use App\Enums\ActiveStatus;
use App\Enums\UserRole;
use App\Livewire\Concerns\HasNotice;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Pengguna')]
class Users extends Component
{
    use HasNotice;

    public string $name = '';

    public string $email = '';

    public string $role = 'editor';

    public string $password = '';

    public function bootUsers(): void
    {
        Gate::authorize('manage-users');
    }

    public function create(): void
    {
        $this->email = Str::lower(trim($this->email));

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', Password::min(12)],
        ], attributes: ['name' => 'nama', 'role' => 'peran', 'password' => 'kata sandi']);

        $user = User::create($data + ['status' => ActiveStatus::Active]);
        ActivityLog::record('user.created', $user);

        $this->reset('name', 'email', 'password');
        $this->role = 'editor';
        $this->notify("Akun {$user->email} dibuat. Berikan kata sandinya secara pribadi, lalu minta pengguna menggantinya.");
    }

    public function changeRole(string $id, string $role): void
    {
        $newRole = UserRole::tryFrom($role);
        abort_unless($newRole, 422);

        $this->guarded($id, function (User $user) use ($newRole) {
            if ($user->role === UserRole::Owner && $newRole !== UserRole::Owner && $this->activeOwners() <= 1) {
                return 'Harus ada minimal satu owner aktif.';
            }
            $user->update(['role' => $newRole]);
            ActivityLog::record('user.role_changed', $user);

            return null;
        }, 'Peran diperbarui.');
    }

    public function toggleStatus(string $id): void
    {
        $this->guarded($id, function (User $user) {
            if ($user->is(auth()->user())) {
                return 'Anda tidak bisa menonaktifkan akun sendiri.';
            }
            if ($user->isActive() && $user->role === UserRole::Owner && $this->activeOwners() <= 1) {
                return 'Harus ada minimal satu owner aktif.';
            }
            $user->update(['status' => $user->isActive() ? ActiveStatus::Inactive : ActiveStatus::Active]);
            ActivityLog::record($user->isActive() ? 'user.activated' : 'user.deactivated', $user);

            return null;
        }, 'Status akun diperbarui.');
    }

    /** Jalankan perubahan dalam transaksi dengan baris pengguna terkunci. */
    private function guarded(string $id, callable $change, string $success): void
    {
        $error = DB::transaction(function () use ($id, $change) {
            User::where('role', UserRole::Owner)->lockForUpdate()->get();

            return $change(User::findOrFail($id));
        });

        $error ? $this->notify($error, 'error') : $this->notify($success);
    }

    private function activeOwners(): int
    {
        return User::where('role', UserRole::Owner)->where('status', ActiveStatus::Active)->count();
    }

    public function render()
    {
        return view('livewire.studio.users', [
            'users' => User::orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }
}
