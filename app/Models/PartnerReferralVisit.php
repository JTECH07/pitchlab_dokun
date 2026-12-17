<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerReferralVisit extends Model
{
    protected $fillable = ['partner_id', 'path', 'ip', 'user_agent'];

    public function partner()
    {
        return $this->belongsTo(PartnerProfile::class, 'partner_id');
    }
}
