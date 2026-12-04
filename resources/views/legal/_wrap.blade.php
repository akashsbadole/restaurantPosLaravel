<x-guest-layout>
  <div class="max-w-4xl mx-auto">
    <a href="/" class="text-sm text-blue-600 hover:underline">&larr; Back</a>
    <h1 class="mt-3 text-2xl font-bold text-slate-900">{{ $title }}</h1>
    <p class="mt-1 text-sm text-slate-500">Version: {{ $versions[$versionKey] ?? "2026-12-04" }} ? Applies to US, Australia, EU, India where relevant.</p>
    <div class="mt-6 space-y-4 text-sm leading-6 text-slate-700">
      {!! $body !!}
    </div>
    <div class="mt-8 text-xs text-slate-500 border-t pt-4">Operational compliance information, not legal advice. Have counsel review before launch.</div>
  </div>
</x-guest-layout>
