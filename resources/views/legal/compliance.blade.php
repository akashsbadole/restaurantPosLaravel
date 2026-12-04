@include('legal._wrap', ['title'=>'GDPR / Privacy Compliance', 'versionKey'=>'privacy', 'versions'=>$versions, 'body'=><<<'HTML'

<p>This page summarizes operational controls for US, Australia, EU, and India. It is not legal advice.</p>
<h2 class="font-semibold text-slate-900">Legal basis register</h2>
<div class="overflow-x-auto"><table class="min-w-full text-sm border"><thead><tr class="bg-slate-50"><th class="p-2 border text-left">Activity</th><th class="p-2 border text-left">Basis</th><th class="p-2 border text-left">Regions</th></tr></thead><tbody>
@foreach($legalBases as $row)<tr><td class="p-2 border">{{ $row['activity'] }}</td><td class="p-2 border">{{ $row['basis'] }}</td><td class="p-2 border">{{ $row['regions'] }}</td></tr>@endforeach
</tbody></table></div>
<h2 class="font-semibold text-slate-900">Marketing consent</h2><p>Marketing is off by default, requires explicit opt-in, and can be withdrawn in Profile &gt; Data &amp; Privacy.</p>
<h2 class="font-semibold text-slate-900">Data requests</h2><p>Users can request export, deletion, or processing restriction. Requests are logged with status and timestamps.</p>

HTML
])