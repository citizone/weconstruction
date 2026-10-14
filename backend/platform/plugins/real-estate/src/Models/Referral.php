<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;
use Botble\RealEstate\Enums\ReferralStatusEnum;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One invite: who referred whom, and whether it has paid out yet.
 *
 * `referred_id` is unique in the DB — an account can only ever be referred once, so the
 * reward cannot be farmed by re-registering with the same person's code.
 */
class Referral extends BaseModel
{
    protected $table = 're_referrals';

    protected $fillable = [
        'referrer_id',
        'referred_id',
        'status',
        'payment_id',
        'referrer_amount',
        'referred_amount',
        'credited_at',
    ];

    protected $casts = [
        'status' => ReferralStatusEnum::class,
        'referrer_amount' => 'integer',
        'referred_amount' => 'integer',
        'credited_at' => 'datetime',
    ];

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'referrer_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'referred_id');
    }

    public function payment(): BelongsTo
    {
        $paymentModel = is_plugin_active('payment')
            ? 'Botble\\Payment\\Models\\Payment'
            : BaseModel::class;

        return $this->belongsTo($paymentModel)->withDefault();
    }
}
