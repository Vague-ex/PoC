<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A research teacher could only ever approve. The one way to decline a
 * submission was the administrator's Remove, which deletes the record outright,
 * so the depositor lost the work and was never told why.
 *
 * Rejection is a third state rather than a deletion: the submission survives,
 * the depositor can read the reason, and the paper can still be approved later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'rejected'])
                  ->default('pending')->change();
            $table->string('remarks', 300)->default('')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('papers', function (Blueprint $table) {
            $table->dropColumn('remarks');
        });

        /* Anything already rejected has no home in the old two-state column. */
        \App\Models\Paper::where('status', 'rejected')->update(['status' => 'pending']);

        Schema::table('papers', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved'])->default('pending')->change();
        });
    }
};
