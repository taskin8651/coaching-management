<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/webp" href="{{ asset('assets/karma/karmayoga-logo.webp') }}">
<title>Tests &amp; reports · Karma AI</title>
<style>
*{box-sizing:border-box}
:root{font:15px/1.55 system-ui,sans-serif;color:#153941;background:#f2f6f5;--green:#11665d;--line:#dbe6e3}
body,h1,h2,h3,p{margin:0}
header{background:#103842;color:white}
nav,main{max-width:1170px;margin:auto;padding:0 26px}
nav,.row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
nav{min-height:68px;justify-content:space-between}
nav a{color:#fff;text-decoration:none;font-size:.91rem}
nav strong{display:flex;align-items:center;gap:11px;font-size:1.18rem}#logo{background:white;border-radius:7px;object-fit:contain;height:50px;width:36px;padding:3px}header{background:#103857}
main{padding-block:32px}
h1{font-size:clamp(26px,4vw,36px);letter-spacing:-.045em;line-height:1.16}
h2{font-size:1.3rem;letter-spacing:-.025em}
h3{font-size:1rem}
.muted,small{color:#567075}small{display:block}
.top{justify-content:space-between;margin:0 0 25px}
.tabs{background:#e2ebe9;border-radius:13px;padding:5px;display:flex}
button,input,select{font:inherit}
button{background:var(--green);color:white;border:0;border-radius:9px;padding:10px 16px;font-weight:620;cursor:pointer}
button:hover{filter:brightness(.94)}
button:disabled{cursor:wait;opacity:.65}
button:focus-visible,input:focus-visible,select:focus-visible,a:focus-visible{outline:3px solid #dc9d31;outline-offset:3px}
.tabs button{background:transparent;color:#34585e;padding:9px 15px}
.tabs [aria-pressed=true]{background:white;box-shadow:0 2px 5px #173b4312;color:#104b47}
.secondary{background:#e3f0eb;color:#145951}
.grid{display:grid;grid-template-columns:minmax(264px,320px) minmax(0,1fr);align-items:start;gap:20px}
aside,.panel{background:white;border:1px solid var(--line);border-radius:19px;padding:23px;box-shadow:0 4px 15px #183f4205}
.panel{padding:clamp(18px,3vw,32px);min-height:370px}
label{display:block;font-weight:600;font-size:.88rem;margin:15px 0}
input:not([type=radio]),select{color:#143641;display:block;width:100%;border:1px solid #cddcd9;border-radius:8px;padding:10px;margin-top:5px;background:white;font-weight:400;font-size:.97rem}
form button{width:100%}
form small{margin-top:10px}
aside h3{border-top:1px solid var(--line);margin:22px 0 10px;padding-top:18px}
#list{max-height:290px;overflow:auto}
#list button{display:block;text-align:left;width:100%;background:none;color:#183c42;padding:10px 6px;border-bottom:1px solid var(--line);overflow-wrap:anywhere;font-size:.92rem}
#list button:hover{background:#edf6f2}
#list small{font-weight:400}
.eyebrow{font-size:11px;letter-spacing:.13em;text-transform:uppercase;font-weight:750;color:#176b60;margin-bottom:8px}
#intro{display:grid;gap:22px}
#intro h2{font-size:clamp(23px,3vw,31px);max-width:530px;line-height:1.22;margin:0 0 10px}
.example{background:#eff7f4;border-radius:14px;padding:20px}
.tag{display:inline-block;background:#fff1d7;color:#855809;border-radius:20px;font-size:12px;padding:5px 10px;font-weight:650}
#status:not(:empty){background:#fff1d7;color:#714a0a;margin:0 0 14px;border-radius:9px;padding:12px}
#status:empty,[hidden]{display:none!important}
.bar{height:7px;background:#e4edea;border-radius:8px;overflow:hidden;min-width:68px}
.bar div{height:100%;background:#1a8376}
#paperHead{justify-content:space-between;margin-bottom:14px}
#title{overflow-wrap:anywhere}
fieldset{border:0;border-top:1px solid var(--line);margin:22px 0;padding:14px 0 0;min-width:0;break-inside:avoid}
legend{padding:0 10px 0 0;font-weight:650;overflow-wrap:anywhere}
.option{font-weight:450;font-size:.96rem;background:#f5f8f7;border:1px solid transparent;padding:11px 14px;border-radius:9px;margin:7px 0;cursor:pointer;overflow-wrap:anywhere}
.option:has(:checked){border-color:#297a70;background:#eaf6f0}
.option.good{border-color:#56a985;background:#e7f6ed}.option.bad{border-color:#da8072;background:#fff2ee}
input[type=radio]{accent-color:#11665d;margin-right:12px}
.score{font-weight:700;font-size:1.3rem;color:var(--green);margin:10px 0}
#note{margin:14px 0;color:#30585b;padding:14px;background:#eff7f4;border-radius:10px;overflow-wrap:anywhere}
#table{overflow:auto;margin:22px 0}table{width:100%;border-collapse:collapse;text-align:left;font-size:.93rem}
th,td{padding:11px 9px;border-bottom:1px solid var(--line);overflow-wrap:anywhere}
th{background:#ecf3f1;font-size:.85rem}td:not(:first-child){font-variant-numeric:tabular-nums}
#actions{margin-top:20px}
@@media(max-width:760px){nav,main{padding-inline:14px}.grid{grid-template-columns:1fr}main{padding-block:20px}aside{padding:17px}.tabs{width:100%}.tabs button{flex:1;padding-inline:5px}.top{gap:17px}#list{max-height:140px}}
@@media print{header,.top,aside,#actions,#status,button,#intro,.no-print{display:none!important}body,:root{background:white}.grid{display:block}.panel,main{padding:0;border:0;box-shadow:none}fieldset,tr{break-inside:avoid}#table{overflow:visible}.option{padding:4px;margin:3px}input[type=radio]{display:none}}
</style>
</head>
<body>
<header><nav><strong><img id="logo" alt="" src="{{ asset('assets/karma/karmayoga-logo.webp') }}">Karma AI</strong><a href="{{ route('admin.karma.chat') }}">← Back to chat</a></nav></header>
<main>
<div class="top row"><h1>Tests &amp; reports</h1><div class="tabs"><button id="practiceTab" aria-pressed="true">Practice test</button><button id="reportTab" aria-pressed="false">Report builder</button></div></div>
<div class="grid">
<aside>
<div id="builder">
<h2>AI test generator</h2>
<form id="settings">
<label>Class or exam<select required id="track">
<option value="">Choose class or exam</option>
@foreach(array_keys($tracks) as $track)<option>{{ $track }}</option>@endforeach
<option value="other">Other class or exam</option>
</select></label>
<label hidden id="customTrack">Class or exam name<input id="trackText" maxlength="80" placeholder="e.g. CUET"></label>
<label>Subject<select required id="subject"><option value="">Choose a class first</option></select></label>
<label hidden id="customSubject">Subject name<input id="subjectText" maxlength="80" placeholder="Enter any subject"></label>
<label>Chapter or topic (optional)<input name="chapter" maxlength="120" placeholder="Leave blank for mixed topics"></label>
<label>Difficulty<select name="level"><option>Foundation</option><option selected>Standard</option><option>Advanced</option></select></label>
<label>Language<select name="language"><option>English</option><option>Hindi</option><option>Hinglish</option></select></label>
<label>Questions<input type="number" name="quantity" min="1" max="50" required value="5"></label>
<button>Generate AI test</button><small>1–50 questions, generated locally in sets of up to five. Class 1 arithmetic uses locally checked exercises if AI suggestions repeat or are unavailable.</small>
</form>
<h3>Recent tests</h3>
<div id="list"></div>
</div>
<div id="filterPanel" hidden>
<h2>Report settings</h2>
<form id="filters">
<label>Report<select name="type" id="type">@foreach($types as $key=>$title)<option value="{{ $key }}">{{ $title }}</option>@endforeach</select></label>
@if($children->isNotEmpty())
<label id="studentField">Student<select name="student_id">@foreach($children as $child)<option value="{{ $child->id }}" @selected((int)request('student_id')===$child->id)>{{ $child->user?->name }} (#{{ $child->id }})</option>@endforeach</select></label>
@elseif(auth()->user()->is_admin)
<label id="studentField">Student ID<input type="number" min="1" name="student_id" placeholder="ERP student ID"></label>
@endif
<label>From<input type="date" required name="from" value="{{ today('Asia/Kolkata')->subMonthsNoOverflow(5)->startOfMonth()->toDateString() }}"></label>
<label>Through<input type="date" required name="to" value="{{ today('Asia/Kolkata')->toDateString() }}"></label>
<button>Preview report</button>
<small>Choose up to one year. Only records available to your account are included.</small>
</form>
</div>
</aside>
<section class="panel">
<div id="status" role="status"></div>
<div id="intro">
<div><div class="eyebrow">Chapter practice</div><h2>What would you like to practise?</h2><p class="muted">Choose a class or exam and a subject. Add a chapter for focused practice or leave it blank for mixed questions. Answer the questions, then review your score and the suggested key.</p></div>
<div class="example"><div class="eyebrow">Try a starting point</div><div id="examples" class="row"></div></div>
<p class="muted">AI questions and answer keys may contain mistakes. Have a teacher review them before classroom use. Scores stay separate from official exam results.</p>
</div>
<div id="content" hidden>
<div class="row" id="paperHead"><div class="eyebrow" id="category"></div><span class="tag" id="badge"></span></div>
<h2 id="title"></h2><p id="meta" class="muted"></p>
<div id="score" class="score"></div><div id="note"></div>
<div id="table"></div><div id="questions"></div>
<div id="actions" class="row"></div>
</div>
</section>
</div>
</main>
<script>
const endpoints={practice:@json(route('admin.karma.practice',[],false)),report:@json(route('admin.karma.report',[],false))};
const tracks=@json($tracks);
const recent=@json($recent);
const token=@json(csrf_token());
</script>
<script type="module" src="{{ asset('assets/karma/study.js') . '?v=4' }}"></script>
</body></html>
