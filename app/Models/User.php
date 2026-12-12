<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
        'telephone',
    ];

    /** Colonnes chiffrees en AES-256-GCM avec la cle de l'exploitation. */
    public const CHIFFREES = ['telephone'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function traites(): HasMany
    {
        return $this->hasMany(Traite::class);
    }

    public function chaleurs(): HasMany
    {
        return $this->hasMany(Chaleur::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function journalAudit(): HasMany
    {
        return $this->hasMany(JournalAudit::class);
    }

    public function tachesAssignees(): HasMany
    {
        return $this->hasMany(Tache::class, 'assignee_id');
    }

    public function tachesCreees(): HasMany
    {
        return $this->hasMany(Tache::class, 'createur_id');
    }
}
