<section id="pricing-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7 col-md-10 text-center">
                <div class="sec-heading center">
                    <h2>{!! clean($title) !!}</h2>
                    <p>{!! clean($description) !!}</p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="mb-4">
                @foreach ($packages as $package)
                    <div id="wrap-package{{ $package->id }}" class="form-check delivery-option package-option">
                        <div class="package-grid">
                            <div class="package-name">
                                <input class="form-check-input" type="radio" name="package"
                                       data-href="{{ route('public.account.package.subscribe', $package->id) }}"
                                       id="package{{ $package->id }}" {{ $package->is_default ? 'checked' : '' }}>
                                <label class="form-check-label" for="wrap-package{{ $package->id }}">
                                    {{ $package->name }}
                                </label>
                            </div>
                            <div class="package-info">
                                <span class="info-icon" data-package-id="{{ $package->id }}">
                                    <i class="fas fa-info-circle"></i>
                                    <div class="info-tooltip" id="tooltip-{{ $package->id }}">
                                        <ul>
                                            @if ($package->features)
                                                @foreach (is_array($package->features) ? $package->features : json_decode($package->features, true) as $feature)
                                                    @if (count($feature) > 0)
                                                        <li>{{ Arr::get($feature, '0.value') }}</li>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </ul>
                                    </div>
                                </span>
                            </div>
                            <div class="package-price">
                                <span class=" ">
                                    {{ format_price($package->price, $package->currency, false, true) }}
                                </span>
                            </div>
                        </div>
                        <div class="tooltip-custom">
                            <ul>
                                @if ($package->features)
                                    @foreach (is_array($package->features) ? $package->features : json_decode($package->features, true) as $feature)
                                        @if (count($feature) > 0)
                                            <li>{{ Arr::get($feature, '0.value') }}</li>
                                        @endif
                                    @endforeach
                                @endif
                            </ul>
                            <div class="package-action">
                                <a href="{{ route('public.account.package.subscribe', $package->id) }}"
                                   class="btn btn-info">{{ __('Choose Plan') }}</a>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="package-action float-end hide">
                    <a href="" class="btn btn-info">{{ __('Choose Plan') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
