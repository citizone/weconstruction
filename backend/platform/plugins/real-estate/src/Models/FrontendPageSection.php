<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FrontendPageSection extends BaseModel
{
    protected $table = 'frontend_page_sections';

    protected $guarded = ['id'];

    protected $casts = [
        'content' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(FrontendPage::class, 'page_id');
    }
}
