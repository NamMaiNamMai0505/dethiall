<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Modules\Instructor\Models\Instructor;
use Spatie\Permission\Models\Role;

class InstructorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $instructors = [
            [
                'id' => 1,
                'name' => 'Nguyễn Văn A',
                'code' => 'GV-0001',
                'email' => 'nguyenvanminh@hc2.vn',
                'phone' => '0987654321',
                'specialization_id' => 1,
                'unit_id' => 10, // khoa điều dưỡng
                'status' => 'active',
                'description' => 'Giảng viên khoa điều dưỡng',
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Trần Văn B',
                'code' => 'GV-0002',
                'email' => 'tranvanb@hc2.vn',
                'phone' => '0987654321',
                'specialization_id' => 1,
                'unit_id' => 10, // khoa điều dưỡng
                'status' => 'active',
                'description' => 'Giảng viên nấu ăn',
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($instructors as $instructorData) {
            Instructor::updateOrCreate(
                ['id' => $instructorData['id']],
                collect($instructorData)->except('id')->all()
            );
        }

        $instructorRole = Role::firstOrCreate([
            'name' => 'instructor',
            'guard_name' => 'web',
        ]);

        foreach ($instructors as $instructorData) {
            $instructor = Instructor::find($instructorData['id']);

            if ($instructor) {
                $user = User::where('email', $instructor->email)->first();
                if (! $user) {
                    $user = User::create([
                        'name' => $instructor->name,
                        'code' => $instructor->code,
                        'email' => $instructor->email,
                        'password' => Hash::make('it@Cdhc2'),
                        'instructor_id' => $instructor->id,
                        'unit_id' => $instructor->unit_id,
                        'user_type' => 'instructor',
                        'status' => 1,
                        'email_verified_at' => now(),
                    ]);
                }

                // Không ghi đè hồ sơ/quyền của tài khoản đã tồn tại; chỉ bổ sung role giảng viên.
                $user->assignRole($instructorRole->name);
                $user->update(['role_id' => $user->role_id ?: $instructorRole->id]);

                echo "Created user account for instructor: {$instructor->name}\n";
            }
        }
    }
}
