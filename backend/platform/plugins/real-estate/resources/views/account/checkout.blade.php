@extends('plugins/real-estate::themes.dashboard.layouts.master')

@section('content')
    @include('plugins/payment::partials.form', [
        'action' => route('payments.checkout'),
        'currency' => $package->currency->title
            ? strtoupper($package->currency->title)
            : cms_currency()->getDefaultCurrency()->title,
        'amount' => $package->price,
        'name' => $package->name,
        'returnUrl' => route('public.account.package.subscribe', $package->id),
        'callbackUrl' => route('public.account.package.subscribe.callback', $package->id),
    ])
@stop

{{-- Pushed to the footer stack, not inlined in the content: the dashboard layout renders
     Assets::renderFooter() (which is what loads jQuery) after @yield('body'). --}}
@push('footer')
    <script>
        // Each payment method can carry its own surcharge, so the order summary is re-rendered
        // server-side whenever the visitor picks another one. `payment:method-selected` is
        // dispatched by the payment plugin's own script.
        document.addEventListener('payment:method-selected', function (event) {
            var refreshUrl = $('.order-detail-box').first().data('refresh-url')

            if (!refreshUrl) {
                return
            }

            $.get(refreshUrl, { payment_method: event.detail.method })
                .done(function (response) {
                    if (response && response.data) {
                        // replaceWith, not html(): the response is itself a .order-detail-box element.
                        $('.order-detail-box').first().replaceWith(response.data)
                    }
                })
        })
    </script>
@endpush
