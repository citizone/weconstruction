<?php

namespace Botble\RealEstate\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Botble\RealEstate\Models\Currency
 */
class CurrencyResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'symbol' => $this->symbol,
            'is_prefix_symbol' => (bool) $this->is_prefix_symbol,
            'decimals' => (int) $this->decimals,
            'exchange_rate' => (float) $this->exchange_rate,
            'is_default' => (bool) $this->is_default,
            'order' => (int) $this->order,
            'number_format_style' => $this->number_format_style,
            'space_between_price_and_currency' => (bool) $this->space_between_price_and_currency,
        ];
    }
}
