<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

/**
 * The demo data's three accounts: an admin, a staff member and a customer,
 * who own the sample orders, purchase orders and designs.
 *
 * Nobody can sign in as them. Sign-in is by Google only and finds the
 * account by its email (Auth\AuthController), so these use the reserved
 * .test domain, which no Google account can have. They used to be
 * admin@gmail.com and friends, real Gmail addresses whose owners could
 * have signed in as the shop's admin. To look around a demo install, make
 * your own admin with `php artisan users:create` and your Google email.
 */
class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin Account
        User::create([
            'fullname' => 'System Administrator',
            'email' => 'admin@fablab.test',
            'role' => 'admin',
            'contact_number' => '09123456789',
            'phone_verified' => true,
        ]);

        // Staff Account
        User::create([
            'fullname' => 'Fablab Staff One',
            'email' => 'staff@fablab.test',
            'role' => 'staff',
            'contact_number' => '09987654321',
            'phone_verified' => true,
        ]);

        // Sample Customer
        User::create([
            'fullname' => 'John Doe',
            'email' => 'customer@fablab.test',
            'role' => 'customer',
            'contact_number' => '09551234455',
            'phone_verified' => true,
            'address' => 'Sample Address, City',
            'degree' => 'BS IT',
            'year' => '4th Year',
            'section' => 'A',
            'gender' => 'Male',
        ]);
    }
}
