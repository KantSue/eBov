<?php

namespace App\Models;

use App\Models\Concerns\ChiffreAttributs;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Utilisateur de l'application, rattache a une exploitation sauf le
 * super-admin, qui supervise la plateforme et n'appartient a aucune.
 *
 * Les six roles couvrent les trois profils exiges par le cahier des
 * charges : super_admin et gerant pour l'administration, gerant et
 * responsable_elevage pour la gestion, trayeur, veterinaire et comptable
 * pour la saisie de terrain.
 *
 * @property int $id
 * @property int|null $exploitation_id
 * @property string $nom
 * @property string $email
 * @property string|null $telephone
 * @property string $role
 * @property bool $actif
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use ChiffreAttributs, HasApiTokens, HasFactory, Notifiable;

    public const ROLES = [
        'super_admin',
        'gerant',
        'responsable_elevage',
        'trayeur',
        'veterinaire',
        'comptable',
    ];

    /** Roles autorises a creer et modifier des comptes dans leur exploitation. */
    public const ROLES_ADMINISTRATEURS = ['super_admin', 'gerant'];

    /** Roles qui consultent les montants, les marges et les factures. */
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

    /**
     * @return list<string>
     */
    public static function colonnesChiffrees(): array
    {
        return ['telephone'];
    }

    /**
     * Le super-admin n'appartient a aucune exploitation : son numero est
     * protege par la cle systeme. Un compte ne change jamais
     * d'exploitation, la cle utilisee a l'ecriture reste donc celle de la
     * lecture.
     */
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

    /**
     * @param  list<string>  $roles
     */
    public function aLeRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Vrai si l'utilisateur appartient a l'exploitation donnee. Le
     * super-admin traverse toutes les exploitations ; c'est le seul.
     */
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
