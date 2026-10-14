<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\PropertyPeriodEnum;
use Botble\RealEstate\Enums\PropertyStatusEnum;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Http\Resources\CurrencyResource;
use Botble\RealEstate\Http\Resources\FacilityResource;
use Botble\RealEstate\Http\Resources\FeatureResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Currency;
use Botble\RealEstate\Models\Facility;
use Botble\RealEstate\Models\Feature;
use Illuminate\Http\Request;

/**
 * Reference data for the agent property create/edit form: category / feature / facility /
 * currency pickers, the property enums as {value,label}, and the agent's own projects for
 * the project_id selector.
 */
class MetadataController extends BaseController
{
    /**
     * Get property form metadata
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $categories = Category::query()
            ->wherePublished()
            ->select(['id', 'name'])
            ->get();

        $projects = $account->projects()
            ->select(['id', 'name'])
            ->get()
            ->map(fn ($project) => ['id' => $project->id, 'name' => $project->name]);

        return $this
            ->httpResponse()
            ->setData([
                'categories' => $categories->map(fn ($category) => ['id' => $category->id, 'name' => $category->name]),
                'features' => FeatureResource::collection(Feature::query()->get()),
                'facilities' => FacilityResource::collection(Facility::query()->get()),
                'currencies' => CurrencyResource::collection(Currency::query()->get()),
                'types' => $this->enumOptions(PropertyTypeEnum::class),
                'statuses' => $this->enumOptions(PropertyStatusEnum::class),
                'periods' => $this->enumOptions(PropertyPeriodEnum::class),
                'projects' => $projects,
            ])
            ->toApiResponse();
    }

    /**
     * Serialize an enum class to a flat [{value,label}] option list.
     *
     * Mirrors SettingController::enumOptions. Uses `labels()` (a [value => label] map) rather than
     * `values()` (which is keyed by CONSTANT_NAME and holds Enum instances) so the result is a JSON
     * ARRAY with real labels — not an object keyed by constant with empty labels.
     *
     * @param  class-string<\Botble\Base\Supports\Enum>  $enum
     */
    protected function enumOptions(string $enum): array
    {
        return collect($enum::labels())
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }
}
