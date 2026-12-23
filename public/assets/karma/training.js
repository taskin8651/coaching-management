(()=>{
'use strict';
const $=id=>document.getElementById(id);
const config=trainingConfig;
let state,lines=[],entries=[],mode='queue',selected=null,dirty=false,busy=false;
const normalize=s=>s.replace(/\s+/gu,' ').trim();
function message(text,error=false){
    $('status').textContent=text;
    $('status').classList.toggle('error',error);
    if(error)$('status').scrollIntoView({block:'nearest'});
}
async function post(url,data){
    const res=await fetch(url,{method:'POST',cache:'no-store',headers:{'Content-Type':'application/json','Accept':'application/json',
        'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(data)});
    const result=await res.json().catch(()=>null);
    if(!res.ok||!result)throw Error(res.status===419||res.status===401?'Session expired. Sign in again.':
        res.status===429?'Please wait a minute and try again.':result?.message||'Unable to connect. Please retry.');
    return result;
}
async function run(fn){
    if(busy)return;
    busy=true;
    $('entry').inert=true;
    $('saveRaw').disabled=true;
    $('raw').readOnly=true;
    $('list').inert=true;
    message('');
    try{await fn()}catch(e){
        if($('importer').open)$('fileNote').textContent=e.message;
        else message(e.message,true);
    }finally{busy=false;$('raw').readOnly=false;$('entry').inert=false;$('list').inert=false;$('saveRaw').disabled=false}
}
function parse(text){
    lines=text?text.split(/\r\n|\n|\r/):[];
    entries=[];
    lines.forEach((line,id)=>{
        if(!line.trim())return;
        const split=line.indexOf('=>');
        const [question,...aliases]=split<0?['']:line.slice(0,split).split('|').map(s=>s.trim());
        entries.push({id,question,aliases:aliases.join(' | '),answer:line.slice(split<0?0:split+2).trim()});
    });
    $('entries').textContent=entries.length;
}
const suggest=document.createElement('button');
suggest.type='button';suggest.textContent='Draft with local AI';
$('original').after(suggest);
suggest.onclick=()=>run(async()=>{
    if(!selected||mode!=='queue'||$('report').value)return;
    if($('answer').value.trim()&&!confirm('Replace your unsaved answer with a draft?'))return;
    message('Preparing a draft for review…');
    const result=await post(config.queue,{action:'draft',id:selected.id});
    $('answer').value=result.draft;
    $('confirm').checked=false;dirty=true;preview();
    message('AI draft only. Replace placeholders and verify every detail before approval.');
});
const fixedConsent=$('consent').textContent;
function fillSources(value,query=''){
    const report=$('report'),groups=new Map();
    report.replaceChildren();
    const terms=query.toLowerCase().trim().replace(/(\d+)(st|nd|rd|th)\b/g,'$1').split(/\s+/);
    const matches=s=>terms.every(word=>s.toLowerCase().includes(word));
    if(mode!=='erp'&&matches('Academy guide Fixed answer'))report.add(new Option('Academy guide · Fixed answer',''));
    for(const [key,label] of Object.entries(state.reports)){
        const group=state.groups[key]||'Personal reports';
        if(!matches(label+' '+key.replaceAll('_',' ')+' '+(group==='Admin module counts'?'admin count':'')))continue;
        if(!groups.has(group)){
            const node=document.createElement('optgroup');node.label=group;report.append(node);groups.set(group,node);
        }
        groups.get(group).append(new Option('ERP · '+label,key));
    }
    const found=[...report.options].some(o=>o.value===value);
    if(!found&&value!==null){
        const selected=new Option(value?'ERP · '+state.reports[value]:'Academy guide · Fixed answer',value);
        const group=document.createElement('optgroup');group.label='Current selection';group.append(selected);report.prepend(group);
    }
    report.value=value;
    const count=report.options.length-(found?0:1);
    $('sourceHint').textContent=count?count+(count===1?' matching source.':' matching sources.')+' Select a report below.':'No matches. Try another keyword.';
}
$('sourceSearch').oninput=()=>fillSources($('report').value,$('sourceSearch').value);
function recommendSource(){
    const button=$('recommendedSource');
    button.hidden=true;
    if(!state||$('reportLabel').hidden)return;
    const q=normalize($('question').value).toLowerCase().replace(/[?!.।]/gu,'');
    if(!q)return;
    const has=re=>re.test(q);
    const grade=q.match(/\b(1[0-2]|[1-9])(?:st|nd|rd|th)?\b/);
    const fee=has(/fees?|charges?|price|फीस|शुल्क/u);
    const rules=[
        ['branch_income',has(/branch|ब्रांच|शाखा/u)&&has(/revenue|collection|कलेक्शन/u)],
        ['highest_dues',has(/highest|sabse|top|max|most|सबसे/u)&&has(/pending|dues?|baki|outstanding|बकाया/u)],
        ['absences',has(/absent|अनुपस्थित/u)&&has(/who|list|kon|kaun|students?|कौन|छात्र/u)],
        ['teacher_load',has(/teacher|faculty|टीचर|शिक्षक/u)&&has(/classes|lectures|periods|kitni class|क्लास/u)],
        ['strength',has(/students?|bachche|bache|strength|छात्र/u)&&!!(grade||has(/batch|class|बैच/u))],
        ['new_admissions',has(/admissions?|एडमिशन/u)&&has(/count|how many|new|kitne|naye|कितने/u)],
        ['cash_flow',has(/profit|cash flow|मुनाफा/u)],
        ['installment',has(/install?ment|kist|किस्त/u)],
        ['outstanding',has(/^(?:all )?(?:pending fees?|outstanding fees?)$/)],
        ['fees',fee&&has(/my |meri|pending|due|balance|baki|मेरी|बकाया/u)],
        ['course_fees',fee&&has(/board|cbse|icse|batch|hq|branch|evening|morning/u)],
        ['grade_fee_'+grade?.[1],fee&&!!grade],
        ['course_fees',fee&&has(/course|class|tuition|फीस कितनी/u)],
        ['collection_trend',has(/collection/)&&has(/months|compare|trend/)],
        ['collection',has(/collection|कलेक्शन/u)],
        ['tomorrow',has(/tomorrow|kal|कल/u)&&has(/class|subject|timetable|क्लास/u)],
        ['next_class',has(/next class|agli class|अगली क्लास/u)],
        ['today',has(/timetable|time table|aaj.*class|today.*class|आज.*क्लास/u)],
        ['batch_attendance',has(/batch.*attendance|attendance.*batch/)],
        ['attendance_last',has(/attendance|attandance|उपस्थिति/u)&&has(/last month|pich|पिछले/u)],
        ['attendance_today',has(/attendance|attandance|उपस्थिति/u)&&has(/today|aaj|आज/u)],
        ['attendance',has(/att[ae]nd[ae]nce|हाजिरी|उपस्थिति/u)],
        ['batches',has(/\bbatch(es)?\b|बैच/u)],['courses',has(/\bcourses?\b|कोर्स/u)],
        ['subjects',has(/subjects?|विषय/u)],['branches',has(/branches|ब्रांच/u)],
        ['homework',has(/homework|assignment|होमवर्क/u)],['exam',has(/next exam|exam kab|upcoming exam/)],
        ['result',has(/my marks|result|report card|रिजल्ट/u)],['notices',has(/notice|सूचना/u)],
        ['materials',has(/notes|study materials?/)],['mentor',has(/mentor/)],['plan',has(/study plan/)]
    ];
    const count=Object.keys(state.reports).find(key=>key.startsWith('count_')&&
        ['total ','count ','how many '].some(prefix=>[key.slice(6).replaceAll('_',' '),key.slice(6).replaceAll('_',' ')+'s',key.slice(6).replaceAll('_',' ')+'es'].includes(q.slice(prefix.length))&&q.startsWith(prefix)));
    const key=state.exampleIndex.get(q)||count||rules.find(([,ok])=>ok)?.[0];
    if(!key||!state.reports[key]||key===$('report').value)return;
    button.textContent='Use suggested source · '+state.reports[key];
    button.hidden=false;
    button.onclick=()=>{
        $('sourceSearch').value='';fillSources(key);sourceChanged();
        dirty=true;$('confirm').checked=false;preview();
    };
}
function sourceChanged(){
    recommendSource();
    const live=!!$('report').value;
    suggest.hidden=live||mode!=='queue'||!selected;
    $('fixedLabel').hidden=live;
    $('answer').required=!live;
    $('erpNote').hidden=!live;
    const key=$('report').value;
    $('erpNote').textContent=state.groups[key]==='Admin analytics'?'Admin only. This report requires the corresponding ERP module permissions.':key.startsWith('count_')?'Admin only. Shows totals and available status breakdowns. Private fields stay hidden.':
        key==='course_fees'?'Include the class or batch in each phrase, e.g. “8th k fees”. To link several aliases to one class, select its Class fees report.':
        'Karma AI uses current records and checks the signed-in user’s access for each question.';
    $('consent').textContent=live?'I checked the phrases and selected the correct ERP report.':fixedConsent;
    $('question').placeholder=live?'Which subjects do I have today?':'When does the morning batch start?';
    $('aliases').placeholder=live?'aaj kaun si class hai | aaj kya padhna hai':'morning batch timing | subah ki class kab hai';
    $('publish').textContent=live?(mode==='queue'?'Approve & link':selected?'Save ERP link':'Create ERP link'):
        mode==='queue'&&selected?'Approve & publish':selected?'Save changes':'Publish entry';
    preview();
}
function preview(){
    $('bubble').textContent=$('question').value.trim()||'Your question';
    $('response').textContent=$('report').value?
        state.reports[$('report').value]+' · Live data will appear here for an authorized user.':$('answer').value.trim()||'Your verified answer will appear here.';
}
function edit(item=null,draft=null){
    selected=item;dirty=!!draft;
    const built=!!item?.builtIn;
    $('builtIn').hidden=!built;
    $('entry').hidden=built;
    if(built){
        $('editHeading').textContent=item.answer;
        $('state').textContent='Built-in';
        $('original').textContent=state.groups[item.intent]+' · Live ERP';
        $('builtInInfo').textContent='These questions already work for users with access. Custom links take priority.';
        const term=$('search').value.trim().toLowerCase();
        const phrases=term?[...item.phrases].sort((a,b)=>Number(b.toLowerCase().includes(term))-Number(a.toLowerCase().includes(term))):item.phrases;
        $('sampleQuestions').replaceChildren(...phrases.map(text=>{
            const li=document.createElement('li');li.textContent=text;
            if(term&&text.toLowerCase().includes(term))li.style.fontWeight='700';
            return li;
        }));
        $('sampleQuestions').scrollTop=0;
        for(const b of $('list').querySelectorAll('button'))b.setAttribute('aria-pressed',String(item.id===Number(b.dataset.id)));
        return;
    }
    const review=mode==='queue'&&item;
    $('reportLabel').hidden=mode!=='erp'&&!review;
    $('sourceSearch').value='';
    fillSources(item?.intent||(mode==='erp'?'today':''));
    $('editHeading').textContent=mode==='erp'?(item?'Edit ERP link':'New ERP link'):review?'Review answer':item?'Edit entry':'New guide entry';
    $('state').textContent=review?'Pending review':item?'Published':'Draft';
    $('original').style.whiteSpace='pre-wrap';
    $('original').textContent=review?'Asked '+item.count+(item.count===1?' time':' times')+' · '+item.date+'\n'+item.question:'';
    if(review){
        const tokens=q=>new Set(q.toLowerCase().match(/[\p{L}\p{M}\d]{3,}/gu)?.filter(w=>!['the','for','hai','kya','how','what','when','mera','meri','please'].includes(w))||[]);
        const own=tokens(item.question);
        const similar=state.questions.filter(x=>{
            const other=tokens(x.question), common=[...other].filter(w=>own.has(w)).length;
            return x.id!==item.id&&common>=2&&common/Math.max(own.size,other.size)>=0.6;
        }).slice(0,3);
        if(similar.length)$('original').textContent+='\n\nSimilar questions on this page\n'+similar.map(x=>'• '+x.question).join('\n');
    }
    $('question').required=!item||!!item.question;
    $('question').value=draft?.question||item?.question||'';
    $('answer').value=mode==='erp'?'':draft?.answer||item?.answer||'';
    $('aliases').value=item?.aliases||'';
    sourceChanged();
    $('remove').hidden=!item;
    $('remove').textContent=review?'Dismiss':mode==='erp'?'Remove link':'Remove entry';
    $('confirm').checked=false;
    $('preview').open=false;
    preview();
    for(const b of $('list').querySelectorAll('button'))b.setAttribute('aria-pressed',String(item?.id===Number(b.dataset.id)));
}
$('addPhrase').onclick=()=>{
    if(!selected?.builtIn||!canLeave())return;
    const intent=selected.intent;
    edit();
    fillSources(intent);sourceChanged();$('question').focus();
};
$('questionGroup').onchange=()=>render();
function erpRows(){
    const group=$('questionGroup').value;
    return [...state.mappings,...state.library].filter(x=>!group||(group==='custom'?!x.builtIn:state.groups[x.intent]===group));
}
function render(){
    const guide=mode==='guide';
    const query=$('search').value.toLowerCase().trim();
    const all=guide?entries:mode==='erp'?erpRows():state.questions;
    $('list').replaceChildren();
    const matches=all.filter(x=>[x.question,x.aliases,x.answer].join(' ').toLowerCase().includes(query));
    if(mode==='erp'){
        $('listHeading').textContent='ERP links ('+matches.length+')';
        if(!dirty&&selected&&!matches.some(x=>x.id===selected.id))edit(matches[0]||null);
        else if(selected?.builtIn)edit(selected);
    }
    if(query&&!dirty&&matches.length&&!matches.some(x=>x.id===selected?.id))edit(matches[0]);
    for(const x of matches){
        const b=document.createElement('button');
        b.dataset.id=x.id;
        b.setAttribute('aria-pressed',String(selected?.id===x.id));
        b.textContent=x.question||x.answer.slice(0,90);
        const info=document.createElement('small');
        info.textContent=mode==='erp'?'Live ERP · '+x.answer:guide?(x.question?x.answer:'Text passage'):(x.count===1?'Asked once':'Asked '+x.count+' times')+'  ·  '+x.date;
        if(x.builtIn){
            b.textContent=x.answer;
            info.textContent='Built-in · '+x.phrases.length+' questions · '+(x.phrases.find(p=>p.toLowerCase().includes(query))||x.question);
        }
        b.append(info);
        b.onclick=()=>{
            if(selected?.id!==x.id&&canLeave())edit(x);
            if(matchMedia('(max-width:820px)').matches)$('editor').scrollIntoView({block:'start'});
        };
        $('list').append(b);
    }
    if(!matches.length){
        const empty=document.createElement('p'),title=document.createElement('b');
        empty.className='empty';
        title.textContent=query?'No matches':mode==='erp'?'No ERP links yet':guide?'Start your guide':'All caught up';
        empty.append(title,query?'Try another search.':mode==='erp'?'Add a phrase and choose its report.':guide?'Add a verified answer or import a TXT file.':'New unanswered questions will appear here. You can also add a guide entry now.');
        $('list').append(empty);
    }
    $('pages').hidden=mode!=='queue'||state.pages<=1;
    $('page').textContent='Page '+state.page+' of '+state.pages;
    $('previous').disabled=state.page<=1;
    $('next').disabled=state.page>=state.pages;
}
function show(tab,id=null,draft=null){
    mode=tab;
    const guide=tab==='guide';
    history.replaceState(null,'','#'+tab);
    for(const name of ['guide','queue','erp']){
        const link=$(name+'Link');
        if(name===tab)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');
    }
    $('new').textContent=tab==='erp'?'＋ New ERP link':'＋ New entry';
    $('bulk').hidden=tab==='erp';
    $('heading').textContent=tab==='erp'?'Dynamic ERP training':guide?'Academy guide':'AI training';
    $('subtitle').textContent=tab==='erp'?'Browse '+state.exampleIndex.size+' built-in questions across '+state.library.length+' reports. Custom ERP links take priority.':guide?'Manage the verified answers Karma AI uses in chat.':'Review unanswered questions and publish verified answers to the academy guide.';
    $('listHeading').textContent=tab==='erp'?'Linked questions':guide?'Published answers':'Unanswered questions';
    $('questionGroup').hidden=tab!=='erp';
    $('questionGroup').value='';
    $('search').value='';
    $('search').placeholder=tab==='erp'?'Search phrases or reports':guide?'Search questions, phrases and answers':'Search this page';
    const items=guide?entries:mode==='erp'?erpRows():state.questions;
    edit(id==='new'?null:items.find(x=>x.id===id)||items[0]||null,draft);
    render();
}
function sync(data){
    state=data;
    state.exampleIndex=new Map();
    state.library=Object.entries(data.examples||{}).map(([intent,phrases],i)=>{
        for(const p of phrases)state.exampleIndex.set(normalize(p).toLowerCase().replace(/[?!.।]/gu,''),intent);
        return {id:-i-1,builtIn:true,intent,answer:data.reports[intent],question:phrases[0],aliases:phrases.slice(1).join(' | '),phrases};
    });
    $('questionGroup').replaceChildren(new Option('All reports and links',''),new Option('Custom links','custom'),
        ...[...new Set(Object.values(data.groups))].map(g=>new Option(g,g)));
    parse(data.guide);
    $('pending').textContent=$('badge').textContent=data.total;
    $('requests').textContent=data.requests;
    $('approved').textContent=data.approved;
}
function canLeave(){return !busy&&(!dirty||confirm('Discard unsaved changes?'))}
function load(page=1){
    run(async()=>{
        sync(await post(config.queue,{action:'list',page}));
        const draft=config.draft;
        config.draft=null;
        show(draft||location.hash==='#guide'?'guide':location.hash==='#erp'?'erp':'queue',draft?'new':null,draft);
    });
}
for(const name of ['queue','guide','erp'])$(name+'Link').onclick=e=>{
    e.preventDefault();
    if(state&&name!==mode&&canLeave()){message('');show(name)}
};
$('reload').onclick=()=>{if(canLeave())load(state?.page||1)};
$('previous').onclick=()=>{if(canLeave())load(state.page-1)};
$('next').onclick=()=>{if(canLeave())load(state.page+1)};
$('search').oninput=()=>{if(state)render()};
$('new').onclick=()=>{
    if(!state||!canLeave())return;
    message('');show(mode==='erp'?'erp':'guide','new');$('question').focus();
};
$('entry').oninput=e=>{
    if(e.target===$('sourceSearch'))return;
    if(e.target===$('report'))sourceChanged();
    if(e.target===$('question'))recommendSource();
    if(e.target!==$('confirm')){dirty=true;$('confirm').checked=false;preview()}
};
async function save(text,index){
    const data=await post(config.guide,{guide:text,version:state.version,clear:!text.trim()});
    state={...state,...data};
    parse(data.guide);
    show('guide',index);
}
$('entry').onsubmit=e=>{
    e.preventDefault();
    if(!state)return;
    run(async()=>{
        const question=normalize($('question').value);
        const aliases=$('aliases').value.split('|').map(normalize).filter(Boolean);
        const intent=$('report').value;
        if($('report').selectedOptions[0]?.parentElement.label==='Current selection')throw Error('Choose a matching answer source or clear the search.');
        const answer=intent?'':normalize($('answer').value);
        if((!intent&&!answer)||(!question&&($('question').required||aliases.length)))throw Error('Enter a question and a verified answer.');
        if(/[|=]/.test(question)||aliases.some(s=>s.includes('='))||answer.includes('=>'))throw Error('Use the alternate phrases field for synonyms. Remove any => separators.');
        const keys=[question,...aliases].join(' | ');
        if(keys.length>500||answer.length>3000)throw Error('Use up to 500 characters for questions and phrases and 3,000 for the answer.');
        if(intent){
            const action=mode==='queue'?'train':'link';
            sync(await post(config.queue,{action,intent,question:keys,id:selected?.id,page:state.page}));
            show(mode);
            message('ERP link saved. Matching questions will use current records.');
            return;
        }
        if(mode==='queue'&&selected){
            sync(await post(config.queue,{action:'approve',id:selected.id,question:keys,answer,version:state.version,page:state.page}));
            show('queue');
        }else{
            const updated=[...lines],index=selected?.id??updated.length;
            updated[index]=keys?keys+' => '+answer:answer;
            await save(updated.join('\n'),index);
        }
        message('Published. Karma AI can use this answer in new replies.');
    });
};
$('remove').onclick=()=>{
    if(!selected||!confirm(mode==='queue'?'Dismiss this question and its repeats without publishing?':mode==='erp'?'Remove this ERP link and its alternate phrases? Built-in matching still applies.':'Remove this answer from the shared guide?'))return;
    run(async()=>{
        if(mode==='erp'){
            sync(await post(config.queue,{action:'unlink',id:selected.id}));
            show('erp');message('ERP link removed.');
        }else if(mode==='queue'){
            sync(await post(config.queue,{action:'dismiss',id:selected.id,page:state.page}));
            show('queue');message('Question dismissed. No answer was published.');
        }else{
            await save(lines.filter((_,i)=>i!==selected.id).join('\n'),null);
            message('Entry removed from the guide.');
        }
    });
};
$('bulk').onclick=()=>{
    if(!state||!canLeave())return;
    $('fileNote').textContent='Only include information suitable for all signed-in users.';
    $('raw').value=state.guide;$('importer').showModal();
};
$('export').onclick=()=>{
    const a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([state.guide],{type:'text/plain;charset=utf-8'}));
    a.download='Karma-guide.txt';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),3000);
};
$('file').onchange=async()=>{
    const file=$('file').files[0];$('file').value='';
    if(!file)return;
    if(file.size>400000||!file.name.toLowerCase().endsWith('.txt')){$('fileNote').textContent='Choose a TXT file under 400 KB.';return}
    const text=[$('raw').value,await file.text()].filter(Boolean).join('\n');
    if(text.length>100000){$('fileNote').textContent='Guide limit is 100,000 characters.';return}
    $('raw').value=text;$('fileNote').textContent='File appended. Check the text before saving.';
};
$('close').onclick=()=>$('importer').close();
$('saveRaw').onclick=()=>{
    if(!confirm('Replace the shared guide with the reviewed text for all signed-in users?'))return;
    run(async()=>{await save($('raw').value,null);$('importer').close();message('Guide saved.')});
};
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
load();
})();
