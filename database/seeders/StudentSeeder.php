<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Student;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Student::create([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 3,
            'student_number' => '23-00862',
        ]);

        Student::create([
            'name' => 'Maria Santos',
            'email' => 'maria@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 2,
            'student_number' => '23-00863',
        ]);
    }
}