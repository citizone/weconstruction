<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\ConsultCustomFieldTypeEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Requests\SendConsultRequest;
use Botble\RealEstate\Http\Resources\ConsultResource;
use Botble\RealEstate\Http\Resources\CustomFieldResource;
use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\ConsultCustomField;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ConsultController extends BaseController
{
    /**
     * Send consultation request
     *
      Construction
     * @bodyParam name string required The name of the person. Example: John Doe
     * @bodyParam email string required The email address. Example: john@example.com
     * @bodyParam phone string The phone number. Example: +1234567890
     * @bodyParam content string required The consultation message. Example: I'm interested in this property.
     * @bodyParam type string required The type of consultation (property or project). Example: property
     * @bodyParam data_id integer required The ID of the property or project. Example: 1
     * @bodyParam consult_custom_fields array Custom field values.
     */
    public function store(SendConsultRequest $request)
    {
        if (! RealEstateHelper::isEnabledConsultForm()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Consultation form is disabled');
        }

        try {
            $sendTo = null;
            $link = null;
            $subject = null;

            if ($request->input('type') == 'project') {
                $request->merge(['project_id' => $request->input('data_id')]);
                $project = Project::query()
                    ->where('id', $request->input('data_id'))
                    ->with('author')
                    ->first();

                if ($project) {
                    $link = $project->url;
                    $subject = $project->name;

                    if (! RealEstateHelper::sendConsultsToAdminOnly() && $project->author?->email) {
                        $sendTo = $project->author->email;
                    }
                }
            } else {
                $request->merge(['property_id' => $request->input('data_id')]);
                $property = Property::query()
                    ->where('id', $request->input('data_id'))
                    ->with('author')
                    ->first();

                if ($property) {
                    $link = $property->url;
                    $subject = $property->name;

                    if (! RealEstateHelper::sendConsultsToAdminOnly() && $property->author?->email) {
                        $sendTo = $property->author->email;
                    }
                }
            }

            // Whitelist inbound fields — never spread $request->input() into create(): Consult's
            // fillable includes `status` and `custom_fields`, so a client could otherwise pre-mark
            // a lead as read or inject an arbitrary custom_fields payload (custom_fields is rebuilt
            // server-side from consult_custom_fields below). `status` is left to its column default.
            $data = [
                ...$request->only(['name', 'email', 'phone', 'content', 'project_id', 'property_id']),
                'ip_address' => $request->ip(),
            ];

            if (Arr::has($data, 'consult_custom_fields')) {
                $customFields = ConsultCustomField::query()
                    ->wherePublished()
                    ->with('options')
                    ->get();

                $data['custom_fields'] = collect($data['consult_custom_fields'])
                    ->mapWithKeys(function ($item, $id) use ($customFields) {
                        $field = $customFields->firstWhere('id', $id);

                        if (! $field) {
                            return [];
                        }

                        $option = $field->options->firstWhere('value', $item);

                        $value = match ($field->type->getValue()) {
                            ConsultCustomFieldTypeEnum::CHECKBOX => $item ? trans('plugins/real-estate::real-estate.yes') : trans('plugins/real-estate::real-estate.no'),
                            ConsultCustomFieldTypeEnum::RADIO, ConsultCustomFieldTypeEnum::DROPDOWN => $option?->label,
                            default => $item,
                        };

                        return [$field->name => $value];
                    })->all();
            }

            $consult = Consult::query()->create($data);

            $emailHandler = EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
                ->setVariableValues([
                    'consult_name' => $consult->name,
                    'consult_email' => $consult->email,
                    'consult_phone' => $consult->phone,
                    'consult_content' => $consult->content,
                    'consult_link' => $link,
                    'consult_subject' => $subject,
                    'consult_ip_address' => $consult->ip_address,
                    'consult_custom_fields' => $data['custom_fields'] ?? [],
                ]);

            // Send notification to the agent, or to the admin when there is no agent email (null recipient)
            $emailHandler->sendUsingTemplate('notice', $sendTo);

            // Send confirmation to the person who submitted the consult request
            if ($consult->email) {
                $emailHandler->sendUsingTemplate('sender-confirmation', $consult->email);
            }

            return $this
                ->httpResponse()
                ->setData(new ConsultResource($consult))
                ->setMessage(trans('plugins/real-estate::consult.email.success'))
                ->toApiResponse();
        } catch (Exception $exception) {
            BaseHelper::logError($exception);

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/real-estate::consult.email.failed'));
        }
    }

    /**
     * Get consultation custom fields
     *
      Construction
     */
    public function getCustomFields()
    {
        if (! RealEstateHelper::isEnabledConsultForm()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Consultation form is disabled');
        }

        $customFields = ConsultCustomField::query()
            ->wherePublished()
            ->with('options')
            ->oldest('order')
            ->get();

        return $this
            ->httpResponse()
            ->setData(CustomFieldResource::collection($customFields))
            ->toApiResponse();
    }

    /**
     * List all consultation leads (CRM Management)
     *
     CRM
     */
    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 10), 100);

        $consults = Consult::query()
            ->with(['project', 'property'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = '%' . $request->input('keyword') . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $kw)->orWhere('phone', 'like', $kw)->orWhere('email', 'like', $kw));
            })
            ->latest('id')
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ConsultResource::collection($consults))
            ->toApiResponse();
    }

    /**
     * Get single consultation lead
     *
     CRM
     */
    public function show(int|string $id)
    {
        $consult = Consult::query()->with(['project', 'property'])->findOrFail($id);

        return $this
            ->httpResponse()
            ->setData(new ConsultResource($consult))
            ->toApiResponse();
    }

    /**
     * Update consultation status / note
     *
     CRM
     */
    public function update(Request $request, int|string $id)
    {
        $consult = Consult::query()->findOrFail($id);

        $request->validate([
            'status' => ['required', 'string'],
        ]);

        $consult->status = $request->input('status');
        $consult->save();

        return $this
            ->httpResponse()
            ->setData(new ConsultResource($consult))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.consult_status_updated_success'));
    }

    /**
     * Delete consultation lead
     *
     CRM
     */
    public function destroy(int|string $id)
    {
        $consult = Consult::query()->findOrFail($id);
        $consult->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.consult_deleted_success'));
    }

    /**
     * Create consult custom field
     */
    public function storeCustomField(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'order' => ['nullable', 'integer'],
            'required' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array'],
        ]);

        $field = new ConsultCustomField();
        $field->fill($request->all());
        $field->save();

        if ($request->has('options') && method_exists($field, 'saveRelations')) {
            $field->saveRelations($request->all());
        }

        return $this
            ->httpResponse()
            ->setData(new CustomFieldResource($field))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.consult_custom_field_created_success'))
            ->setCode(201);
    }

    /**
     * Update consult custom field
     */
    public function updateCustomField(Request $request, int|string $id)
    {
        $field = ConsultCustomField::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'order' => ['nullable', 'integer'],
            'required' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array'],
        ]);

        $field->fill($request->all());
        $field->save();

        if ($request->has('options') && method_exists($field, 'saveRelations')) {
            $field->saveRelations($request->all());
        }

        return $this
            ->httpResponse()
            ->setData(new CustomFieldResource($field))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.consult_custom_field_updated_success'));
    }

    /**
     * Delete consult custom field
     */
    public function destroyCustomField(int|string $id)
    {
        $field = ConsultCustomField::query()->findOrFail($id);
        $field->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.consult_custom_field_deleted_success'));
    }
}
