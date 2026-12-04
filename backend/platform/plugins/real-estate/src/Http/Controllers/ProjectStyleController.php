<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Events\BeforeEditContentEvent;
use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\RealEstate\Forms\ProjectStyleForm;
use Botble\RealEstate\Http\Requests\ProjectStyleRequest;
use Botble\RealEstate\Models\Style;
use Botble\RealEstate\Repositories\Interfaces\StyleInterface;
use Botble\RealEstate\Tables\ProjectStyleTable;
use Exception;
use Illuminate\Http\Request;

class ProjectStyleController extends BaseController
{
    public function __construct(protected StyleInterface $styleRepository)
    {
        parent::__construct();

        $this
            ->breadcrumb()
            ->add(trans('plugins/real-estate::project-style.name'), route('project_style.index'));
    }

    public function index(ProjectStyleTable $dataTable)
    {
        $this->pageTitle(trans('plugins/real-estate::project-style.name'));

        return $dataTable->renderTable();
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/real-estate::project-style.create'));

        return ProjectStyleForm::create()->renderForm();
    }

    public function store(ProjectStyleRequest $request)
    {
        $style = $this->styleRepository->create($request->input());

        event(new CreatedContentEvent(PROJECT_STYLE_MODULE_SCREEN_NAME, $request, $style));

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('project_style.index'))
            ->setNextUrl(route('project_style.edit', $style->id))
            ->withCreatedSuccessMessage();
    }

    public function edit(int|string $id, Request $request)
    {
        /**
         * @var Style $style
         */
        $style = Style::query()->findOrFail($id);

        $this->pageTitle(trans('plugins/real-estate::project-style.edit') . ' "' . $style->name . '"');

        event(new BeforeEditContentEvent($request, $style));

        return ProjectStyleForm::createFromModel($style)->renderForm();
    }

    public function update(int|string $id, ProjectStyleRequest $request)
    {
        $style = Style::query()->findOrFail($id);

        $style->fill($request->input());
        $style->save();

        event(new UpdatedContentEvent(PROJECT_STYLE_MODULE_SCREEN_NAME, $request, $style));

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('project_style.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(int|string $id, Request $request)
    {
        try {
            $style = Style::query()->findOrFail($id);
            $style->delete();

            event(new DeletedContentEvent(PROJECT_STYLE_MODULE_SCREEN_NAME, $request, $style));

            return $this
                ->httpResponse()
                ->setMessage(trans('core/base::notices.delete_success_message'));
        } catch (Exception $exception) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($exception->getMessage());
        }
    }
}
