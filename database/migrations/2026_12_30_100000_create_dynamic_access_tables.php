<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // tabel => [kolom => cara membuatnya]
    private function columns(): array
    {
        return [
            'permissions' => [
                'label' => fn (Blueprint $t) => $t->string('label', 150)->nullable(),
                'group' => fn (Blueprint $t) => $t->string('group', 60)->nullable(),
                'is_active' => fn (Blueprint $t) => $t->boolean('is_active')->default(true),
            ],
            'school_roles' => [
                'is_active' => fn (Blueprint $t) => $t->boolean('is_active')->default(true),
            ],
        ];
    }

    public function up(): void
    {
        // Sisa percobaan pertama yang gagal (tabel ini tidak dipakai)
        Schema::dropIfExists('app_permissions');

        foreach ($this->columns() as $table => $columns) {
            foreach ($columns as $name => $add) {
                if (! Schema::hasColumn($table, $name)) {
                    Schema::table($table, function (Blueprint $t) use ($add) {
                        $add($t);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->columns() as $table => $columns) {
            foreach (array_keys($columns) as $name) {
                if (Schema::hasColumn($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($name));
                }
            }
        }
    }
};