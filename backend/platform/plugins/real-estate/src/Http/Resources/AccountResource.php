<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Account
 */
class AccountResource extends JsonResource
{
    public function toArray($request): array
    {
        // This resource is served both to the public (GET agents/{id}) and to the owner
        // (GET account/profile). Contact details follow the same hide gates as the web agent
        // page; the credit balance is private and returned only to the account itself.
        $isSelf = ($user = $request->user()) instanceof Account && $user->getKey() === $this->getKey();
        $hideEmail = $this->hide_email || setting('real_estate_hide_agency_email', false);
        $hidePhone = $this->hide_phone || setting('real_estate_hide_agency_phone', false);

        return [
                'id' => $this->id,
                'name' => $this->name,
                'first_name' => $this->first_name,
                'last_name' => $this->last_name,
                'email' => ($isSelf || ! $hideEmail) ? $this->email : null,
                'phone' => ($isSelf || ! $hidePhone) ? $this->phone : null,
                'avatar' => $this->avatar_url,
                'dob' => $this->dob,
                'gender' => $this->gender,
                'description' => $this->description,
                // Present when the controller ran withCount() (GET agents/{id}) — the app's
                // public agent profile shows "N listings / N projects" from these; without
                // them it fell back to 0 for every agent.
                'properties_count' => $this->whenNotNull($this->properties_count),
                'projects_count' => $this->whenNotNull($this->projects_count),
            ] + (($isSelf && RealEstateHelper::isEnabledCreditsSystem()) ? [
                'credits' => $this->credits,
                'formatted_credits' => $this->credits === 1
                    ? trans('plugins/real-estate::account.credit_singular')
                    : trans('plugins/real-estate::account.credit_plural', ['count' => number_format($this->credits)]),
            ] : []);
    }
}
