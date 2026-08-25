<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform-admin:create';

    protected $description = 'Create the first Platform Super Admin using interactive, hidden credentials';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama Platform Super Admin'));
        $email = strtolower(trim((string) $this->ask('Email')));
        $password = (string) $this->secret('Password');
        $confirmation = (string) $this->secret('Ulangi password');

        $validator = Validator::make(compact('name', 'email', 'password', 'confirmation'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'same:confirmation', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
            $role = Role::query()->whereNull('company_id')->where('name', 'superadmin')->firstOrFail();
            $user->assignRole($role);
        });

        $this->info('Platform Super Admin berhasil dibuat. Password tidak ditampilkan atau disimpan plaintext.');

        return self::SUCCESS;
    }
}
