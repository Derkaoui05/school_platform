<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Professor;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Default configurable settings
        Setting::setValue('attendance_edit_window_hours', 48, 'Durée (heures) pendant laquelle un professeur peut modifier une feuille soumise');
        Setting::setValue('max_unjustified_hours_per_subject', 6, 'Seuil d’heures d’absence non justifiées par matière avant alerte');
        Setting::setValue('max_absence_rate_percent', 15, 'Seuil du taux d’absence (%) avant alerte');
        Setting::setValue('late_to_absence_ratio', 0, 'Nombre de retards équivalents à 1h d’absence (0 = désactivé)');

        // Academic Year
        $year = AcademicYear::query()->updateOrCreate(
            ['name' => '2026-2027'],
            [
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'is_current' => true,
            ]
        );

        // Admin
        User::query()->updateOrCreate(
            ['email' => 'admin@school.test'],
            [
                'name' => 'Direction Pédagogique',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'locale' => 'fr',
                'is_active' => true,
            ]
        );

        // Professors
        $profMathUser = User::query()->updateOrCreate(
            ['email' => 'prof.math@school.test'],
            [
                'name' => 'Pr. Karim Benali',
                'password' => Hash::make('password'),
                'role' => UserRole::Professor,
                'locale' => 'fr',
                'is_active' => true,
            ]
        );
        $profMath = Professor::query()->updateOrCreate(
            ['user_id' => $profMathUser->id],
            [
                'employee_code' => 'PROF-001',
                'phone' => '+212600000001',
                'specialty' => 'Mathématiques',
            ]
        );

        $profPhysUser = User::query()->updateOrCreate(
            ['email' => 'prof.phys@school.test'],
            [
                'name' => 'Pr. Nadia El Amrani',
                'password' => Hash::make('password'),
                'role' => UserRole::Professor,
                'locale' => 'fr',
                'is_active' => true,
            ]
        );
        $profPhys = Professor::query()->updateOrCreate(
            ['user_id' => $profPhysUser->id],
            [
                'employee_code' => 'PROF-002',
                'phone' => '+212600000002',
                'specialty' => 'Physique-Chimie',
            ]
        );

        // Subjects
        $math = Subject::query()->updateOrCreate(
            ['code' => 'MATH'],
            ['name' => 'Mathématiques', 'default_hours_per_week' => 6]
        );
        $phys = Subject::query()->updateOrCreate(
            ['code' => 'PHYS'],
            ['name' => 'Physique-Chimie', 'default_hours_per_week' => 4]
        );
        $info = Subject::query()->updateOrCreate(
            ['code' => 'INFO'],
            ['name' => 'Informatique', 'default_hours_per_week' => 2]
        );

        // Classes
        $classA = SchoolClass::query()->updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => '2BAC-SM-A'],
            ['level' => '2ème Bac Sciences Maths', 'capacity' => 30]
        );
        $classB = SchoolClass::query()->updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => '2BAC-PC-B'],
            ['level' => '2ème Bac Physique-Chimie', 'capacity' => 30]
        );

        // Teaching Assignments
        TeachingAssignment::query()->updateOrCreate(
            [
                'academic_year_id' => $year->id,
                'professor_id' => $profMath->id,
                'subject_id' => $math->id,
                'school_class_id' => $classA->id,
            ]
        );
        TeachingAssignment::query()->updateOrCreate(
            [
                'academic_year_id' => $year->id,
                'professor_id' => $profPhys->id,
                'subject_id' => $phys->id,
                'school_class_id' => $classA->id,
            ]
        );
        TeachingAssignment::query()->updateOrCreate(
            [
                'academic_year_id' => $year->id,
                'professor_id' => $profPhys->id,
                'subject_id' => $phys->id,
                'school_class_id' => $classB->id,
            ]
        );

        // Students
        $studentsData = [
            ['email' => 'student1@school.test', 'name' => 'Youssef Alami', 'code' => 'STU-001', 'class' => $classA],
            ['email' => 'student2@school.test', 'name' => 'Salma Tazi', 'code' => 'STU-002', 'class' => $classA],
            ['email' => 'student3@school.test', 'name' => 'Omar Idrissi', 'code' => 'STU-003', 'class' => $classA],
            ['email' => 'student4@school.test', 'name' => 'Amina Chraibi', 'code' => 'STU-004', 'class' => $classB],
            ['email' => 'student5@school.test', 'name' => 'Mehdi Berrada', 'code' => 'STU-005', 'class' => $classB],
            ['email' => 'student6@school.test', 'name' => 'Kenza Filali', 'code' => 'STU-006', 'class' => $classB],
        ];

        foreach ($studentsData as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Student,
                    'locale' => 'fr',
                    'is_active' => true,
                ]
            );

            $student = Student::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'student_code' => $data['code'],
                    'phone' => '+212611111'.substr($data['code'], -3),
                ]
            );

            Enrollment::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $year->id,
                    'status' => EnrollmentStatus::Active->value,
                ],
                [
                    'school_class_id' => $data['class']->id,
                    'started_at' => '2026-09-01',
                ]
            );
        }
    }
}
