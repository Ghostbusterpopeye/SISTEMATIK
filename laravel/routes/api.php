<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LeaderboardController as LeaderboardApiController;
use App\Http\Controllers\Api\MateriController as MateriApiController;
use App\Http\Controllers\Api\QuizController as QuizApiController;
use App\Http\Controllers\Api\SertifikatController as SertifikatApiController;
use App\Http\Controllers\Api\TtsController as ApiTtsController; // Diimpor dengan alias ApiTtsController
use Illuminate\Support\Facades\Route;

// === PUBLIC ROUTES ===
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/login/siswa', [AuthController::class, 'loginSiswa']);
    Route::post('/login/guru', [AuthController::class, 'loginGuru']);
});

// Foto Profil Siswa Public (CORS enabled untuk mobile/web)
Route::get('/siswa/foto/{path}', [AuthController::class, 'serveFoto'])->where('path', '.*');

// === SISWA (token auth) ===
Route::middleware(['auth:sanctum', 'throttle:60,1'])->prefix('siswa')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/profil', [AuthController::class, 'profilSiswa']);
    Route::put('/profil', [AuthController::class, 'updateProfilSiswa']);
    Route::post('/profil/foto', [AuthController::class, 'updateFotoSiswa']);
    Route::delete('/profil/foto', [AuthController::class, 'hapusFotoSiswa']);
    Route::put('/profil/password', [AuthController::class, 'updatePasswordSiswa']);

    // Materi
    Route::get('/materi', [MateriApiController::class, 'index']);
    Route::get('/materi/{materi}', [MateriApiController::class, 'show']);
    Route::get('/materi/{materi}/file', [MateriApiController::class, 'serveFile']);
    Route::post('/materi/{materi}/selesai', [MateriApiController::class, 'tandaiSelesai']);

    // Quiz
    Route::get('/materi/{materi}/quiz', [QuizApiController::class, 'index']);
    Route::get('/quiz/{quiz}', [QuizApiController::class, 'kerjakan']);
    Route::post('/quiz/{quiz}', [QuizApiController::class, 'submit']);

    // Leaderboard
    Route::get('/leaderboard', [LeaderboardApiController::class, 'index']);

    // Sertifikat
    Route::get('/sertifikat', [SertifikatApiController::class, 'index']);
    Route::get('/sertifikat/{sertifikat}/download', [SertifikatApiController::class, 'download']);
    Route::post('/sertifikat', [SertifikatApiController::class, 'upload']);
    Route::delete('/sertifikat/{sertifikat}', [SertifikatApiController::class, 'destroy']);

    // TTS
    Route::post('/tts', [ApiTtsController::class, 'synthesize']);
});
