<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('acc_inventories')) {
            Schema::table('acc_inventories', function (Blueprint $table) {
                if (!Schema::hasColumn('acc_inventories', 'jenis_inventaris')) {
                    $table->string('jenis_inventaris', 30)->default('aset_tetap')->after('kategori_aset'); // aset_tetap | perlengkapan | persediaan
                }
                if (!Schema::hasColumn('acc_inventories', 'sumber_dana')) {
                    $table->string('sumber_dana', 60)->nullable()->after('jenis_inventaris'); // modal | pendapatan | saldo_awal_historis | hibah
                }
                if (!Schema::hasColumn('acc_inventories', 'unit_slug')) {
                    $table->string('unit_slug', 60)->default('pusat')->after('sumber_dana');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('acc_inventories')) {
            Schema::table('acc_inventories', function (Blueprint $table) {
                if (Schema::hasColumn('acc_inventories', 'unit_slug')) {
                    $table->dropColumn('unit_slug');
                }
                if (Schema::hasColumn('acc_inventories', 'sumber_dana')) {
                    $table->dropColumn('sumber_dana');
                }
                if (Schema::hasColumn('acc_inventories', 'jenis_inventaris')) {
                    $table->dropColumn('jenis_inventaris');
                }
            });
        }
    }
};
