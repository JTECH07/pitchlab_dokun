<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PartnerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'type', 'organization_name', 'description', 'phone', 'city',
        'website', 'referral_code', 'commission_rate', 'is_active',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (PartnerProfile $profile) {
            if (empty($profile->referral_code)) {
                $profile->referral_code = self::generateReferralCode();
            }
            if (empty($profile->commission_rate)) {
                $profile->commission_rate = (float) config('dokun.commission_partner_rate', 0.05);
            }
        });
    }

    public static function generateReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function visits()
    {
        return $this->hasMany(PartnerReferralVisit::class, 'partner_id');
    }

    public function reservations()
    {
        return $this->hasMany(ReservationRequest::class, 'partner_id');
    }

    public function getLabelAttribute(): string
    {
        return [
            'guide' => 'Guide touristique',
            'hotel' => 'Hôtel',
            'agency' => 'Agence de voyage',
            'institution' => 'Institution culturelle',
            'researcher' => 'Chercheur',
            'partner' => 'Partenaire',
        ][$this->type] ?? 'Partenaire';
    }
}
