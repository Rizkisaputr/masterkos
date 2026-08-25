<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $columns = config('permission.column_names');
        $teamKey = $columns['team_foreign_key'];
        $roleKey = $columns['role_pivot_key'] ?? 'role_id';
        $permissionKey = $columns['permission_pivot_key'] ?? 'permission_id';
        $modelKey = $columns['model_morph_key'];

        if (! Schema::hasColumn($tables['roles'], $teamKey)) {
            Schema::table($tables['roles'], function (Blueprint $table) use ($teamKey) {
                $table->unsignedBigInteger($teamKey)->nullable()->after('id');
                $table->index($teamKey, 'roles_company_id_index');
                $table->dropUnique('roles_name_guard_name_unique');
                $table->unique([$teamKey, 'name', 'guard_name'], 'roles_company_name_guard_unique');
            });
        }

        $this->addTeamToModelPivot($tables['model_has_permissions'], $permissionKey, $modelKey, $teamKey, 'permission');
        $this->addTeamToModelPivot($tables['model_has_roles'], $roleKey, $modelKey, $teamKey, 'role');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function addTeamToModelPivot(
        string $tableName,
        string $relatedKey,
        string $modelKey,
        string $teamKey,
        string $type,
    ): void {
        if (Schema::hasColumn($tableName, $teamKey)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($teamKey) {
            $table->unsignedBigInteger($teamKey)->default(0);
            $table->index($teamKey);
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table($tableName, function (Blueprint $table) use ($relatedKey) {
                $table->dropForeign([$relatedKey]);
            });
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName, $relatedKey, $modelKey, $teamKey, $type) {
            $table->dropPrimary();
            $table->primary(
                [$teamKey, $relatedKey, $modelKey, 'model_type'],
                "{$tableName}_{$type}_model_type_primary",
            );
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table($tableName, function (Blueprint $table) use ($relatedKey, $type) {
                $table->foreign($relatedKey)
                    ->references('id')
                    ->on($type === 'role' ? 'roles' : 'permissions')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Deliberately irreversible: removing team keys would merge distinct company role assignments.
    }
};
