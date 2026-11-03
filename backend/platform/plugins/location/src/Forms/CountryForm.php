<?php

namespace Botble\Location\Forms;

use Botble\Base\Forms\FieldOptions\IsDefaultFieldOption;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\NameFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\SortOrderFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\Location\Http\Requests\CountryRequest;
use Botble\Location\Models\Country;
use Illuminate\Support\Facades\Schema;

class CountryForm extends FormAbstract
{
    public function setup(): void
    {
        $form = $this
            ->model(Country::class)
            ->setValidatorClass(CountryRequest::class)
            ->add('name', TextField::class, NameFieldOption::make()->required())
            ->add(
                'code',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/location::country.code'))
                    ->placeholder(trans('plugins/location::country.code_placeholder'))
                    ->maxLength(3)
                    ->helperText(trans('plugins/location::country.code_helper'))
                    ->required()
            )
            ->add(
                'nationality',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/location::country.nationality'))
                    ->placeholder(trans('plugins/location::country.nationality'))
                    ->maxLength(120)
            )
            ->add('order', NumberField::class, SortOrderFieldOption::make())
            ->add('is_default', OnOffField::class, IsDefaultFieldOption::make());

        if (auth()->guard()->user()?->isSuperUser()) {
            $hasHidden = false;
            try {
                $hasHidden = Schema::hasColumn('countries', 'is_hidden');
            } catch (\Throwable) {
                $hasHidden = false;
            }

            if ($hasHidden) {
                $form->add(
                    'is_hidden',
                    OnOffField::class,
                    OnOffFieldOption::make()
                        ->label(trans('plugins/location::country.is_hidden'))
                        ->value((bool) ($this->getModel()?->is_hidden ?? false))
                        ->helperText(trans('plugins/location::country.is_hidden_helper'))
                );
            }
        }

        $form
            ->add('status', SelectField::class, StatusFieldOption::make())
            ->add('image', MediaImageField::class, MediaImageFieldOption::make())
            ->setBreakFieldPoint('status');
    }
}
