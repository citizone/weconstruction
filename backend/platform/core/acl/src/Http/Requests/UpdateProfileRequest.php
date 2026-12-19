<?php

namespace Botble\ACL\Http\Requests;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Http\Requests\Concerns\HasPhoneFieldValidation;
use Botble\Base\Rules\EmailRule;
use Botble\Support\Http\Requests\Request;

class UpdateProfileRequest extends Request
{
    use HasPhoneFieldValidation;

    protected function prepareForValidation(): void
    {
        $this->preparePhoneForValidation();
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:120'],
            'first_name' => ['required', 'string', 'max:60', 'min:2'],
            'last_name' => ['required', 'string', 'max:60', 'min:2'],
            'email' => ['required', 'max:120', 'min:6', new EmailRule()],
            'phone' => ['nullable', ...BaseHelper::getPhoneValidationRule(true)],
            'blog_expertise' => ['nullable', 'string', 'max:500'],
            'author_slug' => ['nullable', 'string', 'alpha_dash', 'max:120'],
            'author_title' => ['nullable', 'string', 'max:255'],
            'author_bio' => ['nullable', 'string', 'max:5000'],
            'author_credentials' => ['nullable', 'string', 'max:5000'],
            'author_experience' => ['nullable', 'string', 'max:5000'],
            'author_projects' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
