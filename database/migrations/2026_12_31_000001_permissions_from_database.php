<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        $columns = [
            'label' => fn (Blueprint $t) => $t->string('label', 100)->nullable(),
            'group' => fn (Blueprint $t) => $t->string('group', 60)->default('Lainnya'),
            'is_locked' => fn (Blueprint $t) => $t->boolean('is_locked')->default(false),
        ];
        foreach ($columns as $name => $add) {
            if (! Schema::hasColumn('permissions', $name)) {
                Schema::table('permissions', $add);
            }
        }

        if (! Schema::hasTable('permission_routes')) {
            Schema::create('permission_routes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
                $t->string('route_name', 120)->unique();
            });
        }

        foreach (DB::table('school_roles')->get(['id', 'school_id', 'key']) as $r) {
            DB::table('school_members')->whereNull('school_role_id')
                ->where('school_id', $r->school_id)->where('role', $r->key)
                ->update(['school_role_id' => $r->id]);
        }
    }

    public function down(): void
    {
        // kolom tidak dihapus karena sebagian sudah ada sebelum migration ini
        Schema::dropIfExists('permission_routes');
    }
};