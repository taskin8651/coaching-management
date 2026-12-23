import {downloadReport} from './report-pdf.js';

const $=id=>document.getElementById(id);
const settings=$('settings'),filters=$('filters');
let busy=false,paused=false;
function node(parent,tag,text='',className=''){
    const item=document.createElement(tag);
    item.textContent=text;
    item.className=className;
    parent.append(item);
    return item;
}
function button(parent,text,fn,cls='secondary'){
    const b=node(parent,'button',text,cls);
    b.type='button';b.onclick=fn;
    return b;
}
function status(text){$('status').textContent=text}
async function run(fn){
    if(busy)return;
    busy=true;status('');
    const controls=[...document.querySelectorAll('button:not(:disabled),input:not(:disabled),select:not(:disabled)')];
    controls.forEach(el=>el.disabled=true);
    try{await fn()}catch(e){status(e.message)}
    finally{busy=false;controls.forEach(el=>el.disabled=false)}
}
async function post(name,data){
    const response=await fetch(endpoints[name],{
        method:'POST',cache:'no-store',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
        body:JSON.stringify(data)
    });
    if(!response.ok){
        const error=await response.json().catch(()=>({}));
        throw Error(response.status===429?'Please wait a minute before trying again.':
            response.status===419?'Session expired. Refresh the page.':
            response.status===503||response.status===422?error.message||'Check your choices.':
            response.status===404?'No accessible record found.':'Could not complete this request. Please refresh and retry.');
    }
    return data.format==='xlsx'?response.blob():response.json();
}
function showContent(title,category,meta,badge,note){
    $('content').hidden=false;$('intro').hidden=true;
    for(const id of ['table','questions','actions','score'])$(id).replaceChildren();
    Object.entries({title,category,meta,badge,note}).forEach(([id,value])=>$(id).textContent=value);
}
function switchMode(report){
    if(busy)return;
    $('builder').hidden=report;$('filterPanel').hidden=!report;
    $('practiceTab').setAttribute('aria-pressed',String(!report));
    $('reportTab').setAttribute('aria-pressed',String(report));
    $('intro').hidden=report;$('content').hidden=!report;
    status('');
    if(report)showContent('Choose a report','Report builder','Select dates, then preview your records.','Private','You can export a preview as an Excel workbook or PDF.');
}
$('reportTab').onclick=()=>switchMode(true);
$('practiceTab').onclick=()=>switchMode(false);
function selectType(){
    const field=$('studentField');
    if(!field)return;
    field.hidden=['practice','collection','batch'].includes($('type').value);
    filters.elements.student_id.disabled=field.hidden;
    filters.elements.student_id.required=!field.hidden;
}
$('type').onchange=selectType;selectType();
function customField(name){
    const custom=$(name).value==='other';
    $(name+'Text').required=custom;
    $(name+'Text').parentElement.hidden=!custom;
    if(!custom)$(name+'Text').value='';
}
function selectTrack(){
    customField('track');
    const subjects=tracks[$('track').value]||[];
    $('subject').replaceChildren(new Option('Choose a subject',''));
    for(const subject of subjects)$('subject').add(new Option(subject,subject));
    $('subject').add(new Option('Other subject','other'));
    if($('track').value==='other')$('subject').value='other';
    customField('subject');
}
function choose(name,value){
    $(name).value=value||'';
    if(value&&!$(name).value){
        $(name).value='other';
        $(name+'Text').value=value;
    }
    customField(name);
}
function choice(name){
    return $(name).value==='other'?$(name+'Text').value.trim():$(name).value;
}
function titleFor(p){return [p.track,p.subject,p.chapter||'Mixed topics'].filter(Boolean).join(' · ')}
$('track').onchange=()=>{selectTrack();settings.elements.chapter.value=''};
$('subject').onchange=()=>{customField('subject');settings.elements.chapter.value=''};
selectTrack();
for(const [track,subject,chapter] of [
    ['Class 8','Science','Force and pressure'],['Class 9','Mathematics','Polynomials'],
    ['Class 12','Accountancy','Partnership accounts'],['NEET UG','Biology','Photosynthesis'],
    ['JEE Main','Physics','Laws of motion'],['JEE Advanced','Mathematics','Definite integrals']
]){
    button($('examples'),track+' · '+chapter,()=>{
        fillSettings({track,subject,chapter,level:'Standard',language:settings.elements.language.value,quantity:settings.elements.quantity.value});
        settings.elements.chapter.focus();
    });
}
function list(){
    $('list').replaceChildren();
    if(!recent.length)node($('list'),'small','Your generated tests will appear here.');
    for(const p of recent.slice(0,20)){
        const b=button($('list'),titleFor(p),()=>run(async()=>{
            const data=await post('practice',{action:'read',id:p.id});
            fillSettings(data);renderPaper(data);
        }));
        node(b,'small',p.score===null?'Continue · '+p.quantity+' questions':'Reviewed · '+p.score+'/'+p.quantity);
    }
}
list();
function remember(p){
    const index=recent.findIndex(t=>t.id===p.id);
    if(index>=0)recent.splice(index,1);
    recent.unshift(p);list();
}
function fillSettings(p){
    choose('track',p.track);selectTrack();choose('subject',p.subject);
    for(const name of ['quantity','level','language'])settings.elements[name].value=p[name];
    settings.elements.chapter.value=p.chapter==='Mixed topics'?'':p.chapter;
}
async function generate(data){
    paused=false;
    showContent(titleFor(data),'Generating locally',data.level+' · '+data.language,'Practice','Keep this page open. New questions are saved in sets.');
    const bar=node($('questions'),'div','','bar'),fill=node(bar,'div');
    const count=node($('questions'),'p','Preparing questions…');
    const stop=button($('actions'),'Pause after this set',b=>{paused=true;b.target.textContent='Pausing…'});
    let paper=data.action==='more'?data:null;
    try{
        do{
            const request=paper?{action:'more',id:paper.id}:data;
            paper=await post('practice',request);
            remember(paper);
            fill.style.width=(100*paper.questions.length/paper.quantity)+'%';
            count.textContent=paper.questions.length+' / '+paper.quantity+' questions ready';

        }while(!paused&&paper.questions.length<paper.quantity);
    }finally{
        if(paper)renderPaper(paper);
        else {stop.remove();count.textContent='0 / '+data.quantity+' questions saved.';button($('actions'),'Retry generation',()=>run(()=>generate(data)),'')}
    }
}
settings.onsubmit=e=>{
    e.preventDefault();
    const data=Object.fromEntries(new FormData(settings));
    data.track=choice('track');data.subject=choice('subject');
    if(!data.track||!data.subject){status('Enter a class or exam and a subject.');return}
    run(()=>generate({action:'start',...data}));
};
function renderPaper(p){
    const submitted=Number.isInteger(p.score);
    showContent(titleFor(p),'Practice test',p.level+' · '+p.language+' · '+p.quantity+' questions',
        submitted?'Reviewed':'Draft',submitted?'AI answer key. Confirm any doubtful answers with your teacher.':'One answer per question. Your practice score will not change your official marks.');
    if(p.questions.length<p.quantity){
        $('score').textContent=p.questions.length+' / '+p.quantity+' questions saved';
        button($('actions'),'Continue generation',()=>run(()=>generate({...p,action:'more'})),'');
        return;
    }
    if(submitted)$('score').textContent=p.score+' / '+p.quantity+' correct · '+(Math.round(1000*p.score/p.quantity)/10)+'%';
    p.questions.forEach((q,i)=>{
        const group=node($('questions'),'fieldset');
        node(group,'legend',(i+1)+'. '+q.text);
        q.options.forEach((opt,j)=>{
            const label=node(group,'label','','option');
            const radio=node(label,'input');
            radio.type='radio';radio.name='question'+i;radio.value=j;
            radio.checked=submitted&&q.selected===j;radio.disabled=submitted;
            label.append(String.fromCharCode(65+j)+') '+opt);
            if(submitted&&q.correct===j){label.classList.add('good');label.append(' · Suggested answer')}
            if(submitted&&q.selected===j&&q.correct!==j){label.classList.add('bad');label.append(' · Your choice')}
        });
    });
    if(!submitted)button($('actions'),'Submit for scoring',()=>{
        const answers=p.questions.map((q,i)=>{
            const picked=document.querySelector('input[name="question'+i+'"]:checked');
            return picked?Number(picked.value):null;
        });
        if(answers.includes(null)){status('Answer every question first.');return}
        run(async()=>{
            const result=await post('practice',{action:'submit',id:p.id,answers});
            remember(result);renderPaper(result);$('title').scrollIntoView({block:'center'});
        });
    },'');
    button($('actions'),submitted?'Print reviewed test':'Print blank paper',()=>{
        const checked=[...document.querySelectorAll('input:checked')];
        if(!submitted)checked.forEach(r=>r.checked=false);
        try{window.print()}finally{checked.forEach(r=>r.checked=true)}
    });
    if(submitted)button($('actions'),'Chapter analysis',()=>{
        switchMode(true);$('type').value='practice';selectType();filters.requestSubmit();
    });
}
filters.oninput=()=>{if(!busy)switchMode(true)};
filters.onsubmit=e=>{
    e.preventDefault();
    const data=Object.fromEntries(new FormData(filters));
    run(async()=>{
        const report=await post('report',{...data,format:'preview'});
        showContent(report.title,'Karmayoga Academy',report.scope+' · '+report.period,report.rows.length+' rows',report.note);
        if(!report.rows.length){node($('table'),'p','No records for this period. Try a different date range.');return}
        const table=node($('table'),'table'),head=node(node(table,'thead'),'tr');
        report.columns.forEach(col=>node(head,'th',col));
        const tbody=node(table,'tbody');
        report.rows.forEach(values=>{
            const row=node(tbody,'tr');
            values.forEach((value,i)=>{
                const pct=report.columns[i].endsWith('%');
                const cell=node(row,'td',String(value)+(pct?'%':''));
                if(pct)node(node(cell,'div','','bar'),'div').style.width=Math.max(0,Math.min(100,value))+'%';
            });
        });
        button($('actions'),'Download Excel',()=>run(async()=>{
            const blob=await post('report',{...data,format:'xlsx'});
            const url=URL.createObjectURL(blob);
            const a=document.createElement('a');a.href=url;a.download='Karma-'+data.type+'.xlsx';a.click();
            setTimeout(()=>URL.revokeObjectURL(url),3000);
        }),'');
        button($('actions'),'Download PDF',()=>run(()=>downloadReport(report,$('logo'))));
        button($('actions'),'Print',()=>window.print());
    });
};
