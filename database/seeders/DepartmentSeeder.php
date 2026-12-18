<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'الإدارة العامة', 'name_en' => 'General Administration', 'branch' => 'المبنى الرئيسي'],
            ['name' => 'الدائرة المالية', 'name_en' => 'Finance Department', 'branch' => 'المبنى الرئيسي'],
            ['name' => 'دائرة الهندسة والتنظيم المدني', 'name_en' => 'Engineering & Urban Planning', 'branch' => 'المبنى الرئيسي'],
            ['name' => 'دائرة الموارد البشرية', 'name_en' => 'Human Resources', 'branch' => 'المبنى الرئيسي'],
            ['name' => 'مكتب خدمات المواطنين', 'name_en' => 'Citizen Services Office', 'branch' => 'مركز خدمة الجمهور'],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['name' => $department['name']],
                ['name_en' => $department['name_en'], 'branch' => $department['branch']]
            );
        }
    }
}
