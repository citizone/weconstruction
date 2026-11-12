<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;

class QuotationConstructionSetting extends BaseModel
{
    protected $table = 'quotation_construction_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'default_land_area' => 'float',
        'default_basement_area' => 'float',
        'building_types' => 'array',
        'packages' => 'array',
        'floors' => 'array',
        'mezzanines' => 'array',
        'foundations' => 'array',
        'ground_floor_heights' => 'array',
        'basements' => 'array',
        'roofs' => 'array',
        'yards' => 'array',
        'quotation_items' => 'array',
        'extra_config' => 'array',
    ];
}

