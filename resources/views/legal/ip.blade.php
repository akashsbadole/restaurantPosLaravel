@include('legal._wrap', ['title'=>'Intellectual Property & Open-Source Licences', 'versionKey'=>'terms', 'versions'=>$versions, 'body'=><<<'HTML'

<p>Appixen POS application code, branding, and non-open-source assets are owned by their respective rights holders unless stated otherwise.</p>
<h2 class="font-semibold text-slate-900">Open-source licences</h2>
<p>Key dependencies and licences (generated from project manifests):</p>
<div class="overflow-x-auto"><table class="min-w-full text-sm border"><thead><tr class="bg-slate-50"><th class="p-2 border">Package</th><th class="p-2 border">Version</th><th class="p-2 border">Licence</th></tr></thead><tbody>
<tr><td class="p-2 border">laravel/framework</td><td class="p-2 border">^13.17</td><td class="p-2 border">MIT</td></tr>
<tr><td class="p-2 border">dompdf/dompdf</td><td class="p-2 border">^3.1</td><td class="p-2 border">LGPL-2.1</td></tr>
<tr><td class="p-2 border">razorpay/razorpay</td><td class="p-2 border">2.*</td><td class="p-2 border">MIT</td></tr>
<tr><td class="p-2 border">paytm/paytmchecksum</td><td class="p-2 border">^1.1</td><td class="p-2 border">MIT</td></tr>
<tr><td class="p-2 border">simplesoftwareio/simple-qrcode</td><td class="p-2 border">^4.2</td><td class="p-2 border">MIT</td></tr>
<tr><td class="p-2 border">tailwindcss</td><td class="p-2 border">^4.3.5</td><td class="p-2 border">MIT</td></tr>
<tr><td class="p-2 border">alpinejs</td><td class="p-2 border">^3.4.2</td><td class="p-2 border">MIT</td></tr>
<tr><td class="p-2 border">vite</td><td class="p-2 border">^8.0.0</td><td class="p-2 border">MIT</td></tr>
</tbody></table></div>
<p>For full transitive licence details, run <code>composer licenses</code> and <code>npm ls --long</code>/<code>license-checker</code> in CI.</p>

HTML
])