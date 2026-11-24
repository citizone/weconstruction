@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">{{ trans('plugins/real-estate::real-estate.frontend_pages.title') }}</h1>
            <p class="text-muted mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.description') }}</p>
        </div>
    </div>

    @if ($pages->isNotEmpty())
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-body p-2">
                <ul class="nav nav-pills flex-wrap gap-1">
                    <li class="nav-item">
                        <a href="{{ route('real-estate.settings.frontend-pages') }}" class="nav-link py-2 px-3 active fw-bold">
                            <i class="ti ti-list me-1"></i>
                            {{ trans('plugins/real-estate::real-estate.frontend_pages.all_pages') }}
                        </a>
                    </li>
                    @foreach ($pages as $p)
                        <li class="nav-item">
                            <a href="{{ route('real-estate.settings.frontend-pages.edit', $p->slug) }}" class="nav-link py-2 px-3">
                                <i class="ti ti-file me-1"></i>
                                {{ $p->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if (session('success_msg'))
        <div class="alert alert-success">{{ session('success_msg') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <h2 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.create_page') }}</h2>
        </div>
        <div class="card-body">
            {!! Form::open(['route' => 'real-estate.settings.frontend-pages.store', 'method' => 'POST', 'class' => 'row g-3 align-items-end']) !!}
                <div class="col-12 col-md-4">
                    <label class="form-label" for="page-name">{{ trans('plugins/real-estate::real-estate.frontend_pages.name') }}</label>
                    <input id="page-name" class="form-control" type="text" name="name" value="{{ old('name') }}" required maxlength="120">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="page-slug">{{ trans('plugins/real-estate::real-estate.frontend_pages.slug') }}</label>
                    <input id="page-slug" class="form-control" type="text" name="slug" value="{{ old('slug') }}" required maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*">
                    <small class="text-muted">{{ trans('plugins/real-estate::real-estate.frontend_pages.slug_help') }}</small>
                </div>
                <div class="col-12 col-md-4">
                    <button class="btn btn-primary" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.create') }}</button>
                </div>
            {!! Form::close() !!}
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ trans('plugins/real-estate::real-estate.frontend_pages.name') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.frontend_pages.slug') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.frontend_pages.sections') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.frontend_pages.status') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.frontend_pages.updated_at') }}</th>
                        <th class="text-end">{{ trans('plugins/real-estate::real-estate.frontend_pages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pages as $page)
                        <tr>
                            <td class="fw-semibold">{{ $page->name }}</td>
                            <td><code>{{ $page->slug }}</code></td>
                            <td>{{ $page->sections_count }}</td>
                            <td>
                                <span class="badge {{ $page->status === 'published' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ trans('plugins/real-estate::real-estate.frontend_pages.status_' . $page->status) }}
                                </span>
                            </td>
                            <td>{{ $page->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-primary" href="{{ route('real-estate.settings.frontend-pages.edit', $page->slug) }}">
                                    {{ trans('plugins/real-estate::real-estate.frontend_pages.edit') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">{{ trans('plugins/real-estate::real-estate.frontend_pages.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
