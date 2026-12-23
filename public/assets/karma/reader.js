export async function readStudyFile(file, progress) {
    if (!/\.(jpe?g|png|webp)$/i.test(file.name)) return readPages(file, progress, true);
    progress('Reading image text locally…');
    const {default:Tesseract}=await import('./ocr/tesseract.esm.min.js');
    const base=new URL('./ocr/',import.meta.url).href;
    const worker=await Tesseract.createWorker(['eng','hin'],1,{
        workerPath:base+'worker.min.js',langPath:base.slice(0,-1),
        corePath:base+'tesseract-core-lstm.wasm.js',workerBlobURL:false
    });
    let bitmap;
    try {
        bitmap=await createImageBitmap(file);
        const scale=Math.min(2,2400/Math.max(bitmap.width,bitmap.height));
        const canvas=document.createElement('canvas');
        canvas.width=Math.max(1,Math.round(bitmap.width*scale));
        canvas.height=Math.max(1,Math.round(bitmap.height*scale));
        const ctx=canvas.getContext('2d');
        ctx.fillStyle='white';ctx.fillRect(0,0,canvas.width,canvas.height);
        ctx.filter='grayscale(1) contrast(1.25)';
        ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);
        const {data}=await worker.recognize(canvas);
        canvas.width=canvas.height=0;
        return [data.text];
    } finally {
        bitmap?.close();
        await worker.terminate();
    }
}

export async function readPages(file, progress, ocr=false) {
    if (/\.txt$/i.test(file.name)) {
        const text = await file.text();
        if (!text.trim() || text.length > 60000) throw Error('Use a nonempty text file up to 60,000 characters.');
        return [text];
    }
    if (!/\.pdf$/i.test(file.name)) throw Error('Select a PDF or UTF-8 text file.');
    const pdf = await import('./pdf.min.js');
    pdf.GlobalWorkerOptions.workerSrc = new URL('./pdf.worker.min.js', import.meta.url).href;
    const task = pdf.getDocument({data: new Uint8Array(await file.arrayBuffer()), isEvalSupported:false, useWorkerFetch:false});
    const pages = [];
    let worker;
    try {
        const doc = await task.promise;
        if (doc.numPages > 100) throw Error('Split this file into PDFs of up to 100 pages.');
        let total = 0;
        for (let n=1; n<=doc.numPages; n++) {
            progress('Reading page '+n+' of '+doc.numPages);
            const page = await doc.getPage(n);
            const text = await page.getTextContent();
            let line='', paragraph='', lines=[];
            for (const part of text.items) {
                if (typeof part.str !== 'string') continue;
                line += part.str;
                if (!part.hasEOL) continue;
                paragraph += ' '+line.trim();
                if (!line.trim() || paragraph.length>350 || /[.!?।]$/.test(line.trim())) {
                    if (paragraph.trim()) lines.push(paragraph.trim());
                    paragraph='';
                }
                line='';
            }
            lines.push((paragraph+' '+line).trim());
            let content=lines.join('\n').trim();
            if (ocr && content.length<40) {
                progress('OCR · Page '+n+' of '+doc.numPages);
                if (!worker) {
                    const {default:Tesseract}=await import('./ocr/tesseract.esm.min.js');
                    const base=new URL('./ocr/',import.meta.url).href;
                    worker=await Tesseract.createWorker(['eng','hin'],1,{
                        workerPath:base+'worker.min.js',langPath:base.slice(0,-1),
                        corePath:base+'tesseract-core-lstm.wasm.js',workerBlobURL:false
                    });
                }
                const size=page.getViewport({scale:1});
                const viewport=page.getViewport({scale:Math.min(2.5,2200/Math.max(size.width,size.height))});
                const canvas=document.createElement('canvas');
                canvas.width=Math.ceil(viewport.width);canvas.height=Math.ceil(viewport.height);
                await page.render({canvasContext:canvas.getContext('2d'),viewport}).promise;
                const scan=await worker.recognize(canvas);
                content=scan.data.text.trim()||content;
                canvas.width=canvas.height=0;
            }
            total+=content.length;
            if (total>500000 || content.length>60000) throw Error('Too much text. Split the PDF into smaller documents.');
            pages.push(content);
            page.cleanup();
        }
        if (!pages.some(p=>p.trim())) throw Error('No readable text. Scanned pages need OCR first.');
        return pages;
    } finally {
        if(worker)await worker.terminate();
        await task.destroy();
    }
}
