<?php

namespace Tests\Feature\Api;

use App\Models\PenggunaSiswa;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TtsApiTest extends TestCase
{
    public function test_tts_validasi_text_wajib_diisi(): void
    {
        $this->siswaTerautentikasi();

        $response = $this->postJson('/api/siswa/tts', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);
    }

    public function test_tts_validasi_text_maksimal_2000_karakter(): void
    {
        $this->siswaTerautentikasi();

        $response = $this->postJson('/api/siswa/tts', [
            'text' => str_repeat('a', 2001),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);
    }

    public function test_tts_mengembalikan_file_dari_cache_jika_sudah_ada(): void
    {
        $this->siswaTerautentikasi();
        Storage::fake('public');
        $text = 'Halo selamat belajar Python.';
        $voiceId = config('services.elevenlabs.voice_id') ?: 'pNInz6obpgDQGcFmaJgB';
        $cacheKey = 'tts/'.md5($text.$voiceId).'.mp3';

        Storage::disk('public')->put($cacheKey, 'dummy-audio-content');

        $response = $this->postJson('/api/siswa/tts', [
            'text' => $text,
        ]);

        $response->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');
    }

    public function test_tts_gagal_jika_api_key_tidak_dikonfigurasi(): void
    {
        $this->siswaTerautentikasi();
        Storage::fake('public');
        config(['services.elevenlabs.key' => null]);
        putenv('ELEVENLABS_API_KEY=');

        $response = $this->postJson('/api/siswa/tts', [
            'text' => 'Teks baru tanpa cache.',
        ]);

        $response->assertStatus(500)
            ->assertJsonPath('message', 'ElevenLabs API key tidak dikonfigurasi di file .env.');
    }

    public function test_tts_berhasil_generate_dan_simpan_cache_saat_api_key_tersedia(): void
    {
        $this->siswaTerautentikasi();
        Storage::fake('public');
        config(['services.elevenlabs.key' => 'fake-api-key-test']);

        Http::fake([
            'https://api.elevenlabs.io/*' => Http::response('fake-binary-audio-mp3', 200, [
                'Content-Type' => 'audio/mpeg',
            ]),
        ]);

        $text = 'Materi ini membahas fungsi print pada Python.';
        $response = $this->postJson('/api/siswa/tts', [
            'text' => $text,
        ]);

        $response->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');

        $voiceId = config('services.elevenlabs.voice_id') ?: 'pNInz6obpgDQGcFmaJgB';
        $cacheKey = 'tts/'.md5($text.$voiceId).'.mp3';
        $this->assertTrue(Storage::disk('public')->exists($cacheKey));
    }

    public function test_tts_menolak_permintaan_tanpa_token(): void
    {
        $this->postJson('/api/siswa/tts', [
            'text' => 'Halo tanpa token.',
        ])->assertUnauthorized();
    }

    private function siswaTerautentikasi(): PenggunaSiswa
    {
        $siswa = new PenggunaSiswa([
            'nisn' => '0051234561',
            'nama_lengkap' => 'Andi Pratama',
        ]);

        Sanctum::actingAs($siswa, ['*']);

        return $siswa;
    }
}
