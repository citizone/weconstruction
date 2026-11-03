<?php

namespace Botble\Location\Http\Requests;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Rules\OnOffRule;
use Botble\Support\Http\Requests\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CountryRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:250'],
            'code' => ['required', 'string', 'max:1230'],
            'nationality' => ['nullable', 'string', 'max:120'],
            'order' => ['required', 'integer', 'min:0', 'max:127'],
            'status' => [Rule::in(BaseStatusEnum::values())],
            'is_default' => [new OnOffRule()],
        ];

        if ($this->user()?->isSuperUser()) {
            $hasHidden = false;
            try {
                $hasHidden = Schema::hasColumn('countries', 'is_hidden');
            } catch (\Throwable) {
                $hasHidden = false;
            }

            if ($hasHidden) {
                $rules['is_hidden'] = [new OnOffRule()];
            }
        }

        return $rules;
    }
}
