<?php

namespace Botble\Location\Tables;

use Botble\Location\Models\Country;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\CreatedAtBulkChange;
use Botble\Table\BulkChanges\NameBulkChange;
use Botble\Table\BulkChanges\StatusBulkChange;
use Botble\Table\BulkChanges\TextBulkChange;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\Columns\YesNoColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CountryTable extends TableAbstract
{
    public function setup(): void
    {
        $hasHiddenColumn = false;
        try {
            if (! Schema::hasColumn('countries', 'is_hidden')) {
                Schema::table('countries', function (Blueprint $table): void {
                    $table->boolean('is_hidden')->default(false);
                });
            }
            $hasHiddenColumn = Schema::hasColumn('countries', 'is_hidden');
        } catch (\Throwable) {
            $hasHiddenColumn = false;
        }

        $isSuperUser = auth()->guard()->user()?->isSuperUser();

        $columns = [
            IdColumn::make(),
            NameColumn::make()->route('country.edit'),
            Column::make('nationality')
                ->title(trans('plugins/location::country.nationality'))
                ->alignStart(),
        ];

        if ($hasHiddenColumn && $isSuperUser) {
            $columns[] = YesNoColumn::make('is_hidden')
                ->title(trans('plugins/location::country.is_hidden'))
                ->alignStart();
        }

        $columns[] = CreatedAtColumn::make();
        $columns[] = StatusColumn::make();

        $this
            ->model(Country::class)
            ->addColumns($columns)
            ->addHeaderAction(CreateHeaderAction::make()->route('country.create'))
            ->addActions([
                EditAction::make()->route('country.edit'),
                DeleteAction::make()->route('country.destroy'),
            ])
            ->addBulkAction(DeleteBulkAction::make()->permission('country.destroy'))
            ->addBulkChanges([
                TextBulkChange::make()
                    ->name('nationality')
                    ->title(trans('plugins/location::country.nationality')),
                NameBulkChange::make(),
                StatusBulkChange::make(),
                CreatedAtBulkChange::make(),
            ])
            ->queryUsing(function (Builder $query) use ($hasHiddenColumn, $isSuperUser) {
                if ($hasHiddenColumn && ! $isSuperUser) {
                    $query->notHidden();
                }

                $select = [
                    'id',
                    'name',
                    'nationality',
                    'created_at',
                    'status',
                ];

                if ($hasHiddenColumn) {
                    $select[] = 'is_hidden';
                }

                return $query->select($select);
            });
    }
}
