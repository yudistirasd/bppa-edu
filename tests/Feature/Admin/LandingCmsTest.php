<?php

namespace Tests\Feature\Admin;

use App\Models\BlogPost;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\User;
use Database\Seeders\LandingDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LandingCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LandingDataSeeder::class);
    }

    public function test_non_admin_users_cannot_access_admin_cms_routes(): void
    {
        $peserta = User::factory()->create(['role' => 'peserta']);

        $this->get('/admin/landing')->assertRedirect(route('login'));
        $this->actingAs($peserta)->get('/admin/landing')->assertForbidden();
        $this->actingAs($peserta)->get('/admin/classes')->assertForbidden();
        $this->actingAs($peserta)->get('/admin/berita')->assertForbidden();
    }

    public function test_admin_can_update_and_reset_landing_section_and_reflect_on_home(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/landing')
            ->assertOk();

        $this->actingAs($admin)
            ->put('/admin/landing/announcement', [
                'is_visible' => true,
                'payload' => [
                    'badge' => 'Gelombang Promo',
                    'text' => 'Diskon khusus pendaftaran minggu ini.',
                    'targetIsoDate' => '2027-01-10T23:59:59+07:00',
                    'ctaLabel' => 'Daftar',
                    'ctaHref' => '#paket-kursus',
                ],
            ])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('landingContent.sections.announcement.payload.badge', 'Gelombang Promo')
            );

        $this->actingAs($admin)
            ->post('/admin/landing/announcement/reset')
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('landingContent.sections.announcement.payload.badge', 'Gelombang 1')
            );
    }

    public function test_admin_can_upload_public_landing_media(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/landing/media', [
            'image' => UploadedFile::fake()->image('promo.jpg', 800, 450),
        ]);

        $response->assertOk()->assertJsonStructure(['url', 'path']);
        Storage::disk('public')->assertExists($response->json('path'));
    }

    public function test_admin_can_manage_classes_materials_on_s3_and_schedules(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/admin/classes', [
                'slug' => 'python-dasar',
                'name' => 'Python Dasar',
                'category' => 'Pemrograman',
                'total_meetings' => 10,
                'package_fee' => 500000,
                'per_meeting_fee' => 55000,
                'registration_fee' => 150000,
                'package_discount_note' => 'Hemat Rp 50.000 jika ambil paket.',
                'is_recommended_package' => true,
                'quota' => 15,
                'passing_score' => 'Nilai min. 80',
                'has_final_project' => true,
                'final_project_brief' => 'Buat aplikasi CLI sederhana.',
                'summary' => 'Belajar dasar pemrograman Python.',
                'outputs' => ['Script otomasi', 'Proyek CLI'],
                'graduation_documents' => ['Sertifikat', 'Transkrip'],
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->assertRedirect();

        $courseClass = CourseClass::query()->where('slug', 'python-dasar')->firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/classes/{$courseClass->id}/materials", [
                'meeting_label' => 'Pertemuan 1 - 2',
                'title' => 'Variabel & Percabangan',
                'targets' => ['Memahami tipe data', 'Membuat kondisi if-else'],
                'deliverable' => 'Program kalkulator sederhana',
                'has_assignment' => true,
                'assignment_instruction' => 'Kerjakan latihan 1-5.',
                'is_final_project' => false,
                'material_file' => UploadedFile::fake()->create('modul-python.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $material = CourseMaterial::query()->where('course_class_id', $courseClass->id)->firstOrFail();
        Storage::disk('s3')->assertExists($material->material_file_path);

        $this->actingAs($admin)
            ->get("/admin/materials/{$material->id}/download/material")
            ->assertOk();

        $this->actingAs($admin)
            ->post("/admin/classes/{$courseClass->id}/schedules", [
                'session1_day' => 'Senin',
                'session1_slots' => ['09.00 - 11.00', '13.00 - 15.00'],
                'session2_day' => 'Sabtu',
                'session2_time' => '08.30 - 10.00',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('landingContent.packages.5.name', 'Paket Python Dasar')
                ->where('landingContent.schedules.5.course', 'Python Dasar')
            );
    }

    public function test_admin_can_manage_blog_posts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/admin/berita', [
                'slug' => 'pembukaan-kelas-baru',
                'category' => 'Pengumuman',
                'title' => 'Pembukaan Kelas Baru 2027',
                'published_label' => 'Desember 2026',
                'summary' => 'Pendaftaran kelas baru resmi dibuka.',
                'content' => ['Paragraf pertama artikel.', 'Paragraf kedua artikel.'],
                'is_published' => true,
            ])
            ->assertRedirect();

        $post = BlogPost::query()->where('slug', 'pembukaan-kelas-baru')->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('landingContent.blogPosts.0.title', 'Pembukaan Kelas Baru 2027')
            );

        $this->actingAs($admin)
            ->delete("/admin/berita/{$post->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('blog_posts', ['id' => $post->id]);
    }
}
