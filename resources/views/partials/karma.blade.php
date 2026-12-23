@if(config('karma.enabled') && auth()->check())
<style>
#karmaChat{position:fixed;bottom:18px;right:18px;z-index:1040;font:14px/1.5 system-ui,sans-serif;color:#182943}
#karmaChat [hidden]{display:none!important}
#karmaChat button{cursor:pointer;border:0;border-radius:22px;padding:9px 14px;background:#174d59;color:white;font:inherit}
#karmaChat button:disabled{opacity:.6}
#karmaChat button:focus-visible,#karmaChat textarea:focus-visible{outline:3px solid #da972e}
#karmaChat .kc-launch{font-weight:650;padding:13px 21px;box-shadow:0 5px 20px #1234}
#karmaChat section{background:#f3f7f8;border:1px solid #d8e3e5;border-radius:20px;box-shadow:0 15px 55px #102a4233;display:flex;flex-direction:column;overflow:hidden;width:min(390px,calc(100vw - 36px));height:min(570px,calc(100dvh - 48px))}
#karmaChat header,#karmaChat form{display:flex;align-items:center;gap:8px;padding:12px;background:white}
#karmaChat header{background:#103843;color:white}
#karmaChat header strong{font-size:17px;flex:1}
#karmaChat .kc-log{flex:1;overflow:auto;padding:14px}
#karmaChat article{background:white;border-radius:14px 14px 14px 3px;padding:12px;margin:0 18px 12px 0;white-space:pre-wrap;overflow-wrap:anywhere}
#karmaChat article.mine{margin:0 0 12px 22px;background:#d7efea;border-radius:14px 14px 3px}
#karmaChat small{display:block;font-size:11px;font-weight:600;color:#34646b;margin-bottom:4px}
#karmaChat .kc-chips{padding:8px 12px}
#karmaChat .kc-chips button{background:white;color:#174d59;border:1px solid #bcd7d8;margin:2px;padding:5px 9px;font-size:12px}
#karmaChat textarea{resize:none;border:1px solid #ceddde;border-radius:12px;padding:9px;flex:1;min-width:0;font:inherit;color:#182943;background:white}
#karmaChat header button{padding:7px 10px}
#karmaChat header{flex-wrap:wrap}
#karmaChat .kc-log{min-height:80px}
#karmaChat .kc-chips{max-height:25%;overflow:auto}
#karmaChat.kc-wide section{width:min(850px,calc(100vw - 36px));height:calc(100dvh - 48px)}
#karmaChat dialog{padding:22px;border:0;border-radius:18px;width:min(680px,95vw);max-height:90dvh;color:#173544;box-shadow:0 16px 60px #091e3433}
#karmaChat dialog::backdrop{background:#092f3a80}
#karmaChat dialog .kc-line{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:10px 0}
#karmaChat dialog b{font-size:19px;flex:1}
#karmaChat dialog input:not([type=checkbox]),#karmaChat dialog select{width:100%;padding:8px;border:1px solid #ccdce0;border-radius:8px;background:white;color:#123}
#karmaChat dialog textarea{width:100%;height:24vh;display:block;box-sizing:border-box}
#karmaChat dialog [data-delete]{background:#972e36;margin-left:auto}
#karmaChat dialog [data-info]{color:#70440d;min-height:22px}
#karmaChat dialog label{display:block}
#karmaChat.kc-wide{inset:0;z-index:1100}
#karmaChat.kc-wide section{width:100%;height:100dvh;border:0;border-radius:0}
#karmaChat.kc-wide section>:is(.kc-log,.kc-chips,form){padding-inline:max(16px,calc((100% - 800px)/2))}
#karmaChat.kc-wide article{font-size:16px;line-height:1.65;padding:18px}
#karmaChat.kc-wide .kc-log{padding-block:28px}
#karmaChat .kc-actions{display:flex;align-items:center;gap:5px;flex-wrap:wrap;padding:6px 10px;background:#fff;border-bottom:1px solid #dae4e5}
#karmaChat .kc-actions button,#karmaChat article button,#karmaChat [data-talk]{font-size:12px;background:#e1efec;color:#12424c;padding:6px 10px}
#karmaChat article button{margin:10px 4px 0 0}
#karmaChat [data-rows] .kc-line{border-bottom:1px solid #e3ecec;padding-bottom:10px}
#karmaChat [data-rows] .kc-line button:first-child{text-align:left;flex:1;background:#e8f3f2;color:#133e46;border-radius:10px;overflow-wrap:anywhere}
#karmaChat [data-rows] p{white-space:pre-wrap;overflow-wrap:anywhere}
#karmaChat .kc-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(112px,1fr));gap:8px;margin:14px 0}
#karmaChat .kc-stats div{background:#eaf5f1;padding:12px;border-radius:12px}
#karmaChat [data-error]{color:#872e15;padding:0 12px;background:white}
#karmaChat [data-error]:empty{display:none}
@@media(max-height:530px){#karmaChat .kc-log{min-height:35px}}
#karmaChat .kc-pending{animation:kc-pulse 1.1s ease-in-out infinite alternate}
@@keyframes kc-pulse{from{opacity:.55}to{opacity:1}}
@@media(prefers-reduced-motion:reduce){#karmaChat .kc-pending{animation:none}}
#karmaChat .kc-actions button{font-size:12px;padding:5px 9px}
#karmaChat .kc-log article{line-height:1.6}
#karmaChat.kc-wide .kc-actions{justify-content:center;padding:12px}
#karmaChat.kc-wide header{padding:16px max(20px,calc((100% - 960px)/2))}
#karmaChat.kc-wide .kc-log article{max-width:88%;box-shadow:0 1px 3px #142f3512}
#karmaChat.kc-wide .kc-log article.mine{width:fit-content;margin-left:auto}
#karmaChat.kc-wide .kc-chips{text-align:center}
#karmaChat.kc-wide form{padding-top:16px;padding-bottom:20px}
@@media print{
 body.kc-print>*:not(#karmaChat){display:none!important}
 body.kc-print #karmaChat,body.kc-print #karmaChat section,body.kc-print #karmaChat .kc-log{position:static!important;display:block!important;width:auto!important;height:auto!important;max-height:none!important;overflow:visible!important;box-shadow:none!important;padding:0!important}
 body.kc-print #karmaChat section>*:not(.kc-log),body.kc-print #karmaChat button{display:none!important}
 body.kc-print #karmaChat article{color:black;background:white;break-inside:avoid;border-bottom:1px solid #ddd}
 body.kc-print #karmaChat article.mine:before{content:"Question • ";font-weight:bold}
 body.kc-print #karmaChat .kc-log:before{content:"Karmayoga Academy • Karma AI";font-weight:bold}
}
#karmaChat .kc-launch,#karmaChat header strong{display:inline-flex;align-items:center;gap:10px;white-space:nowrap}
#karmaChat .kc-launch{background:#0c559b;padding:8px 19px 8px 10px;border-radius:32px}
#karmaChat .kc-logo{display:inline-flex;align-items:center;justify-content:center;background:white;border-radius:8px;width:31px;height:36px;overflow:hidden;flex-shrink:0}
#karmaChat .kc-logo img{display:block;width:18px;height:29px;object-fit:cover;object-position:left top;max-width:none}
#karmaChat header{background:#103857}
#karmaChat.kc-wide .kc-logo{width:36px;height:50px}
#karmaChat.kc-wide .kc-logo img{width:26px;height:45px;object-fit:contain}
#karmaChat.kc-wide header{padding-block:10px}
#karmaChat header button{background:#1b5278}
#karmaChat .kc-actions [data-study]{background:#0c559b;color:white}
#karmaChat form button:last-child{background:#0c559b}
@@media(max-width:480px){#karmaChat header{gap:5px;padding:8px}#karmaChat header button{font-size:12px;padding:7px 8px}}
#karmaChat .kc-log article.kc-record{padding:0;overflow:hidden;border:1px solid #d7e4ea;white-space:normal;box-sizing:border-box;margin-right:0}
#karmaChat.kc-wide .kc-log article.kc-record{width:min(100%,540px);max-width:100%;box-shadow:0 3px 12px #133b5410}
#karmaChat .kc-record-head{display:flex;align-items:center;gap:10px;padding:13px 16px;background:linear-gradient(105deg,#edf6ff,#f3faf9);border-bottom:1px solid #dce8ef}
#karmaChat .kc-record-head strong{font-size:15px;line-height:1.35;color:#123653}
#karmaChat .kc-record-head span{display:block;font-size:12px;color:#506677}
#karmaChat .kc-record-head small{margin:0 0 0 auto;padding:2px 8px;color:#106353;border:1px solid #bce2d7;border-radius:20px;background:#e5f7ef;letter-spacing:.06em}
#karmaChat .kc-record-head svg{width:21px;height:21px;color:#10599d;flex:none}
#karmaChat .kc-record-body{padding:14px 16px;display:grid;gap:12px;font-variant-numeric:tabular-nums}
#karmaChat .kc-slot{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px;border-left:3px solid #2476c4;padding-left:12px}
#karmaChat .kc-slot strong{font-size:17px;color:#113354;flex:auto;line-height:1.4}
#karmaChat .kc-slot time{color:#104f8b;background:#eaf4ff;border-radius:7px;padding:4px 9px;font-size:13px;font-weight:600}
#karmaChat .kc-slot span{flex-basis:100%;color:#526879;font-size:13px}
#karmaChat .kc-values{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,108px),1fr));gap:8px}
#karmaChat .kc-values div{background:#f3f7fb;border-radius:10px;padding:10px;color:#486277;font-size:12px}
#karmaChat .kc-values strong{display:block;font-size:18px;line-height:1.4;color:#124f82}
#karmaChat .kc-values .kc-paid strong{color:#087458}
#karmaChat .kc-values .kc-due strong{color:#995107}
#karmaChat .kc-note{white-space:pre-wrap;font-size:14px;color:#354e60}
#karmaChat .kc-note + .kc-note{border-top:1px solid #e3ecf0;padding-top:10px}

#karmaChat .kc-tools{display:flex;align-items:center;flex-wrap:wrap;gap:5px;margin-top:10px;white-space:normal}
#karmaChat .kc-record .kc-tools{margin:10px 15px 14px}
#karmaChat article .kc-tools button{margin:0;color:#345169;background:transparent;border:1px solid #d9e5ec;border-radius:9px;padding:5px 9px}
#karmaChat article .kc-tools button:hover,#karmaChat .kc-tools [aria-pressed=true]{background:#dcefff;color:#104f8b}
#karmaChat .kc-tools progress{flex:1;min-width:70px;max-width:180px;accent-color:#07866f}
#karmaChat .kc-tools output{font-size:12px}
#karmaChat .kc-actions{flex-wrap:nowrap;overflow:auto;justify-content:safe center}
#karmaChat .kc-actions button{white-space:nowrap;flex:none}
#karmaChat.kc-wide .kc-actions{justify-content:safe center}
#karmaChat.kc-night{color:#e1edf9;color-scheme:dark}
#karmaChat.kc-night :is(section,form,.kc-actions,.kc-chips,dialog){background:#101c2a;color:#e4edf8;border-color:#354961}
#karmaChat.kc-night :is(article,textarea,.kc-record-head,.kc-values div,.kc-note,dialog input,dialog textarea,dialog select){background:#1b2b40;color:#deebf8;border-color:#354961}
#karmaChat.kc-night article.mine{background:#174d57}
#karmaChat.kc-night :is(.kc-record-head strong,.kc-record-head span,.kc-slot strong,.kc-slot span,.kc-values strong,small,.kc-tools button,[data-error]){color:#c0e1ff}
#karmaChat.kc-night :is(.kc-record-head small,.kc-slot time,.kc-tools button:hover,.kc-tools [aria-pressed=true]){background:#214869;color:#edf7ff}
#karmaChat.kc-night :is(.kc-tools button){border-color:#42617b}
#karmaChat.kc-night .kc-values .kc-paid strong{color:#81e0bd}
#karmaChat.kc-night .kc-values .kc-due strong{color:#ffce8f}
#karmaChat.kc-night textarea::placeholder{color:#bcd7ec}
#karmaChat .kc-chart{width:100%;font-size:13px}
#karmaChat .kc-chart summary{cursor:pointer;font-weight:600;padding:6px 0}
#karmaChat .kc-chart label{display:grid;grid-template-columns:minmax(65px,1fr) 2fr auto;align-items:center;gap:8px;padding-block:4px}
#karmaChat .kc-chart progress{width:100%;max-width:none;min-width:0}
@@media print{#karmaChat .kc-tools{display:none!important}}
#karmaChat [data-suggest]{position:relative;flex:none;display:grid;place-items:center;padding:0;width:36px;height:36px;color:#18557e;background:#eaf3fc}
#karmaChat [data-suggest][aria-expanded=true]{background:#0c559b;color:white}
#karmaChat [data-suggest].kc-fresh:after{content:"";position:absolute;right:1px;top:1px;width:8px;height:8px;border:2px solid white;border-radius:50%;background:#008f77}
#karmaChat [data-context]{margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid #bcd7d8}
#karmaChat [data-context] button{background:#e3f1ff;color:#124e81;border-color:#a4c9ea}
#karmaChat .kc-chips button:hover{border-color:#1266a6}
#karmaChat.kc-night [data-context] small{color:#cee8ff}
@@media(max-width:420px){#karmaChat form{gap:5px;padding-inline:8px}#karmaChat form button:last-child{padding-inline:10px}}
#karmaChat [data-prefs]{width:min(440px,92vw);line-height:1.5}
#karmaChat [data-prefs] label{font-weight:600;font-size:13px;margin-block:12px}
#karmaChat [data-prefs] :is(select,input){margin-top:5px}
#karmaChat [data-prefs] p{font-size:13px}
#karmaChat [data-prefs] .kc-recall{display:flex;align-items:baseline;gap:7px}
#karmaChat [data-prefs] [data-forget]{background:transparent;color:inherit;border:1px solid #94abbc}
#karmaChat [data-photo-preview]{display:flex;align-items:center;gap:12px;padding:8px 12px;max-width:800px;margin:auto;font-size:13px}
#karmaChat [data-photo-preview] img{width:80px;height:62px;object-fit:contain;border-radius:6px;background:white}
#karmaChat [data-photo-preview] button{font-size:12px;padding:6px 10px}
#karmaChat .kc-answer{white-space:normal;line-height:1.65}
#karmaChat .kc-answer :is(p,h3,ul,ol,pre){margin:0 0 .65em}
#karmaChat .kc-answer :last-child{margin-bottom:0}
#karmaChat .kc-answer h3{font-size:1.08em;font-weight:700;line-height:1.4}
#karmaChat .kc-answer :is(ol,ul){padding-left:1.4em}
#karmaChat .kc-answer li{padding-left:4px;margin-bottom:6px}
#karmaChat .kc-answer li::marker{font-weight:700;color:#1861a4}
#karmaChat .kc-answer pre,#karmaChat .kc-table-wrap{overflow:auto;max-width:100%;padding:10px 0}
#karmaChat .kc-answer pre{padding:14px;background:#112c43;color:#e4f3ff;border-radius:10px;white-space:pre}
#karmaChat .kc-answer code{font-family:Consolas,monospace}
#karmaChat .kc-answer table{border-collapse:collapse;font-size:.92em;width:100%}
#karmaChat .kc-answer :is(td,th){padding:8px 10px;border:1px solid #a7c2d3;text-align:left;min-width:72px}
#karmaChat .kc-answer th{background:#197bb912}
#karmaChat .kc-frac{display:inline-grid;vertical-align:middle;text-align:center;font-family:Georgia,serif;font-size:1.06em;margin:0 4px;line-height:1.2}
#karmaChat .kc-frac span:first-child{border-bottom:1px solid currentColor}
#karmaChat.kc-night .kc-answer li::marker{color:#8fc9ff}
#karmaChat .kc-mentor{display:grid;gap:9px}
#karmaChat .kc-mentor strong{font-size:16px}
#karmaChat .kc-mentor .kc-step{border-left:3px solid #21827d;padding:8px 12px;background:#21827d0e;border-radius:0 8px 8px 0}
#karmaChat .kc-price{color:#05644f;background:#dcf8ed;border-radius:7px;padding:5px 9px;font-size:15px}
#karmaChat .kc-unset{font-size:12px;font-weight:500;background:#fff3de;color:#894800;padding:5px 9px;border-radius:7px}
#karmaChat .kc-sidehead,#karmaChat .kc-thread-line,#karmaChat .kc-report-actions{display:flex;align-items:center;gap:6px}
#karmaChat [data-side-open]{padding:7px;display:grid;place-items:center}
#karmaChat.kc-with-side{display:grid;grid-template-columns:264px minmax(0,1fr)}
#karmaChat.kc-with-side section{min-width:0}
#karmaChat #kcThreads{display:flex;flex-direction:column;padding:16px 12px;gap:12px;box-sizing:border-box;background:#f7fafc;border-right:1px solid #d9e6ed;color:#143652;height:100dvh;min-width:0}
#karmaChat .kc-sidehead{justify-content:space-between;padding-left:8px;font-size:16px}
#karmaChat #kcThreads button{background:transparent;color:inherit;padding:7px 9px;border-radius:9px;text-align:left;font-size:13px}
#karmaChat #kcThreads [data-side-new]{background:#0c559b;color:white;padding:11px 14px;font-weight:600}
#karmaChat #kcThreads [data-hide-side]{font-size:24px;padding:0 10px}
#karmaChat #kcThreads input{border:1px solid #cbdce6;padding:10px 12px;border-radius:10px;color:inherit;background:transparent;min-width:0;font:inherit}
#karmaChat [data-side-list]{overflow-y:auto;flex:1}
#karmaChat [data-side-list] h3{font-size:11px;text-transform:uppercase;letter-spacing:.09em;margin:16px 8px 6px;color:#567184}
#karmaChat .kc-thread-line{border-radius:10px;margin-block:4px}
#karmaChat .kc-thread-line:hover,#karmaChat #kcThreads button:hover{background:#1b78b315}
#karmaChat .kc-thread-line:has([aria-current=true]){background:#dfedff;color:#134d83}
#karmaChat .kc-thread-line button:first-child{flex:1;min-width:0}
#karmaChat .kc-thread-line span{display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
#karmaChat .kc-thread-line small{margin:3px 0 0;font-size:10px;font-weight:400;color:inherit;opacity:.78}
#karmaChat .kc-thread-menu{display:flex;justify-content:space-evenly;border-bottom:1px solid #cbdce6}
#karmaChat #kcThreads .kc-thread-menu button:last-child{color:#b53536}
#karmaChat.kc-night #kcThreads{background:#102235;border-color:#34495d;color:#dcecff}
#karmaChat.kc-night [data-side-list] h3,#karmaChat.kc-night #kcThreads input::placeholder{color:#9fbeda}
#karmaChat.kc-night .kc-thread-line:has([aria-current=true]){background:#21496c;color:#e4f5ff}
#karmaChat.kc-night #kcThreads .kc-thread-menu button:last-child{color:#ffaaaa}
#karmaChat [data-shade]{position:absolute;inset:0;background:#08233b75;border-radius:0;z-index:4}
#karmaChat .kc-report-actions{flex-wrap:wrap}
#karmaChat .kc-report-actions button{margin:0}
#karmaChat .kc-report-actions button[aria-pressed=true]{color:white;background:#135c99}
#karmaChat .kc-series{display:grid;gap:10px;font-size:13px}
#karmaChat .kc-series>div{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:5px 8px}
#karmaChat .kc-series progress{width:100%;height:12px;accent-color:#157b80;grid-column:1/-1}
#karmaChat .kc-series table{width:100%;border-collapse:collapse}
#karmaChat .kc-series :is(td,th){border-bottom:1px solid #8faec650;text-align:left;padding:7px 0}
#karmaChat .kc-series :is(td,th):last-child{text-align:right}
@@media(max-width:860px){
 #karmaChat.kc-with-side{display:block}
 #karmaChat #kcThreads{position:absolute;inset:0 auto 0 0;width:min(300px,86vw);z-index:5;box-shadow:12px 0 30px #0c2d4920}
}
@@media print{#karmaChat #kcThreads,#karmaChat .kc-report-actions,#karmaChat [data-shade]{display:none!important}}
</style>
<div id="karmaChat">
<button class="kc-launch" aria-expanded="false" aria-controls="karmaPanel"><span class="kc-logo"><img src="{{ asset('assets/karma/karmayoga-logo.webp') }}" alt=""></span>Karma AI</button>
<aside id="kcThreads" hidden aria-label="Chat sidebar">
<div class="kc-sidehead"><b>Conversations</b><button data-hide-side aria-label="Collapse sidebar">‹</button></div>
<button data-side-new>＋ New chat</button>
<input type="search" data-side-search aria-label="Search chats" placeholder="Search chats">
<div data-side-list></div>
</aside>
<button data-shade hidden aria-label="Close sidebar"></button>
<section hidden id="karmaPanel" aria-label="Karma AI">
<header><button type="button" data-side-open hidden aria-controls="kcThreads" aria-label="Toggle sidebar" title="Conversations"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M10 4v16"/></svg></button><strong><span class="kc-logo"><img src="{{ asset('assets/karma/karmayoga-logo.webp') }}" alt=""></span>Karma AI</strong>
@if(auth()->user()->is_admin)
<button data-guide>Guide</button><button data-library>PDFs</button>
@endif
<button data-wide aria-label="Expand chat" title="Expand chat">⛶</button><button data-close aria-label="Close chat">×</button></header>
<div class="kc-actions"><button data-clear>＋ New chat</button><button data-history>History</button><button data-photo>Photo doubt</button><button data-memory>Memory</button><button data-theme>Dark mode</button><button data-attach>Read file</button><input type="file" hidden data-local accept=".pdf,.txt,.png,.jpg,.jpeg,.webp"><button data-study>Tests &amp; reports ↗</button>
@if(auth()->user()->is_admin)<button data-training>AI training ↗</button><button data-review>Insights</button>@endif
<button data-audio>Read aloud</button><button data-export>Export TXT</button><button data-print>Print / PDF</button>
@if(!request()->routeIs('admin.karma.chat'))<button data-page-open>Chat page ↗</button>@endif</div>
<dialog data-browser aria-label="Chats and insights"><div class="kc-line"><b data-heading>History</b><button data-exit>Close</button></div><div data-rows></div></dialog>
<dialog data-prefs aria-label="Study memory">
<div class="kc-line"><b>Study memory</b><button data-dismiss>Close</button></div>
<p>Save study preferences for this account on this ERP. Personal reports are always fetched again.</p>
<label>Study goal<select data-goal><option>General</option>
@foreach(range(6,12) as $grade)<option>Class {{ $grade }}</option>@endforeach
<option>NEET</option><option>JEE</option></select></label>
<label>Tutor language<select data-language><option>English</option><option>Hindi</option><option>Hinglish</option></select></label>
<label>Daily study minutes<input data-minutes type="number" min="15" max="180" value="45" required></label>
<label class="kc-recall"><input type="checkbox" data-recall>Use relevant previous lessons across chats</label>
<p>Optional. Looks through up to 60 recent tutor replies. ERP reports and uploaded excerpts are excluded. Reset removes preferences and stops recall. Chat history stays until you delete it.</p>
<div class="kc-line"><button data-save-prefs>Save preferences</button><button data-forget>Reset memory</button></div>
<div data-pref-status role="status"></div>
</dialog>
<div class="kc-log" role="log" aria-live="polite"></div>
<div class="kc-chips" id="karmaSuggestions" aria-label="Suggested questions" role="region">
<div data-context hidden></div><div data-starters>
@foreach(auth()->user()->is_admin ? ['Branch collection this month','Who is absent today?','Highest pending fees','Teacher classes today','New admissions this month','Batch strength','Last 6 months collection','Lowest batch attendance','Compare cash flow','Total students','Admissions count this month','Today attendance','New enquiries today','Monthly expenses','Pending fees'] : (auth()->user()->roles->contains('title', 'Teacher') ? ['My classes','Tomorrow timetable','My batches','Create 5 MCQs on algebra'] : ['My timetable today','My study mentor','My weekly study plan','My study materials','My fees','Attendance','My performance','Weak chapters','Compare fees','Compare results','Tomorrow timetable','Report card','Next exam','My homework','Notices']) as $prompt)
<button>{{ $prompt }}</button>
@endforeach
<button>Explain Newton's laws</button></div>
</div>
<div data-photo-preview hidden><img alt="Selected question"><div><b>Review the question</b><small>Check every sign and number. Only the edited text will be sent.</small></div><button type="button" data-remove-photo>Remove</button></div>
<div data-error role="status"></div><form><button type="button" data-talk>Mic</button><textarea rows="2" maxlength="1500" required aria-label="Question" placeholder="Type your question…"></textarea>
<button type="button" data-suggest aria-controls="karmaSuggestions" aria-expanded="true" aria-label="Suggested questions" title="Suggested questions">
<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" aria-hidden="true"><path d="M9 17c0-3-4-4-4-8a7 7 0 0 1 14 0c0 4-4 5-4 8H9ZM10 20h4m-3 2h2M12 17v-6m-2-2 2 2 2-2"/></svg>
</button><button>Send</button></form>
@if(auth()->user()->is_admin)
<dialog aria-label="Knowledge library" data-docs>
<div class="kc-line"><b>Academy library</b><button data-dismiss>Close</button></div>
<p>Review the extracted text. Published pages are searchable by everyone signed in. Do not include private records.</p>
<select aria-label="Saved documents" data-list></select>
<label><input type="checkbox" data-ocr checked> Read scanned pages locally (Hindi + English)</label>
<div class="kc-line"><input aria-label="Choose PDF or text" type="file" accept=".pdf,.txt" data-upload></div>
<label>Document name<input data-title maxlength="120"></label>
<div class="kc-line"><select aria-label="Review page" data-page></select></div>
<textarea aria-label="Page text" maxlength="60000" placeholder="Review the text or type a new entry" data-text></textarea>
<div class="kc-line"><label><input type="checkbox" data-live> Publish to all signed-in users</label></div>
<div data-info role="status"></div>
<div class="kc-line"><button data-store>Save document</button><button data-index>Index for search</button><button data-delete hidden>Remove</button></div>
</dialog>
@endif
</section>
</div>
<script>
(() => {
 const root=document.getElementById('karmaChat'), get=s=>root.querySelector(s);
 const panel=get('section'), launch=get('.kc-launch'), log=get('.kc-log'), form=get('form'), input=get('form textarea');
 const headers={'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@json(csrf_token())};
 get('[data-wide]').onclick=()=>{
    const wide=root.classList.toggle('kc-wide');
    get('[data-wide]').textContent=wide?'↙':'⛶';
    get('[data-wide]').setAttribute('aria-label',wide?'Exit full screen':'Expand chat');
 };
 const show=open=>{panel.hidden=!open;launch.hidden=open;launch.setAttribute('aria-expanded',String(open));(open?input:launch).focus()};
 launch.onclick=()=>show(true);
 get('[data-close]').onclick=()=>{window.speechSynthesis?.cancel();root.classList.remove('kc-wide');get('[data-wide]').textContent='⛶';show(false)};
 const suggestions=get('.kc-chips'),toggle=get('[data-suggest]'),context=get('[data-context]');
 function showSuggestions(open){
    const atEnd=log.scrollHeight-log.scrollTop-log.clientHeight<12;
    suggestions.hidden=!open;
    toggle.setAttribute('aria-expanded',String(open));
    toggle.title=open?'Hide suggestions':'Show suggestions';
    if(open){toggle.classList.remove('kc-fresh');suggestions.scrollTop=0}
    if(atEnd)log.scrollTop=log.scrollHeight;
 }
 function clearSuggestions(){
    context.replaceChildren();context.hidden=true;toggle.classList.remove('kc-fresh');
 }
 toggle.onclick=()=>showSuggestions(suggestions.hidden);
 root.onkeydown=e=>{
    if(e.key!=='Escape'||get('dialog[open]'))return;
    if(standalone&&!side.hidden&&compact.matches){setSide(false);return}
    if(!suggestions.hidden){showSuggestions(false);input.focus()}
    else get('[data-close]').click();
 };
 const theme=get('[data-theme]');
 function setTheme(dark){
    root.classList.toggle('kc-night',dark);theme.textContent=dark?'Light mode':'Dark mode';
    theme.setAttribute('aria-pressed',String(dark));
 }
 try{setTheme(localStorage.getItem('karma:night')==='1')}catch{}
 theme.onclick=()=>{setTheme(!root.classList.contains('kc-night'));try{localStorage.setItem('karma:night',root.classList.contains('kc-night')?'1':'0')}catch{}};
 const originalReports=new WeakMap();
 function renderRecord(row,text){
    const [first,...lines]=text.trim().split(/\r?\n/);
    const schedule=first.match(/^(?:(.+) • )?(\w{3}, \d{2} \w{3}) • Base timetable$/);
    const fees=first.match(/^(.+) • Paid (₹[\d,.-]+)$/);
    const due=lines[0]?.match(/^Pending (₹[\d,.-]+)$/);
    const attendance=first.match(/^(.+) • (.+?) • (\d+)\/(\d+) present \(including late\) • ([\d.]+%) • (\d+) absent$/);
    const slots=lines.map(line=>line.match(/^(.+) • (\d\d:\d\d)–(\d\d:\d\d)(?: • (.+))?$/));
    const isSchedule=schedule && lines.length && (slots.every(Boolean)||lines[0]?.startsWith('No classes listed.'));
    const isFee=fees && due && lines.length===1;
    const mentor=first.match(/^(.+) • Study mentor • (.+) • (\d+ min)$/);
    const catalogue=first.match(/^(Course fees|Batches|Courses|Subjects|Fee structures) • (.+)$/);
    const title=catalogue?catalogue[1]:mentor?'Personal study mentor':isSchedule?'Class timetable':isFee?'Fee balance':attendance?'Attendance':'ERP response';
    const subtitle=catalogue?catalogue[2]:mentor?mentor.slice(1).join(' · '):isSchedule?[schedule[2],schedule[1]].filter(Boolean).join(' · '):isFee?fees[1]:attendance?attendance[2]+' · '+attendance[1]:'';
    originalReports.set(row,text);
    row.className='kc-record';
    const head=el(row,'div','','kc-record-head');
    const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),path=document.createElementNS(ns,'path');
    svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('aria-hidden','true');
    path.setAttribute('d',isSchedule?'M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2M7 3v4m10-4v4M3 10h18M7 14h2m4 0h2m-8 3h2':'M5 3h14v18H5zM9 8h6m-6 4h6m-6 4h3');
    path.setAttribute('stroke','currentColor');path.setAttribute('stroke-width','1.8');path.setAttribute('stroke-linecap','round');path.setAttribute('fill','none');
    svg.append(path);head.append(svg);
    const label=el(head,'div');el(label,'strong',title);if(subtitle)el(label,'span',subtitle);
    if(subtitle)el(head,'small','ERP');
    const body=el(row,'div','','kc-record-body');
    const note=line=>el(body,'div',line,'kc-note');
    const clock=value=>{
       const [h,m]=value.split(':');
       return (+h%12||12)+':'+m+(+h>=12?' PM':' AM');
    };
    if(catalogue){
       for(const line of lines){
          const parts=line.split(' • ');
          const entry=el(body,'div','','kc-slot');
          el(entry,'strong',parts.shift());
          if(parts.length&&['Course fees','Fee structures'].includes(catalogue[1])){
             const price=parts.pop();
             el(entry,'b',price,price.startsWith('₹')?'kc-price':'kc-unset');
          }
          if(parts.length)el(entry,'span',parts.join(' · '));
       }
    }else if(mentor){
       const plan=el(body,'div','','kc-mentor');
       for(const line of lines)el(plan,/^Lowest/.test(line)?'strong':'div',line,/^\d+\./.test(line)?'kc-step':'kc-note');
    }else if(isSchedule){
       if(!slots[0])return note(lines.join('\n'));
       for(const [,subject,start,end,room] of slots){
          const item=el(body,'div','','kc-slot');
          el(item,'strong',subject);el(item,'time',clock(start)+' – '+clock(end));
          if(room)for(const detail of room.split(' • '))el(item,'span',/^(?:room\b|teacher:)/i.test(detail)?detail:'Room '+detail);
       }
    }else if(isFee||attendance){
       const grid=el(body,'div','','kc-values');
       const metric=(name,value,cls)=>el(el(grid,'div',name,cls),'strong',value);
       if(isFee){
          metric('Paid',fees[2],'kc-paid');metric('Pending',due[1],'kc-due');
       }else{
          metric('Attendance',attendance[5]);metric('Present incl. late',attendance[3]+'/'+attendance[4],'kc-paid');metric('Absent',attendance[6],'kc-due');
          lines.forEach(note);
       }
    }else text.trim().split(/\n\n+/).forEach(note);
 }

 // All model and document text stays inert, including inside Markdown.
 function inlineText(parent,raw){
    const tokens=/\*\*([^*\n]+)\*\*|\x60([^\x60\n]+)\x60|\\frac\{([^{}]+)\}\{([^{}]+)\}|\\sqrt\{([^{}]+)\}|([\^_])(?:\{([0-9a-zA-Z+-]+)\}|(\d+))|\\(times|div|cdot|pi|theta|pm|leq|geq)\b/g;
    let pos=0;
    for(const m of raw.matchAll(tokens)){
       parent.append(raw.slice(pos,m.index));
       if(m[1])inlineText(el(parent,'strong'),m[1]);
       else if(m[2])el(parent,'code',m[2]);
       else if(m[3]){
          const frac=el(parent,'span','','kc-frac');el(frac,'span',m[3]);el(frac,'span',m[4]);
          frac.setAttribute('aria-label',m[3]+' over '+m[4]);
       }else if(m[5])parent.append('√('+m[5]+')');
       else if(m[6])el(parent,m[6]==='^'?'sup':'sub',m[7]||m[8]);
       else parent.append({times:'×',div:'÷',cdot:'·',pi:'π',theta:'θ',pm:'±',leq:'≤',geq:'≥'}[m[9]]);
       pos=m.index+m[0].length;
    }
    parent.append(raw.slice(pos));
 }
 function answerBlocks(row,text){
    originalReports.set(row,text);
    const body=el(row,'div','','kc-answer'),lines=text.split(/\r?\n/);
    let list=null,block=null;
    const cells=s=>s.trim().replace(/^\||\|$/g,'').split('|').map(x=>x.trim());
    for(let i=0;i<lines.length;i++){
       const line=lines[i].trim();
       if(/^(\x60){3}/.test(line)){list=null;block=block?null:el(body,'pre');continue}
       if(block){block.append(lines[i]+'\n');continue}
       const item=line.match(/^(\d+[.)]|[-*•])\s+(.+)$/);
       if(item){
          const type=/^\d/.test(item[1])?'ol':'ul';
          if(!list||list.localName!==type){
             list=el(body,type);
             if(type==='ol')list.start=parseInt(item[1],10);
          }
          inlineText(el(list,'li'),item[2]);continue;
       }
       list=null;
       if(!line)continue;
       if(line.includes('|')&&lines[i+1]?.includes('|')&&cells(lines[i+1]).every(x=>/^:?-{3,}:?$/.test(x))){
          const table=el(el(body,'div','','kc-table-wrap'),'table');
          const makeRow=(s,tag)=>{const tr=el(table,'tr');for(const val of cells(s))inlineText(el(tr,tag),val)};
          makeRow(line,'th');i++;
          while(lines[i+1]?.includes('|'))makeRow(lines[++i],'td');
          continue;
       }
       const heading=line.match(/^#{1,6}\s+(.+)/);
       inlineText(el(body,heading?'h3':'p'),(heading?heading[1]:line).replace(/\\\((.+?)\\\)|\\\[(.+?)\\\]|\$\$([^$]+)\$\$/g,'$1$2$3'));
    }
 }
 function add(text,source){
    const row=document.createElement('article');
    if(source==='ERP')renderRecord(row,text);
    else if(source){const tag=document.createElement('small');tag.textContent=source;row.append(tag)}
    else row.className='mine';
    if(source!=='ERP'){
       if(source&&/^(AI tutor|Math tutor|AI practice)/.test(source)&&!text.startsWith('Preparing questions'))answerBlocks(row,text);
       else row.append(document.createTextNode(text));
    }
    log.append(row);log.scrollTop=log.scrollHeight;return row;
 }
 const standalone=@json(request()->routeIs('admin.karma.chat'));
 let thread=null,lastAnswer='';
 function syncThread(id){
    thread=id;
    if(!standalone)return;
    highlightSide();
    const url=new URL(location.href);
    if(id)url.searchParams.set('chat',id);else url.searchParams.delete('chat');
    window.history.replaceState(null,'',url);
 }
 function reset(){clearSuggestions();showSuggestions(!matchMedia('(max-height:530px)').matches);syncThread(null);lastAnswer='';get('[data-error]').textContent='';log.replaceChildren();add('Hello! Ask me about your ERP records, the academy, or your studies. You can find saved chats in History. Admins may review unanswered questions. Leave out private details, passwords and OTPs.','Karmayoga Academy')}
 get('[data-clear]').onclick=()=>{if(!preview.hidden){input.value=beforePhoto;releasePhoto()}reset()};
 async function api(url,body,progress){
    const res=await fetch(url,{headers,method:body?'POST':'GET',body:JSON.stringify(body)});
    if(!res.ok)throw Error(res.status===429?'Please wait a minute.':res.status===409?'Document changed. Reopen the library.':res.status===422?(await res.json()).message:'Request failed. Refresh and try again.');
    if(res.headers.get('content-type')?.includes('application/x-ndjson')){
       const reader=res.body.getReader(), decoder=new TextDecoder();
       let buffer='',answer='',result;
       while(true){
          const {value,done}=await reader.read();
          buffer+=decoder.decode(value,{stream:!done});
          const lines=buffer.split('\n');buffer=lines.pop();
          for(const line of lines){
             if(!line.trim())continue;
             const event=JSON.parse(line);
             if(event.error)throw Error(event.error);
             if(event.delta){answer+=event.delta;progress?.(answer)}
             if(event.result)result=event.result;
          }
          if(done)break;
       }
       if(!result)throw Error('Response interrupted. Please retry.');
       return result;
    }
    return res.json();
 }
 const modal=get('[data-browser]'), rows=get('[data-rows]'), warn=get('[data-error]');
 const historyApi=body=>api(@json(route('admin.karma.history', [], false)),body);
 function el(parent,tag,text,cls){
    const item=document.createElement(tag);item.textContent=text||'';if(cls)item.className=cls;parent.append(item);return item;
 }
 function btn(parent,label,fn){
    const b=el(parent,'button',label);b.type='button';
    b.onclick=async()=>{b.disabled=true;try{await fn(b)}catch(e){alert(e.message)}finally{b.disabled=false}};
    return b;
 }
 function related(questions,original){
    if(!questions?.length)return;
    context.replaceChildren();context.hidden=false;
    toggle.classList.toggle('kc-fresh',suggestions.hidden);
    const group=context;
    el(group,'small','Try a related question');
    for(const question of questions)btn(group,question,()=>{
       if(input.disabled)return;
       if(input.value.trim()){warn.textContent='Send or clear your draft first.';input.focus();return}
       input.value=question;form.requestSubmit();
    });
    if(original)btn(group,'Edit question',()=>{
       if(input.disabled)return;
       if(input.value.trim()){warn.textContent='Send or clear your draft first.';input.focus();return}
       showSuggestions(false);warn.textContent='';input.value=original;input.focus();input.setSelectionRange(original.length,original.length);
    }).classList.add('kc-edit-question');
 }
 let retry=false;
 function controls(row,data,original){
    const text=data.correction||data.answer;
    const tools=el(row,'div','','kc-tools');
    const hiddenReport=data.source==='ERP'&&!!data.question;
    if(!hiddenReport){
       btn(tools,'Copy',async b=>{await navigator.clipboard.writeText(text);b.textContent='Copied'});
       if(data.source!=='ERP'&&navigator.share)btn(tools,'Share',async()=>{
          try{await navigator.share({title:'Karma AI',text})}catch(e){if(e.name!=='AbortError')throw e}
       });
       if(data.id){
          for(const [icon,vote,label] of [['👍','up','Helpful'],['👎','down','Not helpful']]){
             const b=btn(tools,icon,async()=>{
                await historyApi({action:'rate',id:data.id,vote});
                for(const other of tools.querySelectorAll('[data-vote]'))other.setAttribute('aria-pressed',String(other===b));
             });
             b.dataset.vote=vote;b.title=label;b.setAttribute('aria-label',label);b.setAttribute('aria-pressed',String(data.vote===vote));
          }
       }
    }
    if(data.source==='ERP'&&text.includes('Open My Portal → Study Materials')){
       const link=el(tools,'a','Open My Portal');link.href=@json(route('admin.my-portal.index',[],false));
    }
    if(original)btn(tools,data.source==='ERP'?'Refresh report':'Regenerate',()=>{
       if(input.disabled||input.value.trim()){warn.textContent='Finish your draft first.';return}
       input.value=original;retry=true;form.requestSubmit();
    });
    if(data.source==='ERP'&&!hiddenReport){
       const rates=[...text.matchAll(/(\d+(?:\.\d+)?)%/g)].filter(m=>Number(m[1])<=100);
       const points=text.split('\n').map(line=>line.match(/(?:^| • )((?:\d\d )?[A-Z][a-z]{2} \d{4}) • (?:Paid ₹([\d,.]+)|(?:\d+\/\d+ present \(including late\) • )?([\d.]+)%)/)).filter(Boolean);
       if(points.length>1){
          const chart=el(tools,'details','','kc-chart');chart.open=true;
          el(chart,'summary',points[0][2]?'Payment trend':'Percentage trend');
          const max=points[0][2]?Math.max(1,...points.map(m=>Number(m[2]?.replaceAll(',','')||0))):100;
          for(const [,period,money,pct] of points){
             const line=el(chart,'label',period);
             const bar=el(line,'progress');bar.max=max;bar.value=Number(money?.replaceAll(',','')||pct);
             el(line,'output',money?'₹'+money:pct+'%');
          }
       }else if(rates.length===1&&text.includes('present (including late)')){
          const meter=el(tools,'progress');meter.max=100;meter.value=Number(rates[0][1]);meter.setAttribute('aria-label','Attendance');
       }
    }
 }
 function interactiveReport(row,report,text){
    const {title,period,note,rows:values,money}=report;
    originalReports.set(row,text);row.replaceChildren();
    const head=el(row,'div','','kc-record-head'),label=el(head,'div');
    el(label,'strong',title);el(label,'span',period);el(head,'small','ERP');
    const body=el(row,'div','','kc-record-body');
    if(!values.length){el(body,'div','No matching records.','kc-note');return}
    el(body,'div',note,'kc-note');
    const actions=el(body,'div','','kc-report-actions');
    let table=false,order=0;
    const chart=btn(actions,'Chart',()=>{table=false;draw()});
    const grid=btn(actions,'Table',()=>{table=true;draw()});
    const sort=btn(actions,'Sort',()=>{order=(order+1)%3;draw()});
    const format=n=>money?'₹'+Number(n).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}):String(n);
    const sorted=()=>order?[...values].sort((x,y)=>(order===1?-1:1)*(x[1]-y[1])):values;
    btn(actions,'CSV',()=>{
       const quote=s=>{let t=String(s);if(/^\s*[=+@-]/.test(t))t="'"+t;return '"'+t.replaceAll('"','""')+'"'};
       const csv=[[title,period],['Item',money?'Amount (INR)':'Count'],...sorted()].map(r=>r.map(quote).join(',')).join('\r\n');
       const url=URL.createObjectURL(new Blob(['\ufeff'+csv],{type:'text/csv;charset=utf-8'}));
       const link=document.createElement('a');link.href=url;link.download='Karma-report.csv';link.click();setTimeout(()=>URL.revokeObjectURL(url),3000);
    });
    const view=el(body,'div','','kc-series');
    function draw(){
       view.replaceChildren();
       chart.setAttribute('aria-pressed',String(!table));grid.setAttribute('aria-pressed',String(table));
       sort.textContent=['Sort by value','Highest first ↓','Lowest first ↑'][order];
       const max=values.reduce((v,r)=>Math.max(v,Math.abs(r[1])),1);
       const list=table?el(view,'table'):view;
       if(table){const h=el(list,'tr');el(h,'th','Item');el(h,'th',money?'Amount':'Count')}
       for(const [k,n] of sorted()){
          const item=el(list,table?'tr':'div');
          el(item,table?'td':'span',k);el(item,table?'td':'strong',format(n));
          if(!table){
             const bar=el(item,'progress');bar.max=max;bar.value=Math.abs(n);bar.setAttribute('aria-label',k+' '+format(n));
          }
       }
    }
    draw();
 }
 function display(data,original=data.question){
    lastAnswer=data.correction||data.answer;
    const row=add(data.answer,data.source);
    if(data.source==='ERP'&&data.report)interactiveReport(row,data.report,data.answer);
    if(data.correction)el(row,'p','Admin correction\n'+data.correction);
    if(!data.correction)related(data.followUps?.length?data.followUps:data.suggestions,original);
    controls(row,data,original);
    if(data.source!=='ERP'&&data.id){
       row.append(document.createElement('br'));
       if(data.flagged)el(row,'small','Sent for review');
       else btn(row,'Report answer',async b=>{
          if(!confirm('Share this question and answer with the academy admin for review?'))return;
          await historyApi({action:'flag',id:data.id});b.replaceWith(document.createTextNode('Sent for review'));
       });
    }
    log.scrollTop=log.scrollHeight;
 }
 async function read(id,before){
    const turns=await historyApi({action:'read',thread:id,...(before?{before}:{})});
    if(!turns.length){if(before)log.firstElementChild?.remove();return}
    const old=before?[...log.children].slice(1):[],last=lastAnswer;
    const retained=before?[...context.childNodes]:[],fresh=toggle.classList.contains('kc-fresh');
    showSuggestions(false);syncThread(id);log.replaceChildren();
    if(turns.length===30)btn(log,'Load earlier messages',()=>read(id,turns[0].id));
    for(const t of turns){clearSuggestions();add(t.question);display(t)}
    if(before){context.replaceChildren(...retained);context.hidden=!retained.length;toggle.classList.toggle('kc-fresh',fresh)}
    if(before){lastAnswer=last;log.append(...old);log.scrollTop=0}
    modal.close();
 }
 async function browse(stats=false){
    if(input.disabled)return;
    rows.replaceChildren();get('[data-heading]').textContent=stats?'Last 30 days':'Recent conversations';
    if(!modal.open)modal.showModal();
    rows.textContent='Loading…';
    try{
       const data=await historyApi({action:stats?'stats':'list'});rows.replaceChildren();
       if(!stats){
          if(!data.length)rows.textContent='No saved chats.';
          const search=el(rows,'input');search.type='search';search.placeholder='Search recent chat titles';search.setAttribute('aria-label',search.placeholder);
          search.oninput=()=>{for(const line of rows.querySelectorAll('.kc-line'))line.hidden=!line.firstChild.textContent.toLowerCase().includes(search.value.trim().toLowerCase())};
          for(const t of data){
             const line=el(rows,'div','','kc-line');
             btn(line,t.date+' · '+t.title,()=>read(t.thread));
             btn(line,'Delete',async()=>{
                if(!confirm('Permanently delete this conversation?'))return;
                await historyApi({action:'delete',thread:t.thread});line.remove();if(thread===t.thread)reset();
             });
          }
          return;
       }
       const grid=el(rows,'div','','kc-stats');
       const card=(name,value,note)=>{const d=el(grid,'div');el(d,'small',name);el(d,'b',String(value));el(d,'small',note)};
       card('Users',data.users,'Active accounts');
       card('Feedback',data.up+' helpful',data.down+' not helpful · latest 100 replies');
       for(const x of data.byType)card(x.kind.toUpperCase(),x.total,Math.round(x.ms)+' ms avg');
       const status=el(rows,'p','Check the AI server and installed models.');
       btn(rows,'Check AI connection',async()=>{
          status.textContent='Checking…';
          const health=await historyApi({action:'status'});
          status.textContent=health.connection+' · Tutor '+(health.tutor?'ready':'unavailable')+' · Search model '+(health.search?'ready':'unavailable');
       });
       el(rows,'b','Reported answers');
       if(!data.review.length)el(rows,'p','Nothing waiting for review.');
       for(const t of data.review){
          const box=el(rows,'div');el(box,'p',t.question+'\n\n'+t.answer);
          const field=el(box,'textarea');field.placeholder='Correction for this user only';field.maxLength=3000;
          @if(auth()->user()->is_admin)
          btn(box,'Prepare guide entry',()=>{
             if(!field.value.trim()){field.focus();return}
             const draft=document.createElement('form');
             draft.method='POST';draft.target='_blank';draft.rel='noopener';
             draft.action=@json(route('admin.karma.training',[],false));
             for(const [name,value] of Object.entries({_token:headers['X-CSRF-TOKEN'],question:t.question,answer:field.value})){
                 const item=document.createElement('input');item.type='hidden';item.name=name;item.value=value;draft.append(item);
             }
             document.body.append(draft);draft.submit();draft.remove();
          });
          @endif
          btn(box,'Save correction',async()=>{
             if(!field.value.trim())return;
             await historyApi({action:'correct',id:t.id,correction:field.value});box.remove();
          });
       }
    }catch(e){rows.textContent=e.message}
 }
 const side=get('#kcThreads'),sideOpen=get('[data-side-open]'),sideList=get('[data-side-list]'),sideSearch=get('[data-side-search]'),shade=get('[data-shade]');
 const compact=matchMedia('(max-width:860px)');
 let sideItems=[],sideRequest=0;
 function highlightSide(){
    for(const b of sideList.querySelectorAll('[data-thread]'))b.setAttribute('aria-current',String(b.dataset.thread===thread));
 }
 function setSide(open){
    side.hidden=!open;root.classList.toggle('kc-with-side',open);
    shade.hidden=!(open&&compact.matches);sideOpen.setAttribute('aria-expanded',String(open));
    if(open&&compact.matches)sideSearch.focus();
    if(!open)sideOpen.focus();
 }
 function renderSide(){
    const query=sideSearch.value.trim().toLowerCase();
    sideList.replaceChildren();
    for(const pinned of [true,false]){
       const matches=sideItems.filter(t=>!!t.pinned===pinned&&t.title.toLowerCase().includes(query));
       if(!matches.length)continue;
       el(sideList,'h3',pinned?'Pinned':'Recent');
       for(const t of matches){
          const line=el(sideList,'div','','kc-thread-line');
          const open=btn(line,'',async()=>{
             if(input.disabled||t.thread===thread){if(compact.matches)setSide(false);return}
             if(input.value.trim()){warn.textContent='Send or clear your draft first.';setSide(false);return}
             input.disabled=get('[data-clear]').disabled=true;
             try{await read(t.thread);if(compact.matches)setSide(false)}
             finally{input.disabled=get('[data-clear]').disabled=false;input.focus()}
          });
          open.dataset.thread=t.thread;open.title=t.title;
          el(open,'span',t.title);el(open,'small',t.date);
          const menu=el(sideList,'div','','kc-thread-menu');menu.hidden=true;
          const more=btn(line,'•••',()=>{
             const show=menu.hidden;
             for(const m of sideList.querySelectorAll('.kc-thread-menu'))m.hidden=true;
             for(const b of sideList.querySelectorAll('[aria-expanded]'))b.setAttribute('aria-expanded','false');
             menu.hidden=!show;more.setAttribute('aria-expanded',String(show));
          });
          more.setAttribute('aria-label','Options for '+t.title);more.setAttribute('aria-expanded','false');
          const change=async(action,fields={})=>{
             if(input.disabled)return;
             await historyApi({action,thread:t.thread,...fields});
             if(action==='delete'&&thread===t.thread)reset();
             await loadSide();
          };
          btn(menu,t.pinned?'Unpin':'Pin',()=>change(t.pinned?'unpin':'pin'));
          btn(menu,'Rename',()=>{
             const title=prompt('Chat name (up to 90 characters)',t.title)?.trim();
             if(!title||title===t.title)return;
             if(title.length>90)throw Error('Use up to 90 characters.');
             return change('rename',{title});
          });
          btn(menu,'Delete',()=>{if(confirm('Permanently delete this conversation?'))return change('delete')});
       }
    }
    if(!sideList.children.length)el(sideList,'p',query?'No matching chats.':'Your chats will appear here.');
    highlightSide();
 }
 async function loadSide(){
    if(!standalone)return;
    const id=++sideRequest;
    try{
       const items=await historyApi({action:'list'});
       if(id!==sideRequest)return;
       sideItems=items;renderSide();
    }catch(e){if(id===sideRequest){sideList.replaceChildren();btn(sideList,'Retry loading chats',loadSide)}}
 }
 sideSearch.oninput=renderSide;
 sideOpen.onclick=()=>setSide(side.hidden);
 shade.onclick=get('[data-hide-side]').onclick=()=>setSide(false);
 get('[data-side-new]').onclick=()=>{if(!input.disabled){get('[data-clear]').click();if(compact.matches)setSide(false);input.focus()}};
 const params=new URLSearchParams(location.search);
 const childId=@json($portalStudent->id ?? null) || params.get('student_id');
 reset();
 get('[data-study]').onclick=()=>{
    const url=new URL(@json(route('admin.karma.study',[],false)),location.href);
    if(childId)url.searchParams.set('student_id',childId);
    window.open(url.href,'_blank','noopener');
 };
 if(standalone){
    root.classList.add('kc-wide');get('[data-wide]').hidden=true;show(true);
    sideOpen.hidden=false;setSide(!compact.matches);loadSide();
    compact.addEventListener('change',()=>setSide(!compact.matches));
    get('[data-close]').onclick=()=>{window.speechSynthesis?.cancel();location.href=@json(url('/home'))};
    if(params.get('chat')){
        input.disabled=true;
        read(params.get('chat')).catch(e=>warn.textContent=e.message).finally(()=>{input.disabled=false;input.focus()});
    }
 }else{
    get('[data-page-open]').onclick=()=>{
       const target=new URL(@json(route('admin.karma.chat',[],false)),location.href);
       if(thread)target.searchParams.set('chat',thread);
       if(childId)target.searchParams.set('student_id',childId);
       window.open(target.href,'_blank','noopener');
    };
 }
 get('[data-export]').onclick=()=>{
    const text=Array.from(log.querySelectorAll('article')).map(row=>{
        if(originalReports.has(row))return (row.classList.contains('kc-record')?'ERP':row.querySelector('small')?.textContent)+'\n'+originalReports.get(row)+(row.querySelector(':scope > p')?'\n'+row.querySelector(':scope > p').textContent:'');
        const copy=row.cloneNode(true);copy.querySelectorAll('button,.kc-tools').forEach(b=>b.remove());
        copy.querySelectorAll('small,p').forEach(tag=>{tag.before('\n');tag.after('\n')});
        return (row.classList.contains('mine')?'You\n':'')+copy.textContent.trim();
    }).join('\n\n');
    const url=URL.createObjectURL(new Blob(['\ufeff'+text],{type:'text/plain;charset=utf-8'}));
    const a=document.createElement('a');a.href=url;a.download='Karma-chat.txt';a.click();setTimeout(()=>URL.revokeObjectURL(url),3000);
 };
 get('[data-print]').onclick=()=>{
    document.body.classList.add('kc-print');
    try{window.print()}finally{document.body.classList.remove('kc-print')}
 };
 get('[data-history]').onclick=()=>{if(!standalone)return browse();setSide(true);sideSearch.focus();loadSide()};
 if(get('[data-review]'))get('[data-review]').onclick=()=>browse(true);
 get('[data-exit]').onclick=()=>modal.close();
 const synth=window.speechSynthesis;
 synth?.getVoices();
 get('[data-audio]').onclick=()=>{
    if(synth?.speaking){synth.cancel();return}
    if(!lastAnswer){warn.textContent='Ask a question first.';return}
    const language=/[\u0900-\u097f]/.test(lastAnswer)?'hi':'en';
    const voice=synth?.getVoices().find(v=>v.localService&&v.lang.startsWith(language));
    if(!voice){warn.textContent='No matching offline voice is installed.';return}
    const msg=new SpeechSynthesisUtterance(lastAnswer);msg.voice=voice;msg.lang=voice.lang;synth.speak(msg);
 };
 const prefs=get('[data-prefs]'), savePrefs=get('[data-save-prefs]'),forget=get('[data-forget]'),status=get('[data-pref-status]');
 async function changePrefs(action){
    const minutes=get('[data-minutes]');
    if(action==='remember'&&!minutes.reportValidity())return;
    savePrefs.disabled=forget.disabled=true;status.textContent='Loading…';
    try{
       const fields=action==='remember'?{goal:get('[data-goal]').value,minutes:Number(minutes.value),language:get('[data-language]').value,recall:get('[data-recall]').checked}:{};
       const {profile}=await historyApi({action,...fields});
       get('[data-goal]').value=profile.goal||'General';minutes.value=profile.minutes||45;
       get('[data-language]').value=profile.language||'English';get('[data-recall]').checked=!!profile.recall;
       status.textContent=action==='remember'?'Preferences saved.':action==='forget'?'Memory reset.':'';
    }catch(e){status.textContent=e.message}
    finally{savePrefs.disabled=forget.disabled=false}
 }
 get('[data-memory]').onclick=()=>{prefs.showModal();changePrefs('memory')};
 savePrefs.onclick=()=>changePrefs('remember');forget.onclick=()=>changePrefs('forget');
 get('[data-dismiss]').onclick=()=>prefs.close();
 const fileInput=get('[data-local]'),attach=get('[data-attach]'),photo=get('[data-photo]'),preview=get('[data-photo-preview]');
 let photoUrl='',beforePhoto='';
 function releasePhoto(){
    if(photoUrl)URL.revokeObjectURL(photoUrl);
    photoUrl='';preview.hidden=true;preview.querySelector('img').removeAttribute('src');
 }
 get('[data-remove-photo]').onclick=()=>{input.value=beforePhoto;releasePhoto();warn.textContent='';input.focus()};
 photo.onclick=()=>{if(!input.disabled){fileInput.accept='.jpg,.jpeg,.png,.webp';fileInput.click()}};
 attach.onclick=()=>{if(!input.disabled){fileInput.accept='.pdf,.txt,.png,.jpg,.jpeg,.webp';fileInput.click()}};
 fileInput.onchange=async()=>{
    const file=fileInput.files[0];fileInput.value='';
    if(!file||input.disabled)return;
    if(file.size>12*1024*1024){warn.textContent='Select a file under 12 MB.';return}
    if(photoUrl){warn.textContent='Remove the current photo first.';return}
    const image=/\.(jpe?g|png|webp)$/i.test(file.name);
    attach.disabled=photo.disabled=input.disabled=get('[data-clear]').disabled=true;
    try{
       warn.textContent='Reading locally…';
       const reader=await import(@json(asset('assets/karma/reader.js'))+'?v=photo2');
       const pages=await reader.readStudyFile(file,s=>warn.textContent=s);
       const all=pages.join('\n').replace(/\s+/g,' ').trim();
       if(!all)throw Error('No readable text found. Crop to one clear, printed question or type it here.');
       const limit=1350-input.value.length;
       if(image&&all.length>limit)throw Error('This photo contains too much text. Crop to one question so no part is lost.');
       if(limit<80)throw Error('Shorten your draft before reading a file.');
       const words=input.value.toLowerCase().match(/[\p{L}\p{M}]{4,}/gu)||[];
       const chunks=all.match(new RegExp('[\\s\\S]{1,'+limit+'}','g'))||[];
       const score=t=>words.filter(w=>t.toLowerCase().includes(w)).length;
       const excerpt=chunks.sort((a,b)=>score(b)-score(a))[0];
       if(image){
          beforePhoto=input.value;photoUrl=URL.createObjectURL(file);preview.querySelector('img').src=photoUrl;preview.hidden=false;
       }
       input.value=(input.value||(image?'Solve the question step by step. Check the answer.':'Explain this study material'))+'\n\nExcerpt: '+excerpt;
       warn.textContent=(chunks.length>1?'One excerpt selected. ':'')+'Check the text and remove private details before sending. Sent text is saved in chat.';
    }catch(e){warn.textContent=e.message}
    finally{input.disabled=photo.disabled=attach.disabled=get('[data-clear]').disabled=false;input.focus()}
 };
 const mic=get('[data-talk]');
 mic.onclick=async()=>{
    const Speech=window.SpeechRecognition||window.webkitSpeechRecognition;
    if(!Speech||!('processLocally' in Speech.prototype)){warn.textContent='On-device dictation unavailable. Use keyboard dictation.';return}
    const speech=new Speech();speech.processLocally=true;
    speech.lang=navigator.language.startsWith('hi')?'hi-IN':'en-IN';
    speech.onresult=e=>{input.value=e.results[0][0].transcript;input.focus()};
    speech.onerror=()=>warn.textContent='Check microphone permissions and the offline language pack.';
    speech.onend=()=>{mic.disabled=false;mic.textContent='Mic'};
    try{speech.start();mic.disabled=true;mic.textContent='Listening…'}catch(e){warn.textContent=e.message}
 };
 input.onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();form.requestSubmit()}};
 get('[data-starters]').onclick=e=>{
    if(e.target.tagName!=='BUTTON'||input.disabled)return;
    if(input.value.trim()){warn.textContent='Send or clear your draft first.';input.focus();return}
    input.value=e.target.textContent;form.requestSubmit();
 };
 form.onsubmit=async e=>{
    e.preventDefault();const message=input.value.trim();if(!message||input.disabled)return;
    releasePhoto();clearSuggestions();showSuggestions(false);
    const regenerate=retry;retry=false;
    const find=!message.includes('Excerpt:')&&message.match(/^(?:open|show module|go to|khol[o]?|खोलो)\s+(.+)/i);
    if(find){
       if(standalone){warn.textContent='Open the ERP dashboard to search its menu.';return}
       const terms=find[1].toLowerCase().split(/\s+/);
       const links=Array.from(document.querySelectorAll('#sidebar nav a[href]')).filter(a=>{
          const url=new URL(a.href,location.href);
          return url.origin===location.origin&&url.pathname.includes('/admin')&&!a.hasAttribute('onclick')&&
            terms.every(t=>(a.textContent+' '+url.pathname).toLowerCase().includes(t));
       });
       input.value='';add(message);
       const row=add(links.length?'Select a section':'I am sorry, I could not find that section.','ERP menu');
       if(!links.length){
          const prompts=[...get('[data-starters]').querySelectorAll('button')].map(b=>b.textContent);
          const score=q=>terms.filter(t=>q.toLowerCase().includes(t)).length;
          related(prompts.sort((a,b)=>score(b)-score(a)).slice(0,3),message);
       }
       for(const a of links.slice(0,8)){const link=document.createElement('a');link.href=a.href;link.textContent=a.textContent.trim();row.append(document.createElement('br'),link)}
       log.scrollTop=log.scrollHeight;return;
    }
    warn.textContent='';get('[data-clear]').disabled=true;input.value='';input.disabled=get('form button:last-child').disabled=true;
    add(message);let pending=add('Checking…','Karma AI');pending.classList.add('kc-pending');
    try{
      let offset=0,stop=false;
      do{
         const data=await api(@json(route('admin.karma.ask', [], false)),{message,offset,regenerate,stream:true,...(thread?{thread}:{}),student_id:childId},partial=>{
            pending.classList.remove('kc-pending');pending.lastChild.textContent=partial;log.scrollTop=log.scrollHeight;
         });
         if(!pending.isConnected)break;
         pending.remove();syncThread(data.thread);display(data,message);
         offset=data.next;
         if(!offset||stop){loadSide();break}
         pending=add('Preparing questions from '+(offset+1)+'…','AI practice');
         btn(pending,'Stop after this set',b=>{stop=true;b.textContent='Stopping…'});
      }while(!stop)
    }catch(error){if(pending.isConnected)add(error.message,'Karma AI')}
    finally{pending.remove();get('[data-clear]').disabled=false;input.disabled=get('form button:last-child').disabled=false;if(!panel.hidden)input.focus()}
 };
 if(get('[data-library]')){
    const training=@json(route('admin.karma.training',[],false));
    get('[data-guide]').onclick=()=>window.open(training+'#guide','_blank','noopener');
    get('[data-training]').onclick=()=>window.open(training,'_blank','noopener');
    const libraryUrl=@json(route('admin.karma.library', [], false));
    const dlg=get('[data-docs]'), info=get('[data-info]'), list=get('[data-list]'), page=get('[data-page]'), body=get('[data-text]'), title=get('[data-title]'), live=get('[data-live]'), upload=get('[data-upload]');
    let docs=[], current, pages, index, dirty=false;
    function selectDoc(doc){
        current=doc;title.value=doc?.title||'';live.checked=!!doc?.published;
        pages=doc?doc.pages.map(p=>p||''):[''];index=0;
        page.replaceChildren(...pages.map((_,i)=>new Option('Page '+(i+1)+' of '+pages.length,i)));
        body.value=pages[0];get('[data-delete]').hidden=!doc?.id;dirty=false;info.textContent='';
    }
    function refresh(rows,id){
        docs=rows;
        list.replaceChildren(new Option('+ New document',''),...rows.map(d=>new Option((d.published?'Live · ':'Draft · ')+d.title,d.id)));
        list.value=id||'';selectDoc(docs.find(d=>d.id===id));
    }
    function busy(state){dlg.querySelectorAll('input,button,textarea,select').forEach(el=>el.disabled=state)}
    get('[data-library]').onclick=async()=>{
        try{refresh(await api(libraryUrl));dlg.showModal()}catch(e){alert(e.message)}
    };
    const discard=()=>!dirty||confirm('Discard unsaved changes?');
    get('[data-dismiss]').onclick=()=>{if(discard())dlg.close()};
    dlg.oncancel=e=>{if(upload.disabled||!discard())e.preventDefault()};
    list.onchange=()=>{if(discard())selectDoc(docs.find(d=>d.id===list.value));else list.value=current?.id||''};
    page.onchange=()=>{index=Number(page.value);body.value=pages[index]};
    body.oninput=()=>{pages[index]=body.value;dirty=true};
    title.oninput=live.onchange=()=>dirty=true;
    upload.onchange=async()=>{
        const file=upload.files[0];upload.value='';if(!file||!discard())return;
        busy(true);
        try{
            if(file.size>12*1024*1024)throw Error('Choose a file up to 12 MB.');
            info.textContent='Reading document…';
            const reader=await import(@json(asset('assets/karma/reader.js')));
            const result=await reader.readPages(file,msg=>info.textContent=msg,get('[data-ocr]').checked);
            list.value='';selectDoc({title:file.name.slice(0,120),pages:result,published:false});dirty=true;
            const blank=result.filter(p=>!p.trim()).length;
            info.textContent=blank?blank+' blank or scanned pages. Review before publishing.':'Review the pages and save as a draft or publish.';
        }catch(e){info.textContent=e.message}
        finally{busy(false)}
    };
    async function buildIndex(){
        if(!current?.id||!current.published||dirty){info.textContent='Save and publish a document first.';return}
        let progress;
        do{
            info.textContent='Indexing for semantic search… '+(progress?progress.done+' / '+progress.total:'');
            progress=await api(@json(route('admin.karma.index', [], false)),{id:current.id,version:current.version});
        }while(progress.done<progress.total);
        info.textContent='Published · '+progress.done+' passages indexed';
    }
    get('[data-index]').onclick=async()=>{busy(true);try{await buildIndex()}catch(e){info.textContent='Index unavailable. Keyword search still works.'}finally{busy(false)}};
    async function change(action){
        if(action==='remove'&&!confirm('Remove this document and all its pages?'))return;
        const identity=current?.id?{id:current.id,version:current.version}:{};
        busy(true);
        try{
            const data=action==='save'?{title:title.value,pages,published:live.checked}:{};
            const rows=await api(libraryUrl,{action,...identity,...data});
            refresh(rows,action==='save'?(identity.id||rows.at(-1).id):null);
            info.textContent=action==='remove'?'Removed':live.checked?'Published':'Saved as draft';
            if(action==='save'&&live.checked){
                try{await buildIndex()}catch(e){info.textContent='Published. Keyword search available. Retry Index for search later.'}
            }
        }catch(e){info.textContent=e.message}
        finally{busy(false)}
    }
    get('[data-store]').onclick=()=>change('save');
    get('[data-delete]').onclick=()=>change('remove');
 }
})();
</script>
@endif
