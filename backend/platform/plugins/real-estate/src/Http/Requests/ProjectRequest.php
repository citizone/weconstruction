<?php

namespace Botble\RealEstate\Http\Requests;

use Botble\Base\Facades\BaseHelper;
use Botble\RealEstate\Enums\ProjectStatusEnum;
use Botble\RealEstate\Models\Category;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProjectRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
            'content' => ['nullable', 'string', 'max:100000'],
            'number_block' => ['numeric', 'min:0', 'max:100000', 'nullable'],
            'number_floor' => ['numeric', 'min:0', 'max:100000', 'nullable'],
            'number_flat' => ['numeric', 'min:0', 'max:100000', 'nullable'],
            'price_from' => ['numeric', 'min:0', 'nullable', 'max:' . 1_000_000_000_000],
            'price_to' => ['numeric', 'min:0', 'nullable', 'max:' . 1_000_000_000_000],
            'latitude' => ['max:20', 'nullable', 'regex:/^[-]?(([0-8]?[0-9])\.(\d+))|(90(\.0+)?)$/'],
            'longitude' => [
                'max:20',
                'nullable',
                'regex:/^[-]?((((1[0-7][0-9])|([0-9]?[0-9]))\.(\d+))|180(\.0+)?)$/',
            ],
            'zip_code' => ['nullable', ...BaseHelper::getZipcodeValidationRule(true)],
            'status' => Rule::in(ProjectStatusEnum::values()),
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'exists:re_categories,id'],
            'unique_id' => 'nullable|string|max:120|unique:re_projects,unique_id,' . $this->route('project'),
            'date_finish' => ['nullable', 'date'],
            'date_sell' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:191'],
            'facilities' => ['nullable', 'array'],
            'facilities.*.id' => ['required', 'exists:re_facilities,id'],
            'facilities.*.distance' => ['required', 'string', 'max:50'],
            'private_notes' => ['nullable', 'string', 'max:10000'],
            'custom_fields.*.name' => ['required', 'string', 'max:255'],
            'custom_fields.*.value' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The interior-design page filters projects by two admin-managed category
     * groups: parent categories with slugs "cong-trinh" (building type) and
     * "phong-cach" (design style). A project must carry at least one child
     * category from EACH group so both filters always work. The rule only
     * applies once both groups exist in admin, so existing saves keep working
     * until the groups are created.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $categoryIds = array_filter((array) $this->input('categories', []));

            if (! $categoryIds) {
                return; // rules() already reports the required error
            }

            $groupIds = Category::query()
                ->whereHas('slugable', function ($query): void {
                    $query->whereIn('key', ['cong-trinh', 'phong-cach']);
                })
                ->pluck('id', 'id');

            if ($groupIds->count() < 2) {
                return; // Groups not created in admin yet: keep the basic rule only
            }

            $selectedParentIds = Category::query()
                ->whereIn('id', $categoryIds)
                ->pluck('parent_id')
                ->unique();

            $groupLabels = [
                'cong-trinh' => 'Công trình',
                'phong-cach' => 'Phong cách',
            ];

            foreach ($groupLabels as $slug => $label) {
                $groupId = Category::query()
                    ->whereHas('slugable', function ($query) use ($slug): void {
                        $query->where('key', $slug);
                    })
                    ->value('id');

                if ($groupId && ! $selectedParentIds->contains($groupId)) {
                    $validator->errors()->add(
                        'categories',
                        "Dự án phải thuộc ít nhất 1 danh mục con thuộc nhóm {$label}."
                    );
                }
            }
        });
    }

    public function attributes(): array
    {
        return [
            'facilities.*.distance' => trans('plugins/real-estate::property.distance_key'),
            'custom_fields.*.name' => trans('plugins/real-estate::custom-fields.name'),
            'custom_fields.*.value' => trans('plugins/real-estate::custom-fields.name'),
        ];
    }
}
