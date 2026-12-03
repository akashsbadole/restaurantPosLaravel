<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-800">{{ __('Checkout') }}</h1>
        <p class="text-sm text-slate-500">
            {{ __('Paying for :plan — :amount', ['plan' => $plan->name, 'amount' => number_format($plan->price_paise / 100, 0).' '.$plan->currency]) }}
        </p>
    </x-slot>

    <div class="glass-card mx-auto max-w-lg p-6 text-center">
        <h2 class="text-xl font-bold text-slate-800">{{ __('Complete your payment') }}</h2>
        <p class="mt-2 text-sm text-slate-500">
            {{ __('You will be redirected to :gateway to finish securely.', ['gateway' => ucfirst($gateway)]) }}
        </p>

        @if ($gateway === 'razorpay')
            <button id="pay-button" class="glass-btn glass-btn-primary mt-6 w-full">
                {{ __('Pay now') }}
            </button>
        @elseif ($gateway === 'paytm')
            <button id="pay-button" class="glass-btn glass-btn-primary mt-6 w-full">
                {{ __('Pay with Paytm') }}
            </button>
        @endif

        <a href="{{ route('billing.plans') }}" class="mt-4 inline-block text-sm text-slate-500 underline">
            {{ __('Back to plans') }}
        </a>
    </div>

    {{-- Callback form for gateways that return a client-side signature (Razorpay) --}}
    <form id="callback-form" method="POST" action="{{ route('billing.callback') }}" class="hidden">
        @csrf
        <input type="hidden" name="gateway" value="{{ $gateway }}">
        <input type="hidden" name="reference" value="{{ $reference }}">
        <input type="hidden" name="razorpay_order_id" id="f-order-id">
        <input type="hidden" name="razorpay_payment_id" id="f-payment-id">
        <input type="hidden" name="razorpay_signature" id="f-signature">
    </form>

    @if ($gateway === 'razorpay')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            document.getElementById('pay-button').addEventListener('click', function () {
                var options = {
                    key: @json($session->data['key_id']),
                    amount: @json($session->data['amount']),
                    currency: @json($plan->currency),
                    name: @json($session->data['name'] ?? config('app.name')),
                    description: @json($session->data['description'] ?? $plan->name),
                    order_id: @json($session->data['order_id']),
                    prefill: {
                        email: @json(auth()->user()->email),
                        name: @json(auth()->user()->name),
                    },
                    theme: { color: '#1b6ef5' },
                    handler: function (response) {
                        document.getElementById('f-order-id').value = response.razorpay_order_id;
                        document.getElementById('f-payment-id').value = response.razorpay_payment_id;
                        document.getElementById('f-signature').value = response.razorpay_signature;
                        document.getElementById('callback-form').submit();
                    },
                    modal: { ondismiss: function () {} },
                };
                new Razorpay(options).open();
            });
        </script>
    @elseif ($gateway === 'paytm')
        <script src="https://{{ config('billing.paytm.environment') === 'production' ? 'securegw.paytm.in' : 'securegw-stage.paytm.in' }}/merchantpgpui/resources/js/checkout.js?opt=merchantpgpui"></script>
        <script>
            document.getElementById('pay-button').addEventListener('click', function () {
                var config = {
                    root: '',
                    flow: 'DEFAULT',
                    merchant: { mid: @json($session->data['mid']), name: @json(config('app.name')) },
                    data: {},
                    handler: {
                        notifyMerchant: function () {},
                    },
                };

                window.Paytm.CheckoutJS.init(config).then(function () {
                    window.Paytm.CheckoutJS.open({
                        mid: @json($session->data['mid']),
                        orderId: @json($session->data['order_id']),
                        txnToken: @json($session->data['txn_token']),
                        amount: @json($session->data['amount']),
                        url: @json(route('billing.callback')),
                    });
                });
            });
        </script>
    @endif
</x-app-layout>
