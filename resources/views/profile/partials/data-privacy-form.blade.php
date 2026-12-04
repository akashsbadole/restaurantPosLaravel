<section>
  <header>
    <h2 class="text-lg font-medium text-gray-900">Data & Privacy</h2>
    <p class="mt-1 text-sm text-gray-600">Manage marketing consent, export your data, or request deletion/restriction.</p>
  </header>

  <form method="POST" action="{{ route('profile.marketing-consent') }}" class="mt-4 space-y-3">
    @csrf
    <label class="flex items-center gap-2 text-sm">
      <input type="hidden" name="marketing_consent" value="0">
      <input type="checkbox" name="marketing_consent" value="1" @checked(auth()->user()->hasMarketingConsent())>
      I consent to marketing communications (optional). Withdraw anytime.
    </label>
    <x-primary-button>Save preference</x-primary-button>
  </form>

  <div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('profile.export') }}" class="inline-flex items-center px-4 py-2 bg-slate-800 text-white rounded text-sm">Export my data</a>
  </div>

  <form method="POST" action="{{ route('profile.data-requests.store') }}" class="mt-4 space-y-2">
    @csrf
    <input type="hidden" name="type" value="restriction">
    <x-primary-button class="bg-amber-600 hover:bg-amber-700">Request processing restriction</x-primary-button>
  </form>

  <form method="POST" action="{{ route('profile.data-requests.store') }}" class="mt-2 space-y-2" onsubmit="return confirm('Request account/data deletion? This will be reviewed and processed per retention/legal obligations.')">
    @csrf
    <input type="hidden" name="type" value="deletion">
    <x-danger-button>Request deletion</x-danger-button>
  </form>

  <div class="mt-4 text-xs text-slate-500">
    <a href="{{ route('legal.privacy') }}" class="underline">Privacy</a> ? <a href="{{ route('legal.compliance') }}" class="underline">Compliance</a> ? <a href="{{ route('legal.processors') }}" class="underline">Processors</a>
  </div>
</section>