<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Supports\Enum;
use Illuminate\Http\Resources\Json\JsonResource;

class FeatureResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'icon' => $this->icon,
            // The Feature model does not cast `status`, so it comes through as a plain string. Emit
            // {value,label} for consistency with facilities/enums (app `Feature.status: EnumOption`).
            'status' => $this->statusOption(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    protected function statusOption(): ?array
    {
        $status = $this->status;

        if (! $status) {
            return null;
        }

        if (! $status instanceof Enum) {
            $status = (new BaseStatusEnum())->make((string) $status);
        }

        return [
            'value' => $status->getValue(),
            'label' => $status->label(),
        ];
    }
}
