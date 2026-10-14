<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\Media\Facades\RvMedia;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'content' => $this->content,
            'property_id' => $this->property_id,
            'project_id' => $this->project_id,
            // Flatten the enum cast — the app renders this inside <Text>, and a raw
            // {value,label} object is not a valid React child (crash). Same pattern as
            // ReviewResource.
            'status' => $this->status?->getValue(),
            'status_label' => $this->status?->label(),
            // Which kind of listing the consult is about (matches the app's ConsultType).
            'type' => $this->project_id ? 'project' : 'property',
            // Listing refs for the agent Leads screens ("Regarding listing" card + deep
            // link). Only present when the account endpoints eager-load them; the public
            // store response omits them.
            'property' => $this->whenLoaded('property', fn () => $this->property ? [
                'id' => $this->property->id,
                'name' => $this->property->name,
                'slug' => $this->property->slug,
                'image' => $this->property->image ? RvMedia::getImageUrl($this->property->image) : null,
            ] : null),
            'project' => $this->whenLoaded('project', fn () => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
                'slug' => $this->project->slug,
                'image' => $this->project->image ? RvMedia::getImageUrl($this->project->image) : null,
            ] : null),
            // Admin-defined consult custom-field answers, stored as a name=>value map —
            // emit as [{name,value}] rows for the lead detail screen.
            'consult_custom_fields' => collect($this->custom_fields ?? [])
                ->map(fn ($value, $name) => ['name' => (string) $name, 'value' => (string) $value])
                ->values()
                ->all(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
