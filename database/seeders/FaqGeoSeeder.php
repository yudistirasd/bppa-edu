<?php

namespace Database\Seeders;

use App\Models\LandingSection;
use App\Services\LandingContentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class FaqGeoSeeder extends Seeder
{
    public function run(): void
    {
        $newFaqs = [
            [
                'id' => 'faq-lokasi',
                'question' => 'Di mana lokasi kursus Berkah Bina Prestasi Academy?',
                'answer' => 'Seluruh kegiatan belajar mengajar dilaksanakan secara tatap muka (offline) di Perumahan Mutiara Gading City, Cluster Manhattan, Kecamatan Tarumajaya, Kabupaten Bekasi.',
            ],
            [
                'id' => 'faq-usia-minimal',
                'question' => 'Berapa batas usia minimal untuk mengikuti kursus di Berkah Bina Prestasi Academy?',
                'answer' => 'Program kursus terbuka untuk peserta mulai usia minimal 9 tahun (setara kelas 4 SD) hingga pelajar, mahasiswa, dan masyarakat umum.',
            ],
            [
                'id' => 'faq-sertifikat',
                'question' => 'Apakah peserta mendapatkan sertifikat setelah lulus kursus?',
                'answer' => 'Ya. Setiap peserta yang menyelesaikan modul pembelajaran dan proyek akhir akan mendapatkan sertifikat resmi beserta transkrip nilai dari Berkah Bina Prestasi Academy.',
            ],
        ];

        $section = LandingSection::query()->firstOrNew(['key' => 'faqs']);
        $existingFaqs = is_array($section->payload)
            ? $section->payload
            : (config('landing_defaults.sections.faqs') ?? []);

        $merged = [];
        $seen = [];

        foreach ([...$newFaqs, ...$existingFaqs] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item['answer'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }
            $key = mb_strtolower($question);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = [
                'id' => (string) ($item['id'] ?? 'faq-' . (count($merged) + 1)),
                'question' => $question,
                'answer' => $answer,
            ];
        }

        $priorityOrder = [
            'di mana lokasi kursus berkah bina prestasi academy?' => 1,
            'berapa batas usia minimal untuk mengikuti kursus di berkah bina prestasi academy?' => 2,
            'bagaimana cara daftar dan login peserta?' => 3,
            'apa syarat usia dan perlengkapan peserta?' => 4,
            'bagaimana sistem pembayaran & akses modul?' => 5,
            'bagaimana akses masuk bagi peserta dari luar cluster?' => 6,
            'apakah orang tua mendapat laporan kehadiran?' => 7,
            'apakah peserta mendapatkan sertifikat setelah lulus kursus?' => 8,
            'apa garansi dan standar kelulusannya?' => 9,
        ];

        usort($merged, static function (array $a, array $b) use ($priorityOrder): int {
            $rankA = $priorityOrder[mb_strtolower($a['question'])] ?? 100;
            $rankB = $priorityOrder[mb_strtolower($b['question'])] ?? 100;

            return $rankA <=> $rankB;
        });

        $section->payload = $merged;
        $section->is_visible = $section->exists ? $section->is_visible : true;
        $section->save();

        Cache::forget(LandingContentService::CACHE_KEY);
    }
}
