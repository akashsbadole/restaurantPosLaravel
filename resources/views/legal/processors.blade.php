@include('legal._wrap', ['title'=>'Data Processing Agreements & Third Parties', 'versionKey'=>'privacy', 'versions'=>$versions, 'body'=><<<'HTML'

<p>Third-party processors/subprocessors used by the platform. A DPA is required before production use where applicable.</p>
<div class="overflow-x-auto"><table class="min-w-full text-sm border"><thead><tr class="bg-slate-50"><th class="p-2 border">Processor</th><th class="p-2 border">Purpose</th><th class="p-2 border">Data</th><th class="p-2 border">Regions</th><th class="p-2 border">DPA</th></tr></thead><tbody>
@foreach($processors as $p)<tr><td class="p-2 border">{{ $p['name'] }}</td><td class="p-2 border">{{ $p['purpose'] }}</td><td class="p-2 border">{{ $p['data'] }}</td><td class="p-2 border">{{ $p['regions'] }}</td><td class="p-2 border">{{ strtoupper($p['dpa']) }}</td></tr>@endforeach
</tbody></table></div>
<p class="text-amber-700 bg-amber-50 p-3 rounded">Launch blocker: do not go live with any processor missing an executed DPA/SCC/required terms.</p>

HTML
])