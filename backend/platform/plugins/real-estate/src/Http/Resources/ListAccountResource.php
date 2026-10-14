<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\RealEstate\Models\Account;
use Illuminate\Http\Resources\Json\JsonResource;

class ListAccountResource extends JsonResource
{
    public function toArray($request): array
    {
        // Honour the same contact-hiding gates as the web agent page: the account's own
        // hide_email/hide_phone plus the site-wide agency settings. The owner viewing their own
        // record always sees their contact details.
        $isSelf = ($user = $request->user()) instanceof Account && $user->getKey() === $this->getKey();
        $hideEmail = $this->hide_email || setting('real_estate_hide_agency_email', false);
        $hidePhone = $this->hide_phone || setting('real_estate_hide_agency_phone', false);

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'display_name' => $this->name,
            'username' => $this->username,
            'email' => ($isSelf || ! $hideEmail) ? $this->email : null,
            'phone' => ($isSelf || ! $hidePhone) ? $this->phone : null,
            'description' => $this->description,
            'is_featured' => $this->is_featured,
            'is_public_profile' => $this->is_public_profile,
            'avatar_url' => $this->avatar_url,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'properties_count' => $this->properties_count ?? 0,
            'projects_count' => $this->projects_count ?? 0,
        ];
    }
}
