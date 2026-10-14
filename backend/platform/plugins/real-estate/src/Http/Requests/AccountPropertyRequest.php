<?php

namespace Botble\RealEstate\Http\Requests;

use Botble\RealEstate\Http\Requests\PropertyRequest as BaseRequest;

class AccountPropertyRequest extends BaseRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['moderation_status']);

        return [
            ...$rules,
            'content' => ['required', 'string', 'max:300000'],
            // Distance to a facility is optional for app listings — an agent can add a
            // facility (school, hospital, ...) without specifying an exact distance.
            'facilities.*.distance' => ['nullable', 'string', 'max:50'],
            // The agent API route is properties/{id}, so the parent's unique rule (which
            // ignores route('property')) can't see the current record on update and the
            // listing's own unique_id collides with itself. Ignore route('id') instead.
            'unique_id' => 'nullable|string|max:120|unique:re_properties,unique_id,' . $this->route('id'),
        ];
    }
}
