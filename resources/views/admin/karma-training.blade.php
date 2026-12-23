<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>AI training · Karmayoga Academy</title>
<link rel="icon" href="{{ asset('assets/karma/karmayoga-logo.webp') }}">
<link rel="stylesheet" href="{{ asset('assets/karma/training.css') . '?v=erp2' }}">
</head>
<body>
<header><div class="wrap bar">
<strong><img src="{{ asset('assets/karma/karmayoga-logo.webp') }}" alt=""> Karma AI</strong>
<nav aria-label="Training workspace"><a href="#queue" id="queueLink">Review queue <span id="badge">0</span></a><a href="#guide" id="guideLink">Academy guide</a><a href="#erp" id="erpLink">Dynamic ERP</a></nav>
<a class="back" href="{{ route('admin.karma.chat') }}">← Back to chat</a>
</div></header>
<main class="wrap">
<div class="row lead">
<div><div class="eyebrow">Karmayoga Academy &nbsp; / &nbsp; Admin</div>
<h1 id="heading">AI training</h1><p id="subtitle">Review unanswered questions and publish verified answers to the academy guide.</p></div>
<div class="buttons"><button id="bulk" class="quiet">Import &amp; export</button><button id="new">＋ New entry</button></div>
</div>
<div class="stats">
<section><span class="icon"><svg viewBox="0 0 24 24"><path d="M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-6 4zM8 9h8M8 13h4"/></svg></span><div>Needs review<b id="pending">–</b></div></section>
<section><span class="icon"><svg viewBox="0 0 24 24"><path d="M3 19v-5m6 5V9m6 10V4m6 15V8"/></svg></span><div>Times asked<b id="requests">–</b></div></section>
<section><span class="icon"><svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-9-9 9 9 0 0 1 9 9M8 12l3 3 5-6"/></svg></span><div>Approved topics<b id="approved">–</b></div></section>
<section><span class="icon"><svg viewBox="0 0 24 24"><path d="M12 6Q7 3 2 5v15q5-2 10 1 5-3 10-1V5q-5-2-10 1v15"/></svg></span><div>Guide entries<b id="entries">–</b></div></section>
</div>
<div id="status" role="status"></div>
<div class="workspace">
<section class="panel browse">
<div class="row"><h2 id="listHeading">Unanswered questions</h2><button class="plain" id="reload">↻ Refresh</button></div>
<input type="search" id="search" placeholder="Search this page" aria-label="Search questions">
<select id="questionGroup" aria-label="Filter ERP questions" hidden></select>
<div id="list"></div>
<div class="row pager" id="pages"><button class="quiet" id="previous">←</button><span id="page"></span><button class="quiet" id="next">→</button></div>
</section>
<section class="panel editor" id="editor">
<div class="row"><h2 id="editHeading">Review answer</h2><span class="pill" id="state">Draft</span></div>
<div id="original"></div>
<section id="builtIn" hidden>
    <p id="builtInInfo"></p>
    <ul id="sampleQuestions" style="max-height:40vh;overflow:auto;line-height:1.8;padding-left:1.4rem"></ul>
    <button class="quiet" type="button" id="addPhrase">＋ Add a phrase for this report</button>
</section>
<form id="entry">
<div id="reportLabel" hidden>
<label for="sourceSearch">Find an answer source</label>
<input type="search" id="sourceSearch" placeholder="Search fees, courses, batches, attendance…" autocomplete="off">
<label for="report">Answer source</label>
<select id="report"></select>
<small id="sourceHint" role="status"></small>
<button type="button" class="quiet" id="recommendedSource" hidden></button>
</div>
<p id="erpNote" hidden>Use a general phrase without names or IDs. Karma AI checks the signed-in user’s permissions and retrieves current records for each question.</p>
<label id="qLabel">Question<input id="question" maxlength="500" placeholder="When does the morning batch start?" required></label>
<label id="aliasLabel">Alternate phrases <span>Optional · separate with |</span><input id="aliases" maxlength="500" placeholder="morning batch timing | subah ki class kab hai"></label>
<label id="fixedLabel">Verified answer<textarea id="answer" rows="4" required maxlength="3000" placeholder="Write a clear answer using information confirmed by the academy."></textarea></label>
<details id="preview"><summary>Chat preview</summary><div id="bubble"></div><b>Karma AI</b><p id="response"></p></details>
<label class="check"><input type="checkbox" id="confirm" required><span id="consent">I checked the facts and removed private details. This answer can be shared with all signed-in users.</span></label>
<div class="row actions"><button type="button" class="plain danger" id="remove">Dismiss</button><button type="submit" id="publish">Approve &amp; publish</button></div>
</form>
</section>
</div>
<footer>Published answers are available in chat immediately. The queue includes new unanswered questions from retained chats. It excludes ERP reports and connection errors.</footer>
</main>
<dialog id="importer"><div class="row"><h2>Guide files</h2><button id="close" class="plain">Close</button></div>
<p>Download a backup or append a TXT file. Use one entry per line.</p>
<code>question | alternate phrase =&gt; verified answer</code>
<div class="buttons"><button id="export" class="quiet">Download TXT</button><label class="pick">Append TXT<input type="file" accept=".txt,text/plain" id="file"></label></div>
<label>Review the full guide<textarea rows="10" maxlength="100000" id="raw"></textarea></label>
<p id="fileNote" role="status"></p><button id="saveRaw">Save guide</button></dialog>
<script>
const trainingConfig={queue:@json(route('admin.karma.queue',[],false)),guide:@json(route('admin.karma.guide',[],false)),draft:@json($draft)};
</script>
<script src="{{ asset('assets/karma/training.js') . '?v=questions3' }}"></script>
</body></html>
