<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Student::firstOrCreate(
            ['student_number' => '23-00862'],
            [
                'name' => 'Juan Dela Cruz',
                'email' => 'juan@nemsu.edu.ph',
                'course' => 'BSCS',
                'year_level' => 3,
            ]
        );

        Student::firstOrCreate(
            ['student_number' => '23-00863'],
            [
                'name' => 'Maria Santos',
                'email' => 'maria@nemsu.edu.ph',
                'course' => 'BSCS',
                'year_level' => 2,
            ]
        );
    }
}