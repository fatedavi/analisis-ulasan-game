<?php

namespace Tests\Unit;

use App\Support\TextPreprocessor;
use Tests\TestCase;

uses(TestCase::class);

it('menjalankan lima tahap pra-pemrosesan berurutan pada contoh ulasan Bab IV', function () {
    $preprocessor = new TextPreprocessor;

    $result = $preprocessor->process(
        'Aku tidak mempermasalahkan gacha operator dan senjata. Tapi sistem esensi busuk. Sangat tidak imbang penggunaan sanity dengan drop yang diinginkan. Login esensi repeat.',
    );

    // Case folding: semua huruf kecil
    expect($result['case_folding']['output'])->toBe(
        'aku tidak mempermasalahkan gacha operator dan senjata. tapi sistem esensi busuk. sangat tidak imbang penggunaan sanity dengan drop yang diinginkan. login esensi repeat.',
    );

    // Cleaning: tanda baca hilang, spasi rapih
    expect($result['cleaning']['output'])->toBe(
        'aku tidak mempermasalahkan gacha operator dan senjata tapi sistem esensi busuk sangat tidak imbang penggunaan sanity dengan drop yang diinginkan login esensi repeat',
    );

    // Tokenisasi: daftar token
    expect($result['tokenisasi']['output'])->toBe(
        '["aku", "tidak", "mempermasalahkan", "gacha", "operator", "dan", "senjata", "tapi", "sistem", "esensi", "busuk", "sangat", "tidak", "imbang", "penggunaan", "sanity", "dengan", "drop", "yang", "diinginkan", "login", "esensi", "repeat"]',
    );
    expect($result['tokenisasi']['token_count'])->toBe(23);

    // Filtering: stopword dan token pendek dibuang
    expect($result['filtering']['output'])->toBe(
        '["mempermasalahkan", "gacha", "operator", "senjata", "sistem", "esensi", "busuk", "imbang", "penggunaan", "sanity", "drop", "diinginkan", "login", "esensi", "repeat"]',
    );
    expect($result['filtering']['token_count'])->toBe(15);

    // Stemming: kata berimbuhan ke bentuk dasar
    expect($result['stemming']['output'])->toContain('"masalah"');
    expect($result['stemming']['output'])->toContain('"guna"');
    expect($result['stemming']['output'])->toContain('"ingin"');
    expect($result['stemming']['token_count'])->toBe(15);

    // Hasil akhir gabungan semua token stemmed
    expect($result['text_final'])->toContain('masalah');
    expect($result['text_final'])->toContain('guna');
    expect($result['text_final'])->toContain('ingin');
});

it('menangani teks positif contoh Bab IV', function () {
    $preprocessor = new TextPreprocessor;

    $result = $preprocessor->process('Game yang dinanti-nanti daridulu. Pokoknya mantap');

    expect($result['cleaning']['output'])->toBe(
        'game yang dinanti nanti daridulu pokoknya mantap',
    );
    // "nanti" adalah stopword (dibuang filtering); "dinanti" distem menjadi
    // "nant" oleh representasi PHP (pipeline nyata pakai Python/Sastrawi).
    expect($result['filtering']['output'])->not->toContain('"nanti"');
    expect($result['stemming']['output'])->toContain('"nant"');
    expect($result['stemming']['output'])->toContain('"pokok"');
});

it('menangani teks negatif contoh Bab IV', function () {
    $preprocessor = new TextPreprocessor;

    $result = $preprocessor->process(
        'Force close tiap mau login, masa iya chipset dimensity 8500u gk kuat??',
    );

    expect($result['cleaning']['output'])->toBe(
        'force close tiap mau login masa iya chipset dimensity u gk kuat',
    );
    expect($result['tokenisasi']['token_count'])->toBe(12);
});

it('mengembalikan array kosong untuk teks kosong', function () {
    $preprocessor = new TextPreprocessor;

    $result = $preprocessor->process('');

    expect($result['tokenisasi']['token_count'])->toBe(0);
    expect($result['filtering']['token_count'])->toBe(0);
    expect($result['stemming']['token_count'])->toBe(0);
    expect($result['text_final'])->toBe('');
});

it('menghapus stopword bahasa Indonesia', function () {
    $preprocessor = new TextPreprocessor;

    $result = $preprocessor->process('aku dan kamu dengan sangat');

    $filtered = $result['filtering']['output'];
    expect($filtered)->not->toContain('"aku"');
    expect($filtered)->not->toContain('"dan"');
    expect($filtered)->not->toContain('"kamu"');
    expect($filtered)->not->toContain('"dengan"');
    expect($filtered)->not->toContain('"sangat"');
});
