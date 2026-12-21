<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activites', function (Blueprint $table) {
            $table->foreignId('intrant_id')->nullable()->after('bovin_id')->constrained('intrants')->nullOnDelete();
            $table->decimal('quantite', 10, 2)->nullable()->after('valeur_numerique');
        });
    }

    public function down(): void
    {
        Schema::table('activites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('intrant_id');
            $table->dropColumn('quantite');
        });
    }
};
