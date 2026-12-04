@include('legal._wrap', ['title'=>'Cookie Policy', 'versionKey'=>'privacy', 'versions'=>$versions, 'body'=><<<'HTML'

<p>We use cookies/local storage for essential site functionality, session security, and preferences. Optional analytics/marketing cookies are off by default and require consent.</p>
<h2 class="font-semibold text-slate-900">Categories</h2><ul class="list-disc pl-5"><li><strong>Essential:</strong> login, CSRF, session, cookie preference.</li><li><strong>Analytics (optional):</strong> only if enabled and consented.</li><li><strong>Marketing (optional):</strong> off by default; withdraw anytime.</li></ul>
<p>You can change choices anytime using the "Cookie settings" link in the footer/banner.</p>

HTML
])