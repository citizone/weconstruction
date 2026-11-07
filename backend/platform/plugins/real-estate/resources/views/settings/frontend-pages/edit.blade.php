@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">{{ $page->name }}</h1>
            <p class="text-muted mb-0"><code>{{ $page->slug }}</code></p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('real-estate.settings.frontend-pages') }}">
            {{ trans('plugins/real-estate::real-estate.frontend_pages.back_to_pages') }}
        </a>
    </div>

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

    {!! Form::open(['route' => ['real-estate.settings.frontend-pages.update', $page->slug], 'method' => 'PUT']) !!}
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.page_settings') }}</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-8">
                        <label class="form-label" for="page-name">{{ trans('plugins/real-estate::real-estate.frontend_pages.name') }}</label>
                        <input id="page-name" class="form-control" name="name" value="{{ old('name', $page->name) }}" required maxlength="120">
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label" for="page-status">{{ trans('plugins/real-estate::real-estate.frontend_pages.status') }}</label>
                        <select id="page-status" class="form-select" name="status">
                            <option value="draft" @selected(old('status', $page->status) === 'draft')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_draft') }}</option>
                            <option value="published" @selected(old('status', $page->status) === 'published')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_published') }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        @php
            $seo = old('seo', $page->seo ?? []);
        @endphp
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo') }}</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo_title') }}</label>
                        <input class="form-control" name="seo[title]" value="{{ $seo['title'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo_description') }}</label>
                        <textarea class="form-control" name="seo[description]" rows="3" maxlength="2000">{{ $seo['description'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo_keywords') }}</label>
                        <textarea class="form-control" name="seo[keywords]" rows="2" maxlength="2000">{{ $seo['keywords'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-lg-8">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.canonical_url') }}</label>
                        <input class="form-control" name="seo[canonical_url]" value="{{ $seo['canonical_url'] ?? '' }}" maxlength="1000">
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.robots') }}</label>
                        <select class="form-select" name="seo[robots]">
                            @foreach (['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'] as $robots)
                                <option value="{{ $robots }}" @selected(($seo['robots'] ?? 'index,follow') === $robots)>{{ $robots }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.og_title') }}</label>
                        <input class="form-control" name="seo[og_title]" value="{{ $seo['og_title'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.og_image') }}</label>
                        <input class="form-control" name="seo[og_image]" value="{{ $seo['og_image'] ?? '' }}" maxlength="1000">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.og_description') }}</label>
                        <textarea class="form-control" name="seo[og_description]" rows="2" maxlength="2000">{{ $seo['og_description'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_card') }}</label>
                        <select class="form-select" name="seo[twitter_card]">
                            <option value="summary" @selected(($seo['twitter_card'] ?? 'summary_large_image') === 'summary')>summary</option>
                            <option value="summary_large_image" @selected(($seo['twitter_card'] ?? 'summary_large_image') === 'summary_large_image')>summary_large_image</option>
                        </select>
                    </div>
                    <div class="col-12 col-lg-8">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_title') }}</label>
                        <input class="form-control" name="seo[twitter_title]" value="{{ $seo['twitter_title'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_description') }}</label>
                        <textarea class="form-control" name="seo[twitter_description]" rows="2" maxlength="2000">{{ $seo['twitter_description'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_image') }}</label>
                        <input class="form-control" name="seo[twitter_image]" value="{{ $seo['twitter_image'] ?? '' }}" maxlength="1000">
                    </div>
                </div>
            </div>
        </div>

        <button class="btn btn-primary mb-4" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.save_page') }}</button>
    {!! Form::close() !!}

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 mb-1">{{ trans('plugins/real-estate::real-estate.frontend_pages.sections') }}</h2>
            <p class="text-muted mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.sections_help') }}</p>
        </div>
    </div>

    @forelse ($page->sections as $section)
        @php
            $sectionContentData = $section->content ?? [];
            if (old('_section_id') == $section->id) {
                $oldContentData = json_decode((string) old('content'), true);
                if (is_array($oldContentData)) {
                    $sectionContentData = $oldContentData;
                }
            }

            $sectionContent = old('_section_id') == $section->id
                ? old('content')
                : json_encode($section->content ?? new stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $collectMediaFields = function (array $values, array $path = []) use (&$collectMediaFields): array {
                $fields = [];

                foreach ($values as $key => $value) {
                    $fieldPath = [...$path, (string) $key];

                    if (is_array($value)) {
                        array_push($fields, ...$collectMediaFields($value, $fieldPath));
                        continue;
                    }

                    if (! is_string($value)) {
                        continue;
                    }

                    $mediaType = preg_match('/(^|_)video(_(url|src|path))?$/i', (string) $key)
                        ? 'video'
                        : (preg_match('/(^|_)(image|poster|thumbnail|banner|background|cover)(_(url|src|path))?$/i', (string) $key) ? 'image' : null);

                    if ($mediaType) {
                        $fields[] = [
                            'path' => $fieldPath,
                            'type' => $mediaType,
                            'value' => $value,
                        ];
                    }
                }

                return $fields;
            };

            $mediaFields = is_array($sectionContentData)
                ? $collectMediaFields($sectionContentData)
                : [];
        @endphp
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $section->section_key }}</strong>
                    <span class="text-muted ms-2">{{ $section->section_type }}</span>
                </div>
                <span class="badge {{ $section->status === 'published' ? 'bg-success' : 'bg-secondary' }}">
                    {{ trans('plugins/real-estate::real-estate.frontend_pages.status_' . $section->status) }}
                </span>
            </div>
            <div class="card-body">
                {!! Form::open(['route' => ['real-estate.settings.frontend-pages.sections.update', $page->slug, $section->id], 'method' => 'PUT']) !!}
                    <input type="hidden" name="_section_id" value="{{ $section->id }}">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_key') }}</label>
                            <input class="form-control" name="section_key" value="{{ old('_section_id') == $section->id ? old('section_key') : $section->section_key }}" required maxlength="120" pattern="[a-z0-9_-]+">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_type') }}</label>
                            <input class="form-control" name="section_type" value="{{ old('_section_id') == $section->id ? old('section_type') : $section->section_type }}" required maxlength="80" pattern="[a-z0-9_-]+">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.sort_order') }}</label>
                            <input class="form-control" type="number" name="sort_order" min="0" max="10000" value="{{ old('_section_id') == $section->id ? old('sort_order') : $section->sort_order }}" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.status') }}</label>
                            <select class="form-select" name="status">
                                <option value="published" @selected((old('_section_id') == $section->id ? old('status') : $section->status) === 'published')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_published') }}</option>
                                <option value="draft" @selected((old('_section_id') == $section->id ? old('status') : $section->status) === 'draft')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_draft') }}</option>
                            </select>
                        </div>
                    </div>
                    <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_json') }}</label>
                    <textarea class="form-control font-monospace mb-3" name="content" data-section-json rows="12" required maxlength="50000">{{ $sectionContent }}</textarea>
                    <div class="mb-3" data-section-media-manager data-collection="{{ $section->section_type === 'slider' ? 'slides' : 'images' }}">
                        <h3 class="h6">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_media') }}</h3>
                        <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_media_helper') }}</p>
                        <div class="row g-3 mb-3" data-section-media-list>
                            @foreach ($mediaFields as $mediaFieldIndex => $mediaField)
                                @php
                                    $mediaInputName = 'section_media_' . $section->id . '_' . $mediaFieldIndex;
                                    $mediaPathLabel = implode(' → ', $mediaField['path']);
                                    $mediaValue = $mediaField['type'] === 'video' && filter_var($mediaField['value'], FILTER_VALIDATE_URL)
                                        ? null
                                        : $mediaField['value'];
                                @endphp
                                <div class="col-12 col-md-6">
                                    <div
                                        class="border rounded p-3 h-100"
                                        data-section-media
                                        data-content-path="{{ json_encode($mediaField['path'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                                        data-initial-value="{{ $mediaValue }}"
                                    >
                                        <label class="form-label">{{ $mediaPathLabel }}</label>
                                        @if ($mediaField['type'] === 'image')
                                            {!! Form::mediaImage($mediaInputName, $mediaValue) !!}
                                        @else
                                            {!! Form::mediaFile($mediaInputName, $mediaValue) !!}
                                            <small class="form-text text-muted">{{ trans('plugins/real-estate::real-estate.frontend_pages.video_picker_helper') }}</small>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <template data-section-image-template data-image-label="{{ trans('plugins/real-estate::real-estate.frontend_pages.new_image') }}">
                            <div class="col-12 col-md-6">
                                <div class="border rounded p-3 h-100" data-section-media data-new-section-image data-content-path="[]" data-initial-value="">
                                    <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.new_image') }}</label>
                                    {!! Form::mediaImage('section_new_image_' . $section->id, null) !!}
                                </div>
                            </div>
                        </template>
                        <button class="btn btn-outline-primary" type="button" data-add-section-image>
                            {{ trans('plugins/real-estate::real-estate.frontend_pages.add_image') }}
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.save_section') }}</button>
                {!! Form::close() !!}
                        {!! Form::open(['route' => ['real-estate.settings.frontend-pages.sections.destroy', $page->slug, $section->id], 'method' => 'DELETE', 'onsubmit' => 'return confirm("' . e(trans('plugins/real-estate::real-estate.frontend_pages.confirm_delete_section')) . '")']) !!}
                            <button class="btn btn-outline-danger" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.delete_section') }}</button>
                        {!! Form::close() !!}
                    </div>
            </div>
        </div>
    @empty
        <div class="alert alert-info">{{ trans('plugins/real-estate::real-estate.frontend_pages.no_sections') }}</div>
    @endforelse

    <div class="card mt-4">
        <div class="card-header">
            <h3 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.add_section') }}</h3>
        </div>
        <div class="card-body">
            {!! Form::open(['route' => ['real-estate.settings.frontend-pages.sections.store', $page->slug], 'method' => 'POST']) !!}
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_key') }}</label>
                        <input class="form-control" name="section_key" value="{{ old('section_key') }}" required maxlength="120" pattern="[a-z0-9_-]+">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_type') }}</label>
                        <input class="form-control" name="section_type" value="{{ old('section_type') }}" required maxlength="80" pattern="[a-z0-9_-]+">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.sort_order') }}</label>
                        <input class="form-control" type="number" name="sort_order" min="0" max="10000" value="{{ old('sort_order', $page->sections->count() + 1) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_json') }}</label>
                        <textarea class="form-control font-monospace" name="content" rows="8" required maxlength="50000">{{ old('content', '{}') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-primary" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.add_section') }}</button>
                    </div>
                </div>
            {!! Form::close() !!}
        </div>
    </div>

    @if ($page->slug !== 'home')
        <div class="mt-4">
            {!! Form::open(['route' => ['real-estate.settings.frontend-pages.destroy', $page->slug], 'method' => 'DELETE', 'onsubmit' => 'return confirm("' . e(trans('plugins/real-estate::real-estate.frontend_pages.confirm_delete_page')) . '")']) !!}
                <button class="btn btn-outline-danger" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.delete_page') }}</button>
            {!! Form::close() !!}
        </div>
    @endif
@endsection

@push('footer')
    <script>
        document.querySelectorAll('form').forEach((form) => {
            const contentField = form.querySelector('[data-section-json]');

            if (!contentField) {
                return;
            }

            const mediaManager = form.querySelector('[data-section-media-manager]');
            const mediaList = mediaManager?.querySelector('[data-section-media-list]');
            const imageTemplate = mediaManager?.querySelector('[data-section-image-template]');

            mediaManager?.querySelector('[data-add-section-image]')?.addEventListener('click', () => {
                let content;

                try {
                    content = JSON.parse(contentField.value);
                } catch {
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object')));
                    contentField.focus();
                    return;
                }

                if (!content || typeof content !== 'object' || Array.isArray(content)) {
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object')));
                    contentField.focus();
                    return;
                }

                const collection = mediaManager.dataset.collection;
                const images = content[collection];

                if (images !== undefined && !Array.isArray(images)) {
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.image_collection_must_be_array')));
                    contentField.focus();
                    return;
                }

                const existingIndexes = [...mediaList.querySelectorAll('[data-content-path]')]
                    .map((field) => JSON.parse(field.dataset.contentPath))
                    .filter((path) => path[0] === collection && Number.isInteger(Number(path[1])))
                    .map((path) => Number(path[1]) + 1);
                const imageIndex = Math.max(images?.length ?? 0, ...existingIndexes);
                const path = [collection, imageIndex, 'image'];
                const item = imageTemplate.content.firstElementChild.cloneNode(true);
                const mediaField = item.querySelector('[data-section-media]');
                const inputName = `section_new_image_${Date.now()}_${imageIndex}`;

                mediaField.querySelector('label').textContent = `${imageTemplate.dataset.imageLabel} ${imageIndex + 1}`;
                mediaField.dataset.contentPath = JSON.stringify(path);
                mediaField.querySelector('.image-data').name = inputName;
                mediaField.querySelectorAll('[data-result]').forEach((element) => {
                    element.dataset.result = inputName;
                });
                mediaField.querySelectorAll('[data-bb-target]').forEach((element) => {
                    element.dataset.bbTarget = `.image-box-${inputName}`;
                });

                const imageBox = mediaField.querySelector('.image-box');
                imageBox.classList.forEach((className) => {
                    if (className.startsWith('image-box-section_new_image_')) {
                        imageBox.classList.remove(className);
                    }
                });
                imageBox.classList.add(`image-box-${inputName}`);
                mediaList.append(item);

                mediaField.querySelectorAll('[data-bb-toggle="image-picker-choose"][data-target="popup"]').forEach((chooseImage) => {
                    $(chooseImage).rvMedia({
                        multiple: false,
                        filter: 'image',
                        view_in: 'all_media',
                        onSelectFiles: (files, element) => {
                            if (!files.length) {
                                return;
                            }

                            const selected = files[0];
                            const box = element.closest('.image-box');
                            const allowThumb = element.data('allow-thumb');
                            box.find('.image-data').val(selected.url).trigger('change');
                            box.find('.preview-image').attr('src', allowThumb && selected.thumb ? selected.thumb : selected.full_url);
                            box.find('[data-bb-toggle="image-picker-remove"]').show();
                            box.find('.preview-image').removeClass('default-image');
                        },
                    });
                });
            });

            form.addEventListener('submit', (event) => {
                let content;

                try {
                    content = JSON.parse(contentField.value);
                } catch {
                    event.preventDefault();
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object')));
                    contentField.focus();
                    return;
                }

                if (!content || typeof content !== 'object' || Array.isArray(content)) {
                    event.preventDefault();
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object')));
                    contentField.focus();
                    return;
                }

                const setContentPath = (path, value) => {
                    let target = content;

                    for (const [index, key] of path.entries()) {
                        if (index === path.length - 1) {
                            target[key] = value;
                            break;
                        }

                        if (!target[key] || typeof target[key] !== 'object') {
                            target[key] = /^\d+$/.test(path[index + 1]) ? [] : {};
                        }

                        target = target[key];
                    }
                };
                const collection = mediaManager.dataset.collection;
                let nextImageIndex = Array.isArray(content[collection]) ? content[collection].length : 0;

                form.querySelectorAll('[data-section-media]').forEach((mediaField) => {
                    const mediaInput = mediaField.querySelector('.image-data, .attachment-url');
                    const path = JSON.parse(mediaField.dataset.contentPath);

                    if (mediaField.hasAttribute('data-new-section-image')) {
                        if (mediaInput?.value) {
                            setContentPath([collection, nextImageIndex++, 'image'], mediaInput.value);
                        }

                        return;
                    }

                    if (!mediaInput || path.length === 0 || (!mediaInput.value && !mediaField.dataset.initialValue)) {
                        return;
                    }

                    setContentPath(path, mediaInput.value);
                });

                contentField.value = JSON.stringify(content, null, 2);
            });
        });
    </script>
@endpush
