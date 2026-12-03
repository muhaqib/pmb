<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'jenis_kelamin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('jenis_kelamin', 1)->nullable();
            });
        }

        if (Schema::hasTable('biodatas')) {
            DB::table('biodatas')->whereNotNull('jenis_kelamin')->orderByDesc('id')->chunkByIdDesc(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('users')->where('id', $row->user_id)->whereNull('jenis_kelamin')
                        ->update(['jenis_kelamin' => $row->jenis_kelamin]);
                }
            });
        }

        Schema::dropIfExists('dokumens');
        Schema::dropIfExists('biodatas');

        $legacyColumns = array_values(array_intersect(
            ['is_profile_complete', 'is_document_uploaded'],
            Schema::getColumnListing('pendaftarans')
        ));
        if ($legacyColumns) {
            Schema::table('pendaftarans', fn (Blueprint $table) => $table->dropColumn($legacyColumns));
        }
    }

    public function down(): void
    {
        throw new LogicException('Data formulir dan dokumen yang dihapus hanya dapat dipulihkan dari cadangan database.');
    }
};
