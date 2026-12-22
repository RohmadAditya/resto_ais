<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    public const ROLES = [
        'owner' => 'Owner',
        'supervisor' => 'Supervisor (SPV)',
        'kasir' => 'Staff — Kasir',
        'gudang' => 'Staff — Gudang/Dapur',
        'pelayan' => 'Staff — Pelayan',
    ];

    protected $fillable = [
        'name',
        'nama_lengkap',
        'jabatan',
        'username',
        'email',
        'phone',
        'password',
        'role',
        'role_id',
        'default_shift_id',
        'base_salary',
        'joined_at',
        'is_active',
        'jumlah_ganti_password',
        'member',
        'profile_picture',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'base_salary' => 'decimal:2',
            'joined_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if (empty($user->name)) {
                $user->name = $user->username;
            }
            if (empty($user->nama_lengkap)) {
                $user->nama_lengkap = ucfirst((string) $user->username);
            }
            if ($user->role && (empty($user->role_id) || $user->isDirty('role'))) {
                $roleId = \Illuminate\Support\Facades\DB::table('roles')
                    ->where('kode', $user->role)
                    ->value('id');
                if ($roleId) {
                    $user->role_id = $roleId;
                }
            }
        });
    }

    public function defaultShift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class, 'default_shift_id');
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $roles, true);
    }

    /**
     * Landing page default per role sesuai PRD Bab 2.1.
     */
    public function defaultRoute(): string
    {
        return match ($this->role) {
            'owner', 'supervisor' => route('dashboard'),
            'kasir' => route('pos.index'),
            'gudang' => route('stok-porsi.index'),
            'pelayan' => route('reservasi.index'),
            default => route('dashboard'),
        };
    }

    public function initials(): string
    {
        $words = preg_split('/[\s._-]+/', trim($this->username));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            if ($word !== '') {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return $initials ?: 'U';
    }
}
