<?php

namespace Tests\Feature\Api;

use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstituteDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_manage_programs_and_link_modules(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();

        $programRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/programs', [
                'code' => 'AI',
                'name' => 'Artificial Intelligence & Data',
                'level' => 'Technicien Spécialisé',
                'duration_years' => 2,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'AI');

        $programId = $programRes->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/subjects', [
                'program_id' => $programId,
                'code' => 'AI-PY',
                'name' => 'Python for Data Science',
                'default_hours_per_week' => 4,
                'semester' => 1,
                'total_hours' => 60,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.program_id', $programId)
            ->assertJsonPath('data.semester', 1)
            ->assertJsonPath('data.total_hours', 60);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/programs/{$programId}/archive")
            ->assertOk();

        $this->assertNotNull(Program::query()->findOrFail($programId)->archived_at);
    }

    public function test_user_profile_fields_cin_birth_date_phone_are_persisted_and_returned(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/students', [
                'student_code' => 'STU-900',
                'name' => 'Hiba Amrani',
                'email' => 'hiba@school.test',
                'birth_date' => '2005-05-10',
                'cin' => 'CD998877',
                'phone' => '+212655443322',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.user.cin', 'CD998877')
            ->assertJsonPath('data.user.phone', '+212655443322');

        $this->assertDatabaseHas('users', [
            'email' => 'hiba@school.test',
            'cin' => 'CD998877',
            'phone' => '+212655443322',
        ]);
    }

    public function test_admin_can_export_printable_fiche_de_presence_pdf_for_class(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $class = SchoolClass::query()->where('name', '2BAC-SM-A')->firstOrFail();

        $res = $this->actingAs($admin, 'sanctum')
            ->get("/api/v1/classes/{$class->id}/fiche-presence?module_name=Web+Dev&professor_name=Pr.+Karim&time_slot=08:30-10:30&room=A1")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $res->getContent());
    }

    public function test_new_filament_pages_programs_users_and_classes_load_ok(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin/programs')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/school-classes')->assertOk();
        $this->actingAs($admin)->get('/admin/subjects')->assertOk();
    }
}
