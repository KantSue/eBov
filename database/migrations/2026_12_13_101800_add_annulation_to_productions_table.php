<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productions', function (Blueprint $table): void {
            $table->timestamp('annulee_le')->nullable()->after('motif_ecart');
            $table->foreignId('annulee_par')->nullable()->after('annulee_le')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('annulee_par');
            $table->dropColumn('annulee_le');
        });
    }
};
