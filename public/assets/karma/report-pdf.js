// Render at twice A4 screen width so the browser can shape Hindi and Latin together.
export async function downloadReport(report,logo){
    await document.fonts.ready;
    await logo.decode();
    const canvas=document.createElement('canvas');
    canvas.width=1240;canvas.height=1754;
    const ctx=canvas.getContext('2d'),images=[];
    const labels=report.columns, n=labels.length;
    const weights=n===6?[1.45,1.55,.85,.92,1,1.3]:n===5?[2.15,1,1,1,1.12]:[1.5,1,1.3];
    const widths=weights.map(w=>1100*w/weights.reduce((a,b)=>a+b,0));
    let y;
    function style(size,weight=400,color='#153941'){
        ctx.fillStyle=color;
        ctx.font=weight+' '+size+'px Arial, sans-serif';
    }
    function wrap(value,width){
        const lines=[];let line='';
        for(const word of String(value).split(/\s+/)){
            let next=line?line+' '+word:word;
            if(ctx.measureText(next).width>width&&line){lines.push(line);next=word}
            if(ctx.measureText(next).width>width){
                let part='';
                for(const ch of next){
                    if(ctx.measureText(part+ch).width>width){lines.push(part);part=''}
                    part+=ch;
                }
                next=part;
            }
            line=next;
        }
        lines.push(line);return lines;
    }
    function row(values,head=false){
        style(22,head?700:400);
        const cells=values.map((v,i)=>wrap(v,widths[i]-20));
        const height=26+30*Math.max(...cells.map(c=>c.length));
        if(!head&&y+height>1620){finish();start()}
        ctx.fillStyle=head?'#103857':'#f1f6f6';ctx.fillRect(70,y,1100,height-3);
        let x=70;
        style(22,head?700:400,head?'white':'#153941');
        cells.forEach((lines,i)=>{lines.forEach((line,j)=>ctx.fillText(line,x+10,y+33+j*30));x+=widths[i]});
        y+=height;
    }
    function start(){
        ctx.fillStyle='white';ctx.fillRect(0,0,1240,1754);
        ctx.drawImage(logo,70,56,57,99);
        style(28,700,'#0c559b');ctx.fillText('KARMAYOGA ACADEMY   /   Karma AI',155,96);
        style(24);ctx.fillText(report.period,155,140);
        style(44,700);ctx.fillText(report.title,70,225,1100);
        style(26);ctx.fillText(report.scope,70,275,1100);
        y=320;row(labels,true);
    }
    function finish(){
        style(21,400,'#456575');ctx.fillText('Private report   /   Page '+(images.length+1),70,1695);
        images.push(Uint8Array.from(atob(canvas.toDataURL('image/jpeg',.95).split(',')[1]),c=>c.charCodeAt(0)));
    }
    start();report.rows.forEach(values=>row(values));
    style(23);const notes=wrap(report.note,1080);
    if(y+60+notes.length*32>1630){finish();start()}
    style(23);notes.forEach((line,i)=>ctx.fillText(line,70,y+48+i*32));finish();

    // PDF image pages, uncompressed page instructions and byte-accurate xref offsets.
    const parts=[],offsets=[0],encoder=new TextEncoder();
    let length=0;
    function append(value){
        const bytes=typeof value==='string'?encoder.encode(value):value;
        parts.push(bytes);length+=bytes.length;
    }
    function object(id,value,stream){
        offsets[id]=length;append(id+' 0 obj\n'+value);
        if(stream){append('\nstream\n');append(stream);append('\nendstream')}
        append('\nendobj\n');
    }
    append('%PDF-1.4\n');
    object(1,'<< /Type /Catalog /Pages 2 0 R >>');
    object(2,'<< /Type /Pages /Count '+images.length+' /Kids ['+images.map((_,i)=>(3+3*i)+' 0 R').join(' ')+'] >>');
    images.forEach((image,i)=>{
        const id=3+3*i;
        const draw='q 595 0 0 842 0 0 cm /PageImage Do Q';
        object(id,'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /XObject << /PageImage '+(id+1)+' 0 R >> >> /Contents '+(id+2)+' 0 R >>');
        object(id+1,'<< /Type /XObject /Subtype /Image /Width 1240 /Height 1754 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+image.length+' >>',image);
        object(id+2,'<< /Length '+draw.length+' >>',draw);
    });
    const startXref=length;
    append('xref\n0 '+offsets.length+'\n0000000000 65535 f \n');
    offsets.slice(1).forEach(pos=>append(String(pos).padStart(10,'0')+' 00000 n \n'));
    append('trailer\n<< /Size '+offsets.length+' /Root 1 0 R >>\nstartxref\n'+startXref+'\n%%EOF\n');
    const url=URL.createObjectURL(new Blob(parts,{type:'application/pdf'}));
    const a=document.createElement('a');a.href=url;a.download='Karma-report.pdf';a.click();
    setTimeout(()=>URL.revokeObjectURL(url),5000);
}
