@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">{{ trans('plugins/real-estate::real-estate.redirects.title') }}</h1>
            <p class="text-muted mb-0">{{ trans('plugins/real-estate::real-estate.redirects.description') }}</p>
        </div>
    </div>

    @if (! empty($tableMissing))
        <div class="alert alert-warning">{{ trans('plugins/real-estate::real-estate.redirects.table_missing') }}</div>
    @endif

    @if (session('error_msg'))
        <div class="alert alert-danger">{{ session('error_msg') }}</div>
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
            <h2 class="h5 mb-0">
                {{ trans('plugins/real-estate::real-estate.redirects.' . ($editing ? 'edit' : 'create')) }}
            </h2>
        </div>
        <div class="card-body">
            @if ($editing)
                {!! Form::open(['route' => ['real-estate.settings.redirects.update', $editing->id], 'method' => 'PUT', 'class' => 'row g-3 align-items-end']) !!}
            @else
                {!! Form::open(['route' => 'real-estate.settings.redirects.store', 'method' => 'POST', 'class' => 'row g-3 align-items-end']) !!}
            @endif
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="redirect-source">
                        {{ trans('plugins/real-estate::real-estate.redirects.source_path') }}
                    </label>
                    <input id="redirect-source" class="form-control" type="text" name="source_path"
                        value="{{ old('source_path', $editing?->source_path) }}"
                        placeholder="/duong-dan-cu" required maxlength="500">
                    <small class="text-muted">{{ trans('plugins/real-estate::real-estate.redirects.source_path_help') }}</small>
                </div>
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="redirect-target">
                        {{ trans('plugins/real-estate::real-estate.redirects.target_url') }}
                    </label>
                    <input id="redirect-target" class="form-control" type="text" name="target_url"
                        value="{{ old('target_url', $editing?->target_url) }}"
                        placeholder="/duong-dan-moi" required maxlength="1000">
                    <small class="text-muted">{{ trans('plugins/real-estate::real-estate.redirects.target_url_help') }}</small>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label" for="redirect-status">
                        {{ trans('plugins/real-estate::real-estate.redirects.status_code') }}
                    </label>
                    <select id="redirect-status" class="form-select" name="status_code">
                        @foreach ($statusCodes as $code)
                            <option value="{{ $code }}" @selected((int) old('status_code', $editing?->status_code ?? 301) === $code)>
                                {{ $code }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label" for="redirect-note">
                        {{ trans('plugins/real-estate::real-estate.redirects.note') }}
                    </label>
                    <input id="redirect-note" class="form-control" type="text" name="note"
                        value="{{ old('note', $editing?->note) }}" maxlength="500">
                </div>
                <div class="col-6 col-lg-1">
                    <div class="form-check">
                        <input id="redirect-active" class="form-check-input" type="checkbox" name="is_active" value="1"
                            @checked(old('is_active', $editing ? $editing->is_active : true))>
                        <label class="form-check-label" for="redirect-active">
                            {{ trans('plugins/real-estate::real-estate.redirects.is_active') }}
                        </label>
                    </div>
                </div>
                <div class="col-6 col-lg-1 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">
                        {{ trans('plugins/real-estate::real-estate.redirects.' . ($editing ? 'save' : 'create')) }}
                    </button>
                    @if ($editing)
                        <a class="btn btn-outline-secondary" href="{{ route('real-estate.settings.redirects.index') }}">
                            {{ trans('plugins/real-estate::real-estate.redirects.cancel') }}
                        </a>
                    @endif
                </div>
            {!! Form::close() !!}
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ trans('plugins/real-estate::real-estate.redirects.source_path') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.redirects.target_url') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.redirects.status_code') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.redirects.is_active') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.redirects.note') }}</th>
                        <th>{{ trans('plugins/real-estate::real-estate.redirects.updated_at') }}</th>
                        <th class="text-end">{{ trans('plugins/real-estate::real-estate.redirects.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($redirects as $redirect)
                        <tr>
                            <td><code>{{ $redirect->source_path }}</code></td>
                            <td><code>{{ $redirect->target_url }}</code></td>
                            <td><span class="badge bg-primary">{{ $redirect->status_code }}</span></td>
                            <td>
                                <span class="badge {{ $redirect->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ trans('plugins/real-estate::real-estate.redirects.' . ($redirect->is_active ? 'active' : 'inactive')) }}
                                </span>
                            </td>
                            <td>{{ $redirect->note }}</td>
                            <td>{{ $redirect->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('real-estate.settings.redirects.index', ['edit' => $redirect->id]) }}">
                                        {{ trans('plugins/real-estate::real-estate.redirects.edit') }}
                                    </a>
                                    {!! Form::open(['route' => ['real-estate.settings.redirects.toggle', $redirect->id], 'method' => 'POST', 'class' => 'd-inline']) !!}
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                            {{ trans('plugins/real-estate::real-estate.redirects.' . ($redirect->is_active ? 'deactivate' : 'activate')) }}
                                        </button>
                                    {!! Form::close() !!}
                                    {!! Form::open(['route' => ['real-estate.settings.redirects.destroy', $redirect->id], 'method' => 'DELETE', 'class' => 'd-inline', 'onsubmit' => "return confirm('" . trans('plugins/real-estate::real-estate.redirects.confirm_delete') . "')"]) !!}
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            {{ trans('plugins/real-estate::real-estate.redirects.delete') }}
                                        </button>
                                    {!! Form::close() !!}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                {{ trans('plugins/real-estate::real-estate.redirects.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
