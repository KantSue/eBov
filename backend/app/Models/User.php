<?php

namespace App\Models;

use App\Models\Concerns\ChiffreAttributs;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use ChiffreAttributs, HasApiTokens, HasFactory, Notifiable;

    public const ROLES = [
        'super_admin',
        'gerant',
        'responsable_elevage',
        'trayeur',
        'veterinaire',
        'comptable',
    ];

    public const ROLES_ADMINISTRATEURS = ['super_admin', 'gerant'];

    public const ROLES_FINANCIERS = ['super_admin', 'gerant', 'comptable'];

    protected $fillable = [
        'exploitation_id',
        'nom',
        'email',
        'password',
        'telephone',
        'role',
        'actif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public static function colonnesChiffrees(): array
    {
        return ['telephone'];
    }

    protected function autoriseLaCleSysteme(): bool
    {
        return true;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    public function estSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function estGerant(): bool
    {
        return $this->role === 'gerant';
    }

    public function aLeRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function appartientA(?int $exploitationId): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        return $exploitationId !== null && $this->exploitation_id === $exploitationId;
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function journalAudit(): HasMany
    {
        return $this->hasMany(JournalAudit::class);
    }
}
