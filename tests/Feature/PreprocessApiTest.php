<?php

test('preprocess mengembalikan lima tahap untuk teks valid', function () {
    $response = $this->postJson(route('api.preprocess'), [
        'text' => 'Game ini sangat bagus dan seru, recommended!',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'text_input',
            'text_final',
            'steps' => [
                '*' => [
                    'key',
                    'label',
                    'deskripsi',
                    'output',
                    'token_count',
                ],
            ],
        ]);

    $keys = $response->json('steps');
    expect(array_column($keys, 'key'))->toBe([
        'case_folding',
        'cleaning',
        'tokenisasi',
        'filtering',
        'stemming',
    ]);

    expect($response->json('steps.0.label'))->toBe('Case Folding');
    expect($response->json('steps.4.label'))->toBe('Stemming');
    expect($response->json('text_final'))->toBeString();
});

test('preprocess mengembalikan 422 untuk teks kosong atau terlalu panjang', function () {
    $this->postJson(route('api.preprocess'), ['text' => ''])
        ->assertStatus(422);

    $this->postJson(route('api.preprocess'), ['text' => str_repeat('a', 1001)])
        ->assertStatus(422);
});

test('preprocess mengembalikan 422 untuk teks tanpa token valid', function () {
    $this->postJson(route('api.preprocess'), ['text' => '!!!...###'])
        ->assertStatus(422)
        ->assertJsonPath('error', 'tidak_dapat_diproses');
});

test('preprocess memproses contoh ulasan Bab IV dengan benar', function () {
    $response = $this->postJson(route('api.preprocess'), [
        'text' => 'Aku tidak mempermasalahkan gacha operator dan senjata.',
    ]);

    $response->assertOk();

    $steps = $response->json('steps');
    $stemming = $steps[4]['output'] ?? '';
    expect($stemming)->toContain('masalah');
});
