<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\CustomFieldEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\CustomFieldResource;
use Botble\RealEstate\Models\CustomField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomFieldController extends BaseController
{
    /**
     * List all custom fields
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $fields = CustomField::query()
            ->with(['options'])
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('keyword') . '%');
            })
            ->when($request->filled('type'), function ($q) use ($request) {
                $q->where('type', $request->input('type'));
            })
            ->orderBy('order')
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $fields,
            'message' => trans('plugins/real-estate::real-estate.api_messages.custom_fields_retrieved'),
        ]);
    }

    /**
     * Get available custom field types or single field info
     */
    public function getInfo(Request $request): JsonResponse
    {
        if ($request->filled('id')) {
            $field = CustomField::query()->with(['options'])->findOrFail($request->input('id'));

            return response()->json([
                'success' => true,
                'data' => new CustomFieldResource($field),
                'message' => trans('plugins/real-estate::real-estate.api_messages.custom_field_info_retrieved'),
            ]);
        }

        $types = class_exists(CustomFieldEnum::class) && method_exists(CustomFieldEnum::class, 'labels')
            ? collect(CustomFieldEnum::labels())->map(fn ($label, $val) => ['value' => $val, 'label' => $label])->values()
            : [
                ['value' => 'text', 'label' => trans('plugins/real-estate::real-estate.api_messages.custom_field_text')],
                ['value' => 'number', 'label' => trans('plugins/real-estate::real-estate.api_messages.custom_field_number')],
                ['value' => 'dropdown', 'label' => trans('plugins/real-estate::real-estate.api_messages.custom_field_dropdown')],
                ['value' => 'checkbox', 'label' => trans('plugins/real-estate::real-estate.api_messages.custom_field_checkbox')],
                ['value' => 'radio', 'label' => trans('plugins/real-estate::real-estate.api_messages.custom_field_radio')],
            ];

        return response()->json([
            'success' => true,
            'data' => [
                'types' => $types,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.custom_field_types_retrieved'),
        ]);
    }

    /**
     * Get single custom field
     */
    public function show(int|string $id): JsonResponse
    {
        $field = CustomField::query()->with(['options'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new CustomFieldResource($field),
            'message' => trans('plugins/real-estate::real-estate.api_messages.custom_field_retrieved'),
        ]);
    }

    /**
     * Store new custom field
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'order' => ['nullable', 'integer'],
            'is_global' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array'],
        ]);

        $customField = new CustomField();
        $customField->fill($request->all());
        $customField->authorable_type = 'Botble\\ACL\\Models\\User';
        $customField->authorable_id = auth()->id() ?: 1;
        $customField->save();

        if ($request->has('options')) {
            $customField->saveRelations($request->all());
        }

        $customField->load('options');

        return response()->json([
            'success' => true,
            'data' => new CustomFieldResource($customField),
            'message' => trans('plugins/real-estate::real-estate.api_messages.custom_field_created'),
        ], 201);
    }

    /**
     * Update custom field
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $customField = CustomField::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'order' => ['nullable', 'integer'],
            'is_global' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array'],
        ]);

        $customField->fill($request->all());
        $customField->save();

        if ($request->has('options')) {
            $customField->saveRelations($request->all());
        }

        $customField->load('options');

        return response()->json([
            'success' => true,
            'data' => new CustomFieldResource($customField),
            'message' => trans('plugins/real-estate::real-estate.api_messages.custom_field_updated'),
        ]);
    }

    /**
     * Delete custom field
     */
    public function destroy(int|string $id): JsonResponse
    {
        $customField = CustomField::query()->findOrFail($id);
        $customField->delete();

        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.custom_field_deleted'),
        ]);
    }
}

