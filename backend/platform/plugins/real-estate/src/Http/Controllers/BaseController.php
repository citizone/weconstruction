<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController as Controller;
use Illuminate\Support\Facades\Route;

abstract class BaseController extends Controller
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.name'));
    }

    public function show(int|string $id)
    {
        $currentRoute = Route::currentRouteName();
        if ($currentRoute) {
            $editRoute = preg_replace('/\.show$/', '.edit', $currentRoute);
            if ($editRoute !== $currentRoute && Route::has($editRoute)) {
                return redirect()->route($editRoute, $id);
            }
        }

        return redirect()->back();
    }
}
