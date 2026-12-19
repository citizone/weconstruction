<?php

namespace Botble\ACL\Forms;

use Botble\ACL\Http\Requests\UpdateProfileRequest;
use Botble\ACL\Models\User;
use Botble\Base\Forms\FieldOptions\EmailFieldOption;
use Botble\Base\Forms\FieldOptions\PhoneNumberFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\PhoneNumberField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;

class ProfileForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(User::class)
            ->template('core/base::forms.form-no-wrap')
            ->setFormOption('id', 'profile-form')
            ->setValidatorClass(UpdateProfileRequest::class)
            ->setMethod('PUT')
            ->columns()
            ->add(
                'first_name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('core/acl::users.info.first_name'))
                    ->placeholder(trans('core/acl::users.first_name_placeholder'))
                    ->required()
                    ->maxLength(30)
            )
            ->add(
                'last_name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('core/acl::users.info.last_name'))
                    ->placeholder(trans('core/acl::users.last_name_placeholder'))
                    ->required()
                    ->maxLength(30)
            )
            ->add(
                'username',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('core/acl::users.username'))
                    ->placeholder(trans('core/acl::users.username_placeholder'))
                    ->required()
                    ->maxLength(30)
            )
            ->add('email', TextField::class, EmailFieldOption::make()->required()->placeholder(trans('core/acl::users.email_placeholder')))
            ->add(
                'phone',
                PhoneNumberField::class,
                PhoneNumberFieldOption::make()
                    ->label(trans('core/acl::users.phone'))
                    ->placeholder(trans('core/acl::users.phone_placeholder'))
                    ->maxLength(20)
                    ->withCountryCodeSelection()
            )
            ->add(
                'blog_expertise',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('core/acl::users.blog_expertise'))
                    ->placeholder(trans('core/acl::users.blog_expertise_placeholder'))
                    ->maxLength(500)
                    ->colspan(2)
            )
            ->add('author_slug', TextField::class, TextFieldOption::make()->label('Author URL slug (/tac-gia/...)')->placeholder('nguyen-van-a')->maxLength(120))
            ->add('author_title', TextField::class, TextFieldOption::make()->label('Author job title')->placeholder('Kiến trúc sư trưởng')->maxLength(255))
            ->add('author_bio', TextareaField::class, TextareaFieldOption::make()->label('Author biography')->colspan(2))
            ->add('author_credentials', TextareaField::class, TextareaFieldOption::make()->label('Degrees & certificates (one per line)')->colspan(2))
            ->add('author_experience', TextareaField::class, TextareaFieldOption::make()->label('Professional experience')->colspan(2))
            ->add('author_projects', TextareaField::class, TextareaFieldOption::make()->label('Featured projects (one per line)')->colspan(2))
            ->setActionButtons(view('core/acl::users.profile.actions')->render());
    }
}
