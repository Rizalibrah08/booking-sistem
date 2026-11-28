<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Temuan pemindaian OWASP ZAP (NFR-SEC-01): input berbahaya harus ditolak dengan pesan
 * validasi, bukan HTTP 500; respons harus membawa header keamanan.
 */
class InputHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2030-01-01 10:00:00');
        $this->guru = User::create(['name' => 'Guru', 'email' => 'guru@test.local', 'password' => 'password', 'role' => 'guru', 'jabatan_score' => 3]);
        Asset::create(['nama_aset' => 'Aula', 'kategori' => 'ruangan', 'status' => 'tersedia']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_null_byte_in_time_field_is_a_validation_error_not_500(): void
    {
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), [
            'asset_id' => 1, 'tgl_pakai' => '2030-01-10', 'jam_mulai' => "08:00\0", 'jam_selesai' => "10\0:00",
            'tujuan' => "Rapat\0", 'urgensi_score' => 3,
        ])->assertStatus(400);

        $this->assertSame(0, Peminjaman::count());
    }

    public function test_normal_input_still_works(): void
    {
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), [
            'asset_id' => 1, 'tgl_pakai' => '2030-01-10', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
            'tujuan' => 'Rapat', 'urgensi_score' => 3,
        ])->assertStatus(302)->assertSessionHasNoErrors();

        $this->assertSame(1, Peminjaman::count());
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_error_pages_also_carry_security_headers(): void
    {
        // Rute tidak dikenal tidak masuk grup web; header harus tetap ada (retest ZAP: /sitemap.xml).
        $response = $this->get('/sitemap.xml');

        $response->assertNotFound()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeaderMissing('X-Powered-By');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_calendar_scripts_use_subresource_integrity(): void
    {
        $html = $this->actingAs($this->guru)->get(route('guru.dashboard'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'integrity="sha384-'));
        $this->assertStringContainsString('@fullcalendar/core@6.1.10/locales/id.global.min.js', $html);
    }
}
