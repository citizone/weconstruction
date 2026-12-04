<?php

namespace Botble\RealEstate\Forms;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Forms\FieldOptions\NameFieldOption;
use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\RealEstate\Http\Requests\ProjectStyleRequest;
use Botble\RealEstate\Models\Style;

class ProjectStyleForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(Style::class)
            ->setValidatorClass(ProjectStyleRequest::class)
            ->add(
                'name',
                TextField::class,
                NameFieldOption::make()
                    ->required()
            )
            ->add(
                'slug',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::project-style.form.slug'))
                    ->placeholder(trans('plugins/real-estate::project-style.form.slug_placeholder'))
            )
            ->add(
                'order',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/real-estate::project-style.form.order'))
            )
            ->add(
                'status',
                SelectField::class,
                StatusFieldOption::make()
                    ->choices(BaseStatusEnum::labels())
            );
    }
}
