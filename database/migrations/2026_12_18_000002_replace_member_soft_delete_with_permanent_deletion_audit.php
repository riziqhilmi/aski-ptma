<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'deleted_by')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('deleted_by'));
        }

        $columnsToDrop = array_values(array_filter(
            ['deleted_at', 'deletion_reason'],
            fn (string $column): bool => Schema::hasColumn('users', $column),
        ));

        if ($columnsToDrop !== []) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($columnsToDrop));
        }

        if (! Schema::hasTable('member_account_deletion_logs')) {
            Schema::create('member_account_deletion_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('member_id')->index();
                $table->string('member_name');
                $table->string('member_email')->index();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason');
                $table->timestamp('deleted_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('member_account_deletion_logs');

        if (! Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->softDeletes();
                $table->text('deletion_reason')->nullable();
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }
};
