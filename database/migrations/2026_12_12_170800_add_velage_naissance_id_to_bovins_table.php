<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Migration separee : evite la dependance circulaire bovins <-> velages.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bovins', function (Blueprint $table) {
            $table->foreignId('velage_naissance_id')
                ->nullable()
                ->after('mere_id')
                ->constrained('velages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bovins', function (Blueprint $table) {
            $table->dropConstrainedForeignId('velage_naissance_id');
        });
    }
};
