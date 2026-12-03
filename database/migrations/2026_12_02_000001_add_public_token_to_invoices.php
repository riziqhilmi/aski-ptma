<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable()->unique();
        });

        DB::table('invoices')->whereNull('public_token')->orderBy('id')->chunkById(100, function ($invoices): void {
            foreach ($invoices as $invoice) {
                DB::table('invoices')->where('id', $invoice->id)->update(['public_token' => bin2hex(random_bytes(32))]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
