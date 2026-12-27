<?php

namespace App\Support;

/**
 * Pra-pemrosesan teks tunggal untuk ditampilkan per tahap di web.
 *
 * Tiga dokumen contoh di Bab IV (baris CSV 31, 79, dan 167) menggunakan alur
 * yang sama: case folding → cleaning → tokenisasi → filtering → stemming.
 * Implementasi PHP ini adalah versi representasi untuk tampilan web (demo/
 * visualisasi); pipeline pelatihan nyata tetap di Python + Sastrawi
 * (ml-pipeline/src/preprocess.php), yang tidak diubah oleh kelas ini.
 *
 * @see CsvReviewImporter untuk tokenisasi artefak yang sama.
 */
class TextPreprocessor
{
    /** @var list<string> (diurutkan panjang menurun agar awalan panjang cocok dulu) */
    private const PREFIXES = [
        'memper', 'mengem', 'meny', 'meng', 'peng', 'pem', 'mem', 'men',
        'ber', 'per', 'pe', 'me', 'be', 'di', 'ter', 'ke',
    ];

    /** @var list<string> (diurutkan panjang menurun) */
    private const SUFFIXES = ['nya', 'kan', 'an', 'i'];

    /** @var list<string> (diurutkan panjang menurun) */
    private const CONFIX_SUFFIXES = ['kan', 'an', 'i'];

    /** @var list<string> (diurutkan panjang menurun) */
    private const CONFIX_PREFIXES = [
        'memper', 'mengem', 'meny', 'meng', 'peng', 'pem', 'mem', 'men',
        'ber', 'per', 'pe', 'me', 'be', 'di', 'ter', 'ke',
    ];

    /** @var array<int, string> */
    private array $stopwords;

    public function __construct()
    {
        $this->stopwords = $this->loadStopwords();
    }

    /**
     * Jalankan semua lima tahap dan keluarkan hasil masing-masing tahap.
     *
     * @return array{case_folding: array{label: string, deskripsi: string, output: string, token_count: int},
     *             cleaning: array{label: string, deskripsi: string, output: string, token_count: int},
     *             tokenisasi: array{label: string, deskripsi: string, output: string, token_count: int},
     *             filtering: array{label: string, deskripsi: string, output: string, token_count: int},
     *             stemming: array{label: string, deskripsi: string, output: string, token_count: int},
     *             text_final: string}
     */
    public function process(string $text): array
    {
        $raw = (string) $text;

        $caseFolding = mb_strtolower($raw);
        $cleaning = $this->cleaning($caseFolding);
        $tokens = $this->tokenize($cleaning);
        $filtered = $this->filtering($tokens);
        $stemmed = $this->stemming($filtered);

        return [
            'case_folding' => [
                'label' => 'Case Folding',
                'deskripsi' => 'Mengubah seluruh huruf menjadi huruf kecil (lowercase).',
                'output' => $caseFolding,
                'token_count' => null,
            ],
            'cleaning' => [
                'label' => 'Cleaning',
                'deskripsi' => 'Menghapus URL, mention, hashtag, tanda baca, dan karakter non-alfabet, lalu merapikan spasi.',
                'output' => $cleaning,
                'token_count' => null,
            ],
            'tokenisasi' => [
                'label' => 'Tokenisasi',
                'deskripsi' => 'Memecah teks bersih menjadi daftar token kata.',
                'output' => '['.implode(', ', array_map(fn (string $t): string => '"'.$t.'"', $tokens)).']',
                'token_count' => count($tokens),
            ],
            'filtering' => [
                'label' => 'Filtering',
                'deskripsi' => 'Membuang stopword bahasa Indonesia dan token dengan panjang kurang dari tiga karakter.',
                'output' => '['.implode(', ', array_map(fn (string $t): string => '"'.$t.'"', $filtered)).']',
                'token_count' => count($filtered),
            ],
            'stemming' => [
                'label' => 'Stemming',
                'deskripsi' => 'Mengubah kata berimbuhan menjadi bentuk dasar (representasi PHP untuk tampilan web).',
                'output' => '['.implode(', ', array_map(fn (string $t): string => '"'.$t.'"', $stemmed)).']',
                'token_count' => count($stemmed),
            ],
            'text_final' => implode(' ', $stemmed),
        ];
    }

    /**
     * Case folding: lowercase.
     */
    public function caseFolding(string $text): string
    {
        return mb_strtolower($text);
    }

    /**
     * Cleaning: hapus URL/mention/hashtag, non-alfabet, rapikan spasi.
     */
    public function cleaning(string $text): string
    {
        $cleaned = preg_replace('/http\S+|www\.\S+/u', ' ', $text);
        $cleaned = preg_replace('/@\w+/u', ' ', $cleaned);
        $cleaned = preg_replace('/#\w+/u', ' ', $cleaned);
        $cleaned = preg_replace('/[^a-zA-Z\s]/u', ' ', $cleaned);
        $cleaned = preg_replace('/\s+/u', ' ', $cleaned);

        return trim($cleaned);
    }

    /**
     * Tokenisasi: pecah teks pada spasi.
     *
     * @return list<string>
     */
    public function tokenize(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        return array_values(array_filter(explode(' ', $text), fn (string $t): bool => $t !== ''));
    }

    /**
     * Filtering: buang stopword + token < 3 karakter.
     *
     * @param  list<string>  $tokens
     * @return list<string>
     */
    public function filtering(array $tokens): array
    {
        return array_values(array_filter(
            $tokens,
            fn (string $token): bool => mb_strlen($token) >= 3 && ! in_array($token, $this->stopwords, true),
        ));
    }

    /**
     * Stemming (representasi PHP): hapus awalan/akhiran umum bahasa Indonesia.
     *
     * @param  list<string>  $tokens
     * @return list<string>
     */
    public function stemming(array $tokens): array
    {
        return array_values(array_map(fn (string $token): string => $this->stemWord($token), $tokens));
    }

    private function stemWord(string $word): string
    {
        // Coba satu transformasi saja per kata, tanpa rantai:
        // konfiks → awalan → akhiran. Hasil yang sudah diubah tidak diproses
        // ulang, sehingga kata dasar seperti "nanti" tidak ikut di-stem lagi.

        // 1. Konfiks (awalan + akhiran, contoh: memper...kan → masalah)
        foreach (self::CONFIX_SUFFIXES as $suffix) {
            if (
                mb_strlen($word) > 3
                && mb_substr($word, -mb_strlen($suffix)) === $suffix
            ) {
                $candidate = mb_substr($word, 0, -mb_strlen($suffix));

                foreach (self::CONFIX_PREFIXES as $prefix) {
                    if (
                        mb_strlen($candidate) > 2
                        && mb_substr($candidate, 0, mb_strlen($prefix)) === $prefix
                    ) {
                        $stripped = mb_substr($candidate, mb_strlen($prefix));
                        if ($stripped !== '' && $stripped !== $word) {
                            return $stripped;
                        }
                    }
                }
            }
        }

        // 2. Awalan tunggal (contoh: di-, me-, ber-, peng-)
        foreach (self::PREFIXES as $prefix) {
            if (
                mb_strlen($word) > mb_strlen($prefix) + 2
                && mb_substr($word, 0, mb_strlen($prefix)) === $prefix
            ) {
                $stripped = mb_substr($word, mb_strlen($prefix));
                if ($stripped !== '' && $stripped !== $word) {
                    return $stripped;
                }
            }
        }

        // 3. Akhiran tunggal (contoh: -kan, -i, -an, -nya)
        foreach (self::SUFFIXES as $suffix) {
            if (
                mb_strlen($word) > mb_strlen($suffix) + 2
                && mb_substr($word, -mb_strlen($suffix)) === $suffix
            ) {
                $stripped = mb_substr($word, 0, -mb_strlen($suffix));
                if ($stripped !== '' && $stripped !== $word) {
                    return $stripped;
                }
            }
        }

        return $word;
    }

    /**
     * @return array<int, string>
     */
    private function loadStopwords(): array
    {
        $path = resource_path('stopwords-id.txt');

        if (! is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return [];
        }

        $stopwords = array_map(
            fn (string $line): string => mb_strtolower(trim($line)),
            array_values(array_filter($lines)),
        );

        return array_values(array_filter($stopwords, fn (string $line): bool => $line !== ''));
    }
}
