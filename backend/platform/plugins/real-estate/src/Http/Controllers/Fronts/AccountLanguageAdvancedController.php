<?php

namespace Botble\RealEstate\Http\Controllers\Fronts;

use Botble\Base\Models\BaseModel;
use Botble\LanguageAdvanced\Http\Controllers\LanguageAdvancedController;
use Botble\LanguageAdvanced\Http\Requests\LanguageAdvancedRequest;
use Botble\LanguageAdvanced\Supports\LanguageAdvancedManager;
use Botble\RealEstate\Forms\AccountPropertyForm;
use Botble\RealEstate\Forms\Fronts\ProfileForm;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Property;

class AccountLanguageAdvancedController extends LanguageAdvancedController
{
    /**
     * Translatable models the account dashboard edits, mapped to the front form that renders them.
     * Anything else posted to this route is rejected.
     */
    protected const FORMS = [
        Property::class => AccountPropertyForm::class,
        Account::class => ProfileForm::class,
    ];

    public function save(int|string $id, LanguageAdvancedRequest $request)
    {
        // The parent controller loads whatever model class the request names. Only allow the
        // models this dashboard edits, and only records owned by the signed-in account.
        $record = $this->findOwnedRecord((string) $request->input('model'), $id);

        abort_unless($record, 404);

        // Fall back to the locale being edited when no language meta box posted one,
        // otherwise the parent skips saving the translated slug.
        $language = LanguageAdvancedManager::getTranslationLocale();

        if (! $request->filled('language') && LanguageAdvancedManager::isValidLanguageCode($language)) {
            $request->merge(['language' => $language]);
        }

        $request->merge([
            'model' => $record::class,
            'form' => self::FORMS[$record::class],
            'slug_id' => $record->slugable?->getKey(),
        ]);

        return parent::save($record->getKey(), $request);
    }

    /**
     * Mirrors the ownership check of AccountPropertyController::edit(); the profile form only
     * ever edits the signed-in account itself.
     */
    protected function findOwnedRecord(string $model, int|string $id): ?BaseModel
    {
        $accountId = auth('account')->id();

        if (! $accountId) {
            return null;
        }

        return match ($model) {
            Property::class => Property::query()
                ->where([
                    'id' => $id,
                    'author_id' => $accountId,
                    'author_type' => Account::class,
                ])
                ->first(),
            Account::class => (string) $id === (string) $accountId ? Account::query()->find($accountId) : null,
            default => null,
        };
    }
}
