<div class="form-group mb-3">
    <p>{{ __('Only support mp4 and webm') }}</p>
    <div id="normal-user-property-video-wrap">
        {!! Form::mediaFile('video_upload_id', $videoUploadId) !!}
    </div>

    <style>
        input[name=video_upload_id_input] {
            display: block !important;
        }
    </style>
</div>
