<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class OrganizationalTransitionSeeder extends Seeder
{
    public function run(): void
    {
        app(OrganizationalUnitTransitionSeeder::class)->run();
        app(PositionTransitionSeeder::class)->run();
        app(EmployeeOrganizationalAssignmentTransitionSeeder::class)->run();
    }
}
