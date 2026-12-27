<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Professor;
use App\Models\Program;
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
        Setting::setValue('max_unjustified_hours_per_subject', 6, 'Seuil d’heures d’absence non justifiées par module avant alerte');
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

        // Institute Programs (Filières)
        $devProgram = Program::query()->updateOrCreate(
            ['code' => 'DEV'],
            [
                'name' => 'Software Development',
                'level' => 'Technicien Spécialisé',
                'duration_years' => 2,
                'description' => 'Développement Full-Stack, Web, Mobile & Bases de données',
            ]
        );
        $bizProgram = Program::query()->updateOrCreate(
            ['code' => 'BUS'],
            [
                'name' => 'Business Management',
                'level' => 'Technicien Spécialisé',
                'duration_years' => 2,
                'description' => 'Gestion des entreprises, comptabilité, marketing et RH',
            ]
        );
        $logProgram = Program::query()->updateOrCreate(
            ['code' => 'TLM'],
            [
                'name' => 'Transport and Logistics Management',
                'level' => 'Technicien Spécialisé',
                'duration_years' => 2,
                'description' => 'Supply chain, transport international et gestion des stocks',
            ]
        );

        // Admin (Owner)
        User::query()->updateOrCreate(
            ['email' => 'admin@school.test'],
            [
                'name' => 'Direction de l’Institut',
                'birth_date' => '1985-04-12',
                'cin' => 'AA100001',
                'phone' => '+212600000000',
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
                'birth_date' => '1988-07-20',
                'cin' => 'AB200001',
                'phone' => '+212600000001',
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
                'specialty' => 'Software Development',
            ]
        );

        $profPhysUser = User::query()->updateOrCreate(
            ['email' => 'prof.phys@school.test'],
            [
                'name' => 'Pr. Nadia El Amrani',
                'birth_date' => '1990-02-15',
                'cin' => 'AB200002',
                'phone' => '+212600000002',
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
                'specialty' => 'Business Management',
            ]
        );

        // Modules (Subjects linked to Programs)
        $webMod = Subject::query()->updateOrCreate(
            ['code' => 'DEV-WEB'],
            [
                'program_id' => $devProgram->id,
                'name' => 'Web Development (Laravel & Next.js)',
                'default_hours_per_week' => 6,
                'semester' => 1,
                'total_hours' => 90,
            ]
        );
        $dbMod = Subject::query()->updateOrCreate(
            ['code' => 'DEV-SQL'],
            [
                'program_id' => $devProgram->id,
                'name' => 'Databases & PostgreSQL',
                'default_hours_per_week' => 4,
                'semester' => 1,
                'total_hours' => 60,
            ]
        );
        $mgmtMod = Subject::query()->updateOrCreate(
            ['code' => 'BUS-MGT'],
            [
                'program_id' => $bizProgram->id,
                'name' => 'Management & Strategy',
                'default_hours_per_week' => 4,
                'semester' => 1,
                'total_hours' => 60,
            ]
        );
        Subject::query()->updateOrCreate(
            ['code' => 'TLM-SCM'],
            [
                'program_id' => $logProgram->id,
                'name' => 'Supply Chain Management',
                'default_hours_per_week' => 4,
                'semester' => 1,
                'total_hours' => 60,
            ]
        );

        // Classes / Groups linked to Programs (keep 2BAC-SM-A / 2BAC-PC-B names for test stability)
        $classA = SchoolClass::query()->updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => '2BAC-SM-A'],
            [
                'program_id' => $devProgram->id,
                'level' => 'Année 1 — Software Development',
                'capacity' => 30,
            ]
        );
        $classB = SchoolClass::query()->updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => '2BAC-PC-B'],
            [
                'program_id' => $bizProgram->id,
                'level' => 'Année 1 — Business Management',
                'capacity' => 30,
            ]
        );

        // Teaching Assignments
        TeachingAssignment::query()->updateOrCreate([
            'academic_year_id' => $year->id,
            'professor_id' => $profMath->id,
            'subject_id' => $webMod->id,
            'school_class_id' => $classA->id,
        ]);
        TeachingAssignment::query()->updateOrCreate([
            'academic_year_id' => $year->id,
            'professor_id' => $profPhys->id,
            'subject_id' => $dbMod->id,
            'school_class_id' => $classA->id,
        ]);
        TeachingAssignment::query()->updateOrCreate([
            'academic_year_id' => $year->id,
            'professor_id' => $profPhys->id,
            'subject_id' => $mgmtMod->id,
            'school_class_id' => $classB->id,
        ]);

        // Students with full profile info (email, birth_date, CIN, phone)
        $studentsData = [
            ['email' => 'student1@school.test', 'name' => 'Youssef Alami', 'code' => 'STU-001', 'cin' => 'BK700001', 'birth' => '2005-03-14', 'class' => $classA],
            ['email' => 'student2@school.test', 'name' => 'Salma Tazi', 'code' => 'STU-002', 'cin' => 'BK700002', 'birth' => '2004-11-22', 'class' => $classA],
            ['email' => 'student3@school.test', 'name' => 'Omar Idrissi', 'code' => 'STU-003', 'cin' => 'BK700003', 'birth' => '2005-01-08', 'class' => $classA],
            ['email' => 'student4@school.test', 'name' => 'Amina Chraibi', 'code' => 'STU-004', 'cin' => 'BK700004', 'birth' => '2004-06-30', 'class' => $classB],
            ['email' => 'student5@school.test', 'name' => 'Mehdi Berrada', 'code' => 'STU-005', 'cin' => 'BK700005', 'birth' => '2005-09-17', 'class' => $classB],
            ['email' => 'student6@school.test', 'name' => 'Kenza Filali', 'code' => 'STU-006', 'cin' => 'BK700006', 'birth' => '2004-12-03', 'class' => $classB],
        ];

        foreach ($studentsData as $data) {
            $phone = '+212611111'.substr($data['code'], -3);
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'birth_date' => $data['birth'],
                    'cin' => $data['cin'],
                    'phone' => $phone,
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
                    'birth_date' => $data['birth'],
                    'phone' => $phone,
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
