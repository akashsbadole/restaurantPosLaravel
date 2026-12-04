<div id="cookie-banner" style="display:none" class="fixed inset-x-0 bottom-0 z-[9999] p-4">
  <div class="max-w-4xl mx-auto bg-white border border-slate-200 shadow-lg rounded-xl p-4 md:flex md:items-center md:justify-between gap-4 text-slate-900">
    <div class="text-sm text-slate-700">
      <div class="font-semibold">Cookies & privacy</div>
      <p class="mt-1">We use essential cookies to run Appixen POS. Optional analytics/marketing cookies are off by default. Reject is as easy as accept.</p>
      <a href="{{ route('legal.cookies') }}" class="text-blue-600 hover:underline">Learn more</a>
    </div>
    <div class="mt-3 md:mt-0 flex flex-wrap gap-2">
      <button type="button" data-cookie-reject class="px-3 py-2 text-sm rounded border border-slate-300 bg-white">Reject optional</button>
      <button type="button" data-cookie-settings class="px-3 py-2 text-sm rounded border border-slate-300 bg-white">Cookie settings</button>
      <button type="button" data-cookie-accept class="px-3 py-2 text-sm rounded bg-blue-600 text-white">Accept optional</button>
    </div>
  </div>
</div>

<div id="cookie-settings-modal" style="display:none" class="fixed inset-0 z-[10000] items-center justify-center bg-black/40 p-4">
  <div class="bg-white rounded-xl max-w-lg w-full p-6 text-slate-900">
    <h2 class="text-lg font-semibold">Cookie settings</h2>
    <div class="mt-4 space-y-3 text-sm">
      <label class="flex items-start gap-3"><input type="checkbox" checked disabled class="mt-1"><span><strong>Essential</strong><br>Required for login, security, and preferences.</span></label>
      <label class="flex items-start gap-3"><input type="checkbox" id="cookie-analytics" class="mt-1"><span><strong>Analytics</strong><br>Optional. Off by default.</span></label>
      <label class="flex items-start gap-3"><input type="checkbox" id="cookie-marketing" class="mt-1"><span><strong>Marketing</strong><br>Optional. Off by default. Withdraw anytime.</span></label>
    </div>
    <div class="mt-5 flex justify-end gap-2">
      <button type="button" data-cookie-reject class="px-3 py-2 text-sm rounded border border-slate-300 bg-white">Reject optional</button>
      <button type="button" data-cookie-save class="px-3 py-2 text-sm rounded bg-blue-600 text-white">Save</button>
    </div>
  </div>
</div>

<script>
(function(){
  var KEY='cookie_consent_v1';
  var banner=document.getElementById('cookie-banner');
  var modal=document.getElementById('cookie-settings-modal');
  if(!banner||!modal) return;
  var analytics=document.getElementById('cookie-analytics');
  var marketing=document.getElementById('cookie-marketing');
  function read(){ try { return JSON.parse(localStorage.getItem(KEY)||'null'); } catch(e){ return null; } }
  function write(prefs){
    localStorage.setItem(KEY, JSON.stringify({essential:true,analytics:!!prefs.analytics,marketing:!!prefs.marketing,ts:new Date().toISOString()}));
    banner.style.display='none'; modal.style.display='none';
  }
  function openSettings(){
    var p=read()||{analytics:false,marketing:false};
    if(analytics) analytics.checked=!!p.analytics;
    if(marketing) marketing.checked=!!p.marketing;
    banner.style.display='none'; modal.style.display='flex';
  }
  var p=read();
  if(!p){ banner.style.display='block'; }
  document.querySelectorAll('[data-cookie-accept]').forEach(function(b){ b.addEventListener('click', function(){ write({analytics:true,marketing:true}); }); });
  document.querySelectorAll('[data-cookie-reject]').forEach(function(b){ b.addEventListener('click', function(){ if(analytics) analytics.checked=false; if(marketing) marketing.checked=false; write({analytics:false,marketing:false}); }); });
  document.querySelectorAll('[data-cookie-settings]').forEach(function(b){ b.addEventListener('click', openSettings); });
  document.querySelectorAll('[data-cookie-save]').forEach(function(b){ b.addEventListener('click', function(){ write({analytics:analytics&&analytics.checked, marketing:marketing&&marketing.checked}); }); });
  window.addEventListener('open-cookie-settings', openSettings);
})();
</script>