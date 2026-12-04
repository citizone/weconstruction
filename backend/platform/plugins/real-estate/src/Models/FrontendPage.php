<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FrontendPage extends BaseModel
{
    protected $table = 'frontend_pages';

    protected $guarded = ['id'];

    protected $casts = [
        'seo' => 'array',
        'settings' => 'array',
    ];

    public function sections(): HasMany
    {
        return $this->hasMany(FrontendPageSection::class, 'page_id')->orderBy('sort_order');
    }
}
