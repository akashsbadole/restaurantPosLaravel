@include('legal._wrap', ['title'=>'Privacy Policy', 'versionKey'=>'privacy', 'versions'=>$versions, 'body'=><<<'HTML'

<p>Appixen POS processes account, restaurant, order, billing, and support data to provide restaurant management services.</p>
<h2 class="font-semibold text-slate-900">Data we collect</h2><ul class="list-disc pl-5"><li>Account: name, email, password hash, consent records.</li><li>Restaurant: restaurant/branch details, menu, orders, inventory, settings, GSTIN/UPI/receipt settings.</li><li>Billing: plan, subscription, payment references, amount, currency, status, gateway IDs.</li><li>Technical: session, IP/user agent in logs where enabled, cookie preferences.</li></ul>
<h2 class="font-semibold text-slate-900">Why we process data</h2><ul class="list-disc pl-5"><li>Provide the service and contracts.</li><li>Process payments and tax/compliance records.</li><li>Security, fraud prevention, and support.</li><li>Marketing only with consent, withdrawable anytime.</li></ul>
<h2 class="font-semibold text-slate-900">Your rights</h2><p>Depending on region (US states, Australia APPs, EU GDPR, India DPDP), you may request access/export, correction, deletion, restriction, or withdraw marketing consent. Use Profile &gt; Data &amp; Privacy or contact support.</p>
<h2 class="font-semibold text-slate-900">Retention</h2><p>We retain data only as needed for service, legal/tax obligations, disputes, and security. Default targets: orders {{ $retention['orders_days'] }} days, data requests {{ $retention['data_requests_days'] }} days, inactive account review {{ $retention['inactive_accounts_days'] }} days.</p>

HTML
])