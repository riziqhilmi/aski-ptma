<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intellectual_properties', function (Blueprint $table) {
            $table->string('sinta_category')->nullable();
            $table->boolean('imported_from_sinta')->default(false);
            $table->string('sinta_status')->nullable();
            $table->string('publication_number')->nullable();
            $table->string('registration_number')->nullable();
            $table->date('publication_date')->nullable();
            $table->date('reception_date')->nullable();
            $table->date('registration_date')->nullable();
            $table->date('application_date')->nullable()->change();
            $table->string('protection_period')->nullable()->change();
            $table->string('rights_holder')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('intellectual_properties')->whereNull('application_date')->orWhereNull('rights_holder')->orWhereNull('protection_period')->exists()) {
            throw new RuntimeException('Migrasi tidak dapat dibatalkan selama data Sinta masih memiliki tanggal pengajuan, pemegang hak, atau masa pelindungan kosong.');
        }

        Schema::table('intellectual_properties', function (Blueprint $table) {
            $table->dropColumn([
                'sinta_category',
                'imported_from_sinta',
                'sinta_status',
                'publication_number',
                'registration_number',
                'publication_date',
                'reception_date',
                'registration_date',
            ]);
            $table->string('protection_period')->nullable(false)->change();
            $table->string('rights_holder')->nullable(false)->change();
            $table->date('application_date')->nullable(false)->change();
        });
    }
};
