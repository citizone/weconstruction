<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Http\Resources\CurrencyResource;
use Botble\RealEstate\Models\Currency;

/**
 * Public list of real-estate currencies for the app currency switcher.
 */
class CurrencyController extends BaseController
{
    /**
     * List currencies
     *
     * @group Real Estate
     */
    public function index()
    {
        $currencies = Currency::query()
            ->orderBy('order')
            ->orderByDesc('is_default')
            ->get();

        return $this
            ->httpResponse()
            ->setData(CurrencyResource::collection($currencies))
            ->toApiResponse();
    }
}
