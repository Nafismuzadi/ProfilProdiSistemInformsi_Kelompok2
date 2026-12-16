<?php

namespace Tests\Feature;

use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Education\Pages\CreateEducation;
use App\Filament\Resources\Lecturers\Pages\CreateLecturer;
use App\Filament\Resources\Publications\Pages\CreatePublication;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class FormValidationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function lecturerPayload(array $overrides = []): array
    {
        return array_merge([
            'nidn' => '0123456789',
            'nama' => 'Budi Santoso',
        ], $overrides);
    }

    public function test_photo_rejection_shows_danger_notification(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLecturer::class)
            ->fillForm($this->lecturerPayload([
                'foto_path' => UploadedFile::fake()->image('foto.gif', 400, 500),
            ]))
            ->call('create')
            ->assertHasFormErrors(['foto_path'])
            ->assertNotified('Foto ditolak');
    }

    public function test_tanggal_lahir_cannot_be_in_the_future(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLecturer::class)
            ->fillForm($this->lecturerPayload([
                'tanggal_lahir' => now()->addYear()->toDateString(),
            ]))
            ->call('create')
            ->assertHasFormErrors(['tanggal_lahir']);
    }

    public function test_tanggal_lahir_today_is_allowed(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLecturer::class)
            ->fillForm($this->lecturerPayload([
                'tanggal_lahir' => now()->toDateString(),
            ]))
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_nidn_must_be_ten_digits(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLecturer::class)
            ->fillForm($this->lecturerPayload(['nidn' => '123']))
            ->call('create')
            ->assertHasFormErrors(['nidn']);
    }

    public function test_orcid_must_match_pattern(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLecturer::class)
            ->fillForm($this->lecturerPayload(['orcid_id' => 'bukan-orcid']))
            ->call('create')
            ->assertHasFormErrors(['orcid_id']);
    }

    public function test_guru_besar_requires_s3(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLecturer::class)
            ->fillForm($this->lecturerPayload([
                'jabatan_fungsional' => 'Guru Besar',
                'pendidikan_terakhir' => 'S2',
            ]))
            ->call('create')
            ->assertHasFormErrors(['jabatan_fungsional']);
    }

    public function test_education_tahun_selesai_must_not_precede_tahun_mulai(): void
    {
        $this->actingAs($this->admin());

        $lecturer = Lecturer::factory()->create();

        Livewire::test(CreateEducation::class)
            ->fillForm([
                'lecturer_id' => $lecturer->id,
                'jenjang' => 'S1',
                'institusi' => 'Universitas Indonesia',
                'tahun_mulai' => 2015,
                'tahun_selesai' => 2010,
            ])
            ->call('create')
            ->assertHasFormErrors(['tahun_selesai']);
    }

    public function test_course_sks_must_be_within_bounds(): void
    {
        $this->actingAs($this->admin());

        $lecturer = Lecturer::factory()->create();

        Livewire::test(CreateCourse::class)
            ->fillForm([
                'lecturer_id' => $lecturer->id,
                'nama' => 'Basis Data',
                'sks' => 0,
            ])
            ->call('create')
            ->assertHasFormErrors(['sks']);
    }

    public function test_course_kode_must_be_unique_per_lecturer(): void
    {
        $this->actingAs($this->admin());

        $lecturer = Lecturer::factory()->create();
        $lecturer->courses()->create([
            'kode' => 'SI101',
            'nama' => 'Pengantar Sistem Informasi',
            'sks' => 3,
        ]);

        Livewire::test(CreateCourse::class)
            ->fillForm([
                'lecturer_id' => $lecturer->id,
                'kode' => 'SI101',
                'nama' => 'Basis Data',
                'sks' => 3,
            ])
            ->call('create')
            ->assertHasFormErrors(['kode']);
    }

    public function test_publication_doi_must_match_pattern(): void
    {
        $this->actingAs($this->admin());

        $lecturer = Lecturer::factory()->create();

        Livewire::test(CreatePublication::class)
            ->fillForm([
                'lecturer_id' => $lecturer->id,
                'judul' => 'Penerapan ML',
                'doi' => 'bukan-doi',
            ])
            ->call('create')
            ->assertHasFormErrors(['doi']);
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Admin Baru',
                'email' => 'admin.baru@example.com',
                'password' => 'short',
                'password_confirmation' => 'short',
                'role' => 'admin',
            ])
            ->call('create')
            ->assertHasFormErrors(['password']);
    }
}
