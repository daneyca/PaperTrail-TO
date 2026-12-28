// Run from the Laravel project root with Node.js 22.
import {readFileSync, writeFileSync} from 'node:fs';
const folder='storage/app/private/ocr-evaluation/pilot-fabricated-50/';
const fields={
    document_number:/PR No\.?\s+(\S+)/i,
    document_date:/\bDate\s+(\S+)/i,
    office:/Requesting Office:\s*(.+?)\s+Fiscal Year:/i,
    fiscal_year:/Fiscal Year:\s*(\d{4})/i,
    total_amount:/Total Amount:\s*(PHP\s+[\d,.]+)/i,
    purpose_or_title:/Purpose:\s*([^\r\n]+)/i
};
const normalize=text=>text.trim().replace(/\s+/g,' ');
const rows=['id,'+Object.keys(fields).join(',')+',edits,characters'];
function distance(a,b){
    const v=Array.from({length:b.length+1},(_,i)=>i);
    for(let i=0;i<a.length;i++){
        let prev=v[0];v[0]=i+1;
        for(let j=1;j<v.length;j++){
            const old=v[j];
            v[j]=Math.min(v[j]+1,v[j-1]+1,prev+Number(a[i]!==b[j-1]));
            prev=old;
        }
    }
    return v[b.length];
}
let hits=0,edits=0,chars=0;
for(let i=1;i<=50;i++){
    const id='PR'+String(i).padStart(3,'0');
    const read=(dir,ext='txt')=>readFileSync(folder+dir+'/'+id+'.'+ext,'utf8');
    const raw=read('outputs'),expected=JSON.parse(read('expected','json'));
    const reference=[...normalize(read('references'))];
    const n=distance(reference,[...normalize(raw)]);
    edits+=n;chars+=reference.length;
    const row=Object.keys(fields).map(key=>{
        const hit=Number(normalize(raw.match(fields[key])?.[1]||'')===normalize(expected[key]));
        hits+=hit;
        return hit;
    });
    rows.push([id,...row,n,reference.length].join(','));
}
console.log({hits,edits,chars,accuracy:100*(1-edits/chars)});
writeFileSync('docs/SUMACOT_APPENDIX_P_EVIDENCE/Suggestion_06/Field_results.csv',rows.join('\n')+'\n');
