@include('legal._wrap', ['title'=>'Data Security & Breach Procedure', 'versionKey'=>'privacy', 'versions'=>$versions, 'body'=><<<'HTML'

<p>We apply reasonable technical and organizational controls appropriate to the service.</p>
<h2 class="font-semibold text-slate-900">Security controls</h2><ul class="list-disc pl-5"><li>Passwords hashed (bcrypt/argon per framework config).</li><li>CSRF protection, authenticated sessions, role-based access.</li><li>Encrypted app key and HTTPS recommended in production; sensitive secrets kept in environment/config.</li><li>Payment gateway secrets stored in environment variables; payment payloads should be minimized and access-controlled.</li></ul>
<h2 class="font-semibold text-slate-900">Breach procedure</h2><ul class="list-disc pl-5">@foreach($breachDeadlines as $region=>$text)<li><strong>{{ $region }}:</strong> {{ $text }}</li>@endforeach</ul>
<p>Breach register: maintain incident date, scope, impact, containment, notifications, and resolution in compliance records.</p>

HTML
])