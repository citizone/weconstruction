<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\WeconstructionRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class RedirectController extends BaseController
{
    /**
     * Active CMS-managed redirects for the Nuxt frontend middleware.
     */
    public function index(): JsonResponse
    {
        $redirects = [];

        try {
            if (Schema::hasTable('weconstruction_redirects')) {
                $redirects = WeconstructionRedirect::query()
                    ->active()
                    ->orderBy('source_path')
                    ->get(['source_path', 'target_url', 'status_code'])
                    ->map(fn (WeconstructionRedirect $redirect) => [
                        'source_path' => $redirect->source_path,
                        'target_url' => $redirect->target_url,
                        'status_code' => (int) $redirect->status_code,
                    ])
                    ->values()
                    ->all();
            }
        } catch (\Throwable) {
            $redirects = [];
        }

        return response()->json([
            'success' => true,
            'data' => $redirects,
            'message' => trans('plugins/real-estate::real-estate.redirects.retrieved_successfully'),
        ]);
    }
}
