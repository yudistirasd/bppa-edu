<?php

namespace App\Services;

use App\Models\CourseRegistration;
use Illuminate\Contracts\View\View;

class ReceiptService
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function render(CourseRegistration $registration, bool $plain = true): View
    {
        abort_unless($registration->status === 'paid', 403, 'Kwitansi hanya tersedia untuk pendaftaran yang sudah lunas.');

        $registration->load([
            'user.participantProfile',
            'courseClass:id,name,slug,category,total_meetings,registration_fee,exam_fee,discount_percent',
            'items.courseMaterial:id,meeting_label,title,sort_order',
            'bankAccount:id,bank_name,account_number,account_holder',
            'paymentVerifier:id,name',
        ]);

        $landing = $this->landingContent->getPublicContent();
        $brand = $landing['sections']['brand']['payload'] ?? [];
        $helpdesk = $landing['sections']['helpdesk']['payload'] ?? [];

        $items = $registration->items
            ->sortBy(fn ($item) => $item->courseMaterial?->sort_order ?? 0)
            ->values();

        $subtotalAmount = (int) $registration->subtotal_amount;
        $registrationFeeAmount = (int) $registration->registration_fee_amount;
        $merchandiseAmount = (int) ($registration->merchandise_amount ?? 0);
        $totalAmount = (int) $registration->total_amount;
        $classExamFee = (int) ($registration->courseClass?->exam_fee ?? 0);
        $classRegistrationFee = (int) ($registration->courseClass?->registration_fee ?? 0);

        if ($registration->purchase_type === 'package') {
            $alreadyPaidClass = $registrationFeeAmount === 0 && $classRegistrationFee > 0;
            $examFeeAmount = $alreadyPaidClass ? 0 : $classExamFee;
            $discountAmount = max(0, ($subtotalAmount + $registrationFeeAmount + $examFeeAmount + $merchandiseAmount) - $totalAmount);
        } else {
            $examFeeAmount = max(0, $totalAmount - ($subtotalAmount + $registrationFeeAmount + $merchandiseAmount));
            $discountAmount = 0;
        }
        $adjustmentAmount = $totalAmount - ($subtotalAmount + $registrationFeeAmount + $merchandiseAmount);

        $discountPercent = 0;
        if ($registration->purchase_type === 'package' && $discountAmount > 0) {
            $grossBeforeDiscount = $subtotalAmount + $registrationFeeAmount + $examFeeAmount;
            $discountPercent = $grossBeforeDiscount > 0
                ? (int) round(($discountAmount / $grossBeforeDiscount) * 100)
                : (int) ($registration->courseClass?->discount_percent ?? 0);
        }

        $profile = $registration->user?->participantProfile;
        $photoUrl = ($registration->user && $profile?->photo_path)
            ? route('participant-photos.show', $registration->user)
            : null;

        $rawFacilities = $landing['sections']['facilities_requirements']['payload']['facilities'] ?? [];
        $facilities = collect(is_array($rawFacilities) ? $rawFacilities : [])
            ->map(fn ($item) => is_array($item) ? ($item['label'] ?? null) : (is_string($item) ? $item : null))
            ->filter(fn ($label) => is_string($label) && trim($label) !== '')
            ->map(fn (string $label) => trim($label))
            ->values()
            ->all();

        return view('peserta.receipt', [
            'registration' => $registration,
            'items' => $items,
            'adjustmentAmount' => $adjustmentAmount,
            'examFeeAmount' => $examFeeAmount,
            'discountAmount' => $discountAmount,
            'discountPercent' => $discountPercent,
            'merchandiseItems' => $registration->merchandise_items ?? [],
            'merchandiseAmount' => $merchandiseAmount,
            'photoUrl' => $photoUrl,
            'facilities' => $facilities,
            'terbilang' => trim($this->terbilang((int) $registration->total_amount)).' Rupiah',
            'isPlain' => $plain,
            'brand' => [
                'name' => $brand['name'] ?? 'Berkah Bina Prestasi Academy',
                'tagline' => $brand['tagline'] ?? 'Investasi Terjangkau, Pelayanan Ramah dan Kualitas Terjamin',
                'permit' => $brand['permit'] ?? null,
            ],
            'helpdesk' => [
                'address' => $helpdesk['address'] ?? null,
                'whatsapp' => $helpdesk['whatsapp'] ?? null,
                'email' => $helpdesk['email'] ?? null,
                'instagramHandle' => $helpdesk['instagramHandle'] ?? null,
                'websites' => is_array($helpdesk['websites'] ?? null) ? $helpdesk['websites'] : [],
            ],
        ]);
    }

    private function terbilang(int $number): string
    {
        if ($number < 0) {
            return 'Minus '.$this->terbilang(abs($number));
        }

        $words = [
            '',
            'Satu',
            'Dua',
            'Tiga',
            'Empat',
            'Lima',
            'Enam',
            'Tujuh',
            'Delapan',
            'Sembilan',
            'Sepuluh',
            'Sebelas',
        ];

        return match (true) {
            $number === 0 => 'Nol',
            $number < 12 => $words[$number],
            $number < 20 => $this->terbilang($number - 10).' Belas',
            $number < 100 => trim($words[intdiv($number, 10)].' Puluh '.($number % 10 === 0 ? '' : $this->terbilang($number % 10))),
            $number < 200 => trim('Seratus '.($number % 100 === 0 ? '' : $this->terbilang($number % 100))),
            $number < 1000 => trim($words[intdiv($number, 100)].' Ratus '.($number % 100 === 0 ? '' : $this->terbilang($number % 100))),
            $number < 2000 => trim('Seribu '.($number % 1000 === 0 ? '' : $this->terbilang($number % 1000))),
            $number < 1000000 => trim($this->terbilang(intdiv($number, 1000)).' Ribu '.($number % 1000 === 0 ? '' : $this->terbilang($number % 1000))),
            $number < 1000000000 => trim($this->terbilang(intdiv($number, 1000000)).' Juta '.($number % 1000000 === 0 ? '' : $this->terbilang($number % 1000000))),
            default => trim($this->terbilang(intdiv($number, 1000000000)).' Miliar '.($number % 1000000000 === 0 ? '' : $this->terbilang($number % 1000000000))),
        };
    }
}
