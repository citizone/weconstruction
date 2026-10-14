<?php

namespace Botble\RealEstate\QueryBuilders;

use Botble\Base\Models\BaseQueryBuilder;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Illuminate\Database\Eloquent\Builder;

class ConsultBuilder extends BaseQueryBuilder
{
    public function whereAccount(Account $account): static
    {
        // Inquiries are handled by the admin only, so agents must not see them on their listings.
        if (RealEstateHelper::sendConsultsToAdminOnly()) {
            return $this->whereRaw('1 = 0');
        }

        // Grouped so the OR does not leak past constraints chained after this scope (e.g. findOrFail).
        return $this->where(function (Builder $query) use ($account): void {
            $query
                ->whereHas('project', function (Builder $query) use ($account): void {
                    $query
                        ->where('author_type', $account::class)
                        ->where('author_id', $account->id);
                })
                ->orWhereHas('property', function (Builder $query) use ($account): void {
                    $query
                        ->where('author_type', $account::class)
                        ->where('author_id', $account->id);
                });
        });
    }
}
