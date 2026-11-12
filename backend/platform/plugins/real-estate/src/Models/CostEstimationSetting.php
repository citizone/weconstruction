<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;

class CostEstimationSetting extends BaseModel
{
    protected $table = 'cost_estimation_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'foundations' => 'array',
        'floors' => 'array',
        'roofs' => 'array',
        'yards' => 'array',
        'packages' => 'array',
        'extra_config' => 'array',
    ];
}

