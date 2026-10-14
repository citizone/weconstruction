<?php

namespace Botble\RealEstate\Enums;

use Botble\Base\Facades\Html;
use Botble\Base\Supports\Enum;
use Illuminate\Support\HtmlString;

/**
 * @method static ReferralStatusEnum PENDING()
 * @method static ReferralStatusEnum CREDITED()
 * @method static ReferralStatusEnum REVERSED()
 */
class ReferralStatusEnum extends Enum
{
    /** Recorded at sign-up. No credits have been awarded yet. */
    public const PENDING = 'pending';

    /** The friend's first package purchase completed, and both sides were credited. */
    public const CREDITED = 'credited';

    /** That purchase was later refunded, so the reward was clawed back. */
    public const REVERSED = 'reversed';

    public static $langPath = 'plugins/real-estate::referral.statuses';

    public function toHtml(): HtmlString|string
    {
        return match ($this->value) {
            self::CREDITED => Html::tag('span', $this->label(), ['class' => 'badge bg-success text-success-fg']),
            self::REVERSED => Html::tag('span', $this->label(), ['class' => 'badge bg-danger text-danger-fg']),
            default => Html::tag('span', $this->label(), ['class' => 'badge bg-warning text-warning-fg']),
        };
    }
}
