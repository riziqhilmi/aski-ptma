<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_research_results', function (Blueprint $table) {
            $table->unsignedSmallInteger('research_year')->nullable()->after('title');
            $table->text('researchers')->nullable()->after('research_year');
            $table->string('institution_unit')->nullable()->after('researchers');
            $table->string('funding_source', 500)->nullable()->after('summary');
        });
    }

    public function down(): void
    {
        Schema::table('commercial_research_results', function (Blueprint $table) {
            $table->dropColumn(['research_year', 'researchers', 'institution_unit', 'funding_source']);
        });
    }
};
