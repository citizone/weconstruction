@php
    $videoUploadId = MetaBox::getMetaData($object, 'video_upload_id', true);
@endphp

@if (!empty($videoUploadId))
    <div class="property_block_wrap style-2">
        <div class="property_block_wrap_header">
            <a data-bs-toggle="collapse" data-parent="#vid" data-bs-target="#clFour" aria-controls="clFour"
               href="javascript:void(0);" aria-expanded="true" class="collapsed">
                <h4 class="property_block_title">{{ __('Property video') }}</h4>
            </a>
        </div>

        @php $videoLink = RvMedia::getImageUrl($videoUploadId); @endphp

        <div id="clFour" class="panel-collapse collapse show">
            <div class="block-body">
                <div class="property_video">
                    <video id="player" playsinline controls style="max-width: 100%;">
                        <source src="{{ $videoLink }}"
                                type="video/mp4">
                        <source src="{{ $videoLink }}"
                                type="video/webm">
                    </video>
                </div>
            </div>
        </div>
    </div>
@endif
