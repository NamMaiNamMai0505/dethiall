<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superAdminRole = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        // Create/update admin user and always attach the real Spatie super-admin role.
        $admin = User::firstOrNew(['email' => 'admin@example.com']);
        $admin->fill([
            'name' => 'Administrator',
            'email_verified_at' => $admin->email_verified_at ?: now(),
            'status' => 1,
            'user_type' => 'internal_user',
        ]);
        if (! $admin->exists || ! $admin->password) {
            $admin->password = Hash::make('it@Cdhc2');
        }
        $admin->save();

        $admin->assignRole($superAdminRole);

        // Create sample users
        $sample = User::firstOrNew(['email' => 'hoangtuyenblogger@gmail.com']);
        $sample->fill([
            'name' => 'Hoàng Kim Tuyến',
            'email_verified_at' => $sample->email_verified_at ?: now(),
            'role_id' => 1,
            'status' => 1,
            'user_type' => 'internal_user',
        ]);
        if (! $sample->exists || ! $sample->password) {
            $sample->password = Hash::make('it@Cdhc2');
        }
        $sample->save();

        // Create more users using factory
        // User::factory(10)->create();
    }
}
