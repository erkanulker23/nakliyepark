<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Ihale;
use App\Models\Teklif;
use App\Models\UserNotification;
use App\Notifications\TeklifReceivedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Teklif verme kuralları tek yerde. Tüm kontroller firma satırı kilitliyken yapılır;
 * böylece aynı anda gönderilen istekler aylık limiti veya tek teklif kuralını aşamaz.
 */
class TeklifService
{
    public const AMOUNT_RULES = 'required|numeric|min:1|max:99999999';

    public static function place(Request $request): Teklif
    {
        $data = $request->validate([
            'ihale_id' => 'required|integer|exists:ihaleler,id',
            'amount' => self::AMOUNT_RULES,
            'message' => 'nullable|string|max:500',
        ]);

        $companyId = $request->user()->company?->id;
        if (! $companyId) {
            self::fail('Önce firma bilgilerinizi girin.');
        }

        try {
            [$teklif, $ihale, $company] = DB::transaction(function () use ($companyId, $data) {
                $company = Company::whereKey($companyId)->lockForUpdate()->firstOrFail();

                if (! $company->isApproved()) {
                    self::fail('Firmanız henüz onaylı değil.');
                }
                if ($company->isBlocked()) {
                    self::fail('Firmanız engellenmiştir. Teklif veremezsiniz.');
                }
                if (! $company->hasPackage()) {
                    self::fail('İhalelere fiyat verebilmek için abonelik paketiniz olmalıdır. Paket satın almak için lütfen bizimle iletişime geçin.');
                }
                if (! $company->canSendTeklif()) {
                    self::fail('Bu ay için teklif limitiniz dolmuştur ('.$company->teklif_limit.' teklif). Paket yükseltmek için lütfen bizimle iletişime geçin.');
                }

                $ihale = Ihale::whereKey($data['ihale_id'])->lockForUpdate()->first();
                if (! $ihale || ! $ihale->isPublished()) {
                    self::fail('Bu ihale artık teklif kabul etmiyor.');
                }
                if (Teklif::withTrashed()->where('ihale_id', $ihale->id)->where('company_id', $company->id)->exists()) {
                    self::fail('Bu ihale için zaten teklif verdiniz.');
                }

                $teklif = Teklif::create([
                    'ihale_id' => $ihale->id,
                    'company_id' => $company->id,
                    'amount' => $data['amount'],
                    'message' => $data['message'] ?? null,
                    'status' => 'pending',
                ]);

                return [$teklif, $ihale, $company];
            });
        } catch (UniqueConstraintViolationException) {
            self::fail('Bu ihale için zaten teklif verdiniz.');
        }

        self::notify($teklif, $ihale, $company);

        return $teklif->setRelation('ihale', $ihale);
    }

    private static function notify(Teklif $teklif, Ihale $ihale, Company $company): void
    {
        $tutar = number_format((float) $teklif->amount, 0, ',', '.').' ₺';
        AdminNotifier::notify('teklif_submitted', "{$company->name} ihaleye teklif verdi: {$ihale->from_city} → {$ihale->to_city} - {$tutar}", 'Yeni teklif', ['url' => route('admin.ihaleler.show', $ihale)]);

        if ($ihale->user_id && $ihale->user) {
            UserNotification::notify($ihale->user, 'teklif_received', "{$company->name} firması ihalenize {$tutar} teklif verdi.", 'Yeni teklif geldi', ['url' => route('musteri.ihaleler.show', $ihale)]);
            SafeNotificationService::sendToUser($ihale->user, new TeklifReceivedNotification($ihale, $teklif), 'teklif_received_musteri');
        } elseif ($ihale->guest_contact_email) {
            SafeNotificationService::sendToEmail($ihale->guest_contact_email, new TeklifReceivedNotification($ihale, $teklif), 'teklif_received_guest');
        }
    }

    private static function fail(string $message): never
    {
        session()->flash('error', $message);

        throw ValidationException::withMessages(['teklif' => $message]);
    }
}
