<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adapte la table users de Laravel aux besoins du SaaS :
 * rattachement a une exploitation, role metier et telephone chiffre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nom');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_verified_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nom', 100)->change();
            $table->string('email', 150)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            // nullable : le super-admin n'appartient a aucune exploitation
            $table->foreignId('exploitation_id')
                ->nullable()
                ->after('id')
                ->constrained('exploitations')
                ->cascadeOnDelete();
            $table->text('telephone')->nullable()->after('password');  // chiffre AES-256-GCM
            $table->enum('role', [
                'super_admin',
                'gerant',
                'responsable_elevage',
                'trayeur',
                'veterinaire',
                'comptable',
            ])->after('telephone');
            $table->boolean('actif')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exploitation_id');
            $table->dropColumn(['telephone', 'role', 'actif']);
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nom', 'name');
        });
    }
};
