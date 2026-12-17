<?php

namespace Tests\Feature;

use App\Mail\PerusahaanDisetujuiMail;
use App\Mail\PerusahaanDitolakMail;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotifikasiVerifikasiPerusahaanTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::factory()->create([
            'role'     => 'admin',
            'password' => Hash::make('password123'),
        ]);
    }

    private function buatAkunPerusahaan(string $status = Perusahaan::STATUS_PENDING, ?string $alasan = null): array
    {
        $passwordPlain = 'RahasiaPerusahaan123!';

        $user = User::factory()->create([
            'name'     => 'PT Maju Jaya',
            'email'    => 'hrd@majujaya.test',
            'username' => 'majujaya',
            'role'     => 'perusahaan',
            'password' => Hash::make($passwordPlain),
        ]);

        $perusahaan = Perusahaan::create([
            'user_id'          => $user->id,
            'nama'             => 'PT Maju Jaya',
            'bidang'           => 'Teknologi Informasi',
            'alamat'           => 'Jl. Sudirman No. 1',
            'status'           => $status,
            'alasan_penolakan' => $alasan,
        ]);

        return [$user, $perusahaan, $passwordPlain];
    }

    private function assertMailableDiproses(string $mailableClass, callable $callback): void
    {
        $queuedMatches = Mail::queued($mailableClass, $callback);
        $sentMatches   = Mail::sent($mailableClass, $callback);

        $this->assertTrue(
            $queuedMatches->isNotEmpty() || $sentMatches->isNotEmpty(),
            "Mailable [{$mailableClass}] tidak ditemukan baik pada antrean (queue) maupun pengiriman langsung (sent)."
        );
    }

    private function assertTidakAdaMailableDiproses(): void
    {
        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    public function test_setujui_perusahaan_mengubah_status_dan_mengirim_email_tanpa_password(): void
    {
        Mail::fake();

        $admin = $this->buatAdmin();
        [$user, $perusahaan, $passwordPlain] = $this->buatAkunPerusahaan(Perusahaan::STATUS_PENDING);

        $response = $this->actingAs($admin)
            ->patchJson("/api/admin/perusahaan/{$perusahaan->id}/setujui");

        $response->assertOk();

        $this->assertDatabaseHas('perusahaans', [
            'id'     => $perusahaan->id,
            'status' => Perusahaan::STATUS_AKTIF,
        ]);

        $this->assertMailableDiproses(
            PerusahaanDisetujuiMail::class,
            function (PerusahaanDisetujuiMail $mail) use ($user, $passwordPlain): bool {
                $rendered = $mail->render();

                return $mail->hasTo($user->email)
                    && str_contains($rendered, (string) $mail->loginUrl)
                    && !str_contains($rendered, $passwordPlain);
            }
        );
    }

    public function test_tolak_perusahaan_menyimpan_alasan_dan_mengirim_email_alasan_serta_tindak_lanjut(): void
    {
        Mail::fake();

        $admin = $this->buatAdmin();
        [$user, $perusahaan] = $this->buatAkunPerusahaan(Perusahaan::STATUS_PENDING);
        $alasan = 'Dokumen legalitas belum lengkap';

        $response = $this->actingAs($admin)
            ->patchJson("/api/admin/perusahaan/{$perusahaan->id}/tolak", [
                'alasan' => $alasan,
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('perusahaans', [
            'id'               => $perusahaan->id,
            'status'           => Perusahaan::STATUS_DITOLAK,
            'alasan_penolakan' => $alasan,
        ]);

        $this->assertMailableDiproses(
            PerusahaanDitolakMail::class,
            function (PerusahaanDitolakMail $mail) use ($user, $alasan): bool {
                $rendered = $mail->render();

                return $mail->hasTo($user->email)
                    && str_contains($rendered, $alasan)
                    && str_contains($rendered, (string) $mail->tindakLanjut);
            }
        );
    }

    public function test_email_tidak_dikirim_ulang_jika_status_tidak_berubah(): void
    {
        Mail::fake();

        $admin = $this->buatAdmin();
        [, $perusahaan] = $this->buatAkunPerusahaan(Perusahaan::STATUS_AKTIF);

        $this->actingAs($admin)
            ->patchJson("/api/admin/perusahaan/{$perusahaan->id}/setujui")
            ->assertStatus(409);

        $this->assertTidakAdaMailableDiproses();
    }

    public function test_login_perusahaan_ditolak_403_saat_status_pending(): void
    {
        [$user, , $passwordPlain] = $this->buatAkunPerusahaan(Perusahaan::STATUS_PENDING);

        $response = $this->postJson('/api/perusahaan/login', [
            'email'    => $user->email,
            'password' => $passwordPlain,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'status'  => false,
                'message' => 'Akun perusahaan masih menunggu verifikasi admin.',
                'data'    => [
                    'status' => 'pending',
                ],
            ]);
    }

    public function test_login_perusahaan_ditolak_403_saat_status_ditolak_beserta_alasan(): void
    {
        $alasan = 'NIB tidak valid';
        [$user, , $passwordPlain] = $this->buatAkunPerusahaan(Perusahaan::STATUS_DITOLAK, $alasan);

        $response = $this->postJson('/api/perusahaan/login', [
            'email'    => $user->email,
            'password' => $passwordPlain,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'status'  => false,
                'message' => 'Pendaftaran perusahaan ditolak. Alasan: ' . $alasan,
                'data'    => [
                    'status' => 'ditolak',
                    'alasan' => $alasan,
                ],
            ]);
    }

    public function test_login_perusahaan_berhasil_saat_status_aktif(): void
    {
        [$user, , $passwordPlain] = $this->buatAkunPerusahaan(Perusahaan::STATUS_AKTIF);

        $response = $this->postJson('/api/perusahaan/login', [
            'email'    => $user->email,
            'password' => $passwordPlain,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.role', 'perusahaan')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);
    }
}