<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'Admin' => 'admin@medsync.pro',
            'Doctor' => 'doctor@medsync.pro',
            'Pharmacist' => 'pharmacist@medsync.pro',
            'Receptionist' => 'receptionist@medsync.pro',
        ];

        foreach ($roles as $roleName => $email) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => "$roleName User",
                    'password' => Hash::make('password'),
                ]
            );

            $user->syncRoles([$roleName]);
            
            // If it's the Admin, ensure they have all permissions (though role handles it)
            if ($roleName === 'Admin') {
                $user->name = 'Super Admin';
                $user->save();
            }
        }
    }
}
