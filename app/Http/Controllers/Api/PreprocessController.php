<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\TextPreprocessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreprocessController extends Controller
{
    /** @var array<string, string> */
    private const LABELS = [
        'case_folding' => 'Case Folding',
        'cleaning' => 'Cleaning',
        'tokenisasi' => 'Tokenisasi',
        'filtering' => 'Filtering',
        'stemming' => 'Stemming',
    ];

    /** @var array<string, string> */
    private const DESKRIPSI = [
        'case_folding' => 'Mengubah seluruh huruf menjadi huruf kecil (lowercase).',
        'cleaning' => 'Menghapus URL, mention, hashtag, tanda baca, dan karakter non-alfabet, lalu merapikan spasi.',
        'tokenisasi' => 'Memecah teks bersih menjadi daftar token kata.',
        'filtering' => 'Membuang stopword bahasa Indonesia dan token dengan panjang kurang dari tiga karakter.',
        'stemming' => 'Mengubah kata berimbuhan menjadi bentuk dasar (representasi PHP untuk tampilan web).',
    ];

    public function __invoke(Request $request, TextPreprocessor $preprocessor): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $text = $validated['text'];
        $steps = $preprocessor->process($text);

        if ($steps['text_final'] === '') {
            return response()->json([
                'error' => 'tidak_dapat_diproses',
            ], 422);
        }

        $ordered = ['case_folding', 'cleaning', 'tokenisasi', 'filtering', 'stemming'];

        $result = [];

        foreach ($ordered as $key) {
            $step = $steps[$key] ?? null;

            if ($step === null) {
                continue;
            }

            $result[] = [
                'key' => $key,
                'label' => self::LABELS[$key] ?? ucfirst($key),
                'deskripsi' => self::DESKRIPSI[$key] ?? '',
                'output' => $step['output'],
                'token_count' => $step['token_count'],
            ];
        }

        return response()->json([
            'text_input' => $text,
            'text_final' => $steps['text_final'] ?? '',
            'steps' => $result,
        ]);
    }
}
