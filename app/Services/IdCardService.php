<?php

namespace App\Services;

use App\Models\IdCard;
use App\Models\ProfileChangeRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The digital student card. A card reported lost stays closed until the office gives a new one. */
class IdCardService
{
    private const YEARS = 4;

    public static function of(User $student): IdCard
    {
        $card = IdCard::where('user_id', $student->id)->first() ?? IdCard::firstOrCreate(['user_id' => $student->id], [
            'card_no' => IdCard::generateCardNo($student), 'token' => IdCard::generateUniqueToken(),
            'issued_at' => now(), 'expires_at' => self::end(), 'status' => 'active',
            'approved_by' => self::office(), 'approved_at' => now(),
        ]);
        // The card follows the account: while the student studies here it is renewed when it runs out.
        if ($card->status !== 'revoked' && (! $card->expires_at || $card->expires_at->isPast())) {
            $card->update(['expires_at' => self::end(), 'status' => 'active']);
        }

        return $card;
    }

    /** @return array<string, mixed> */
    public static function shown(User $student): array
    {
        $card = self::of($student);

        return [
            'number' => $card->card_no,
            'link' => route('id.verify', ['token' => $card->token]),
            'issued_at' => $card->issued_at?->toIso8601String(),
            'expires_at' => $card->expires_at?->toIso8601String(),
            'state' => $card->status === 'revoked' ? 'lost' : 'active',
            'asked' => $card->status === 'revoked' && self::waiting($student)->exists(),
        ];
    }

    /** A new QR code: the old one stops working at once. */
    public static function newCode(User $student): void
    {
        $card = self::of($student);
        abort_if($card->status === 'revoked', 422, 'កាតនេះបានរាយការណ៍ថាបាត់។ សូមរង់ចាំការិយាល័យចេញកាតថ្មី។ (This card was reported lost. Wait for the office to give a new one.)');
        $card->update(['token' => IdCard::generateUniqueToken()]);
    }

    /** Closes the card at once and asks the office for a new one. */
    public static function lost(User $student): void
    {
        self::of($student);
        DB::transaction(function () use ($student) {
            $card = IdCard::where('user_id', $student->id)->lockForUpdate()->firstOrFail();
            $card->update(['status' => 'revoked']);
            if (! self::waiting($student)->exists()) {
                ProfileChangeRequest::create([
                    'user_id' => $student->id, 'field_name' => 'id_card', 'old_value' => $card->card_no,
                    'new_value' => 'new', 'reason' => 'និស្សិតរាយការណ៍ថាបាត់កាត (The student reported the card lost)', 'status' => 'pending',
                ]);
            }
        });
        AdminInboxService::forget();
    }

    public static function replace(User $student): void
    {
        self::of($student)->update([
            'card_no' => IdCard::generateCardNo($student), 'token' => IdCard::generateUniqueToken(), 'status' => 'active',
            'issued_at' => now(), 'expires_at' => self::end(), 'approved_at' => now(),
        ]);
    }

    private static function waiting(User $student)
    {
        return ProfileChangeRequest::where(['user_id' => $student->id, 'field_name' => 'id_card', 'status' => 'pending']);
    }

    private static function end(): Carbon
    {
        return now('Asia/Phnom_Penh')->addYears(self::YEARS)->endOfMonth()->utc();
    }

    private static function office(): ?int
    {
        return User::whereIn('role', ['admin', 'super_admin'])->value('id');
    }
}
