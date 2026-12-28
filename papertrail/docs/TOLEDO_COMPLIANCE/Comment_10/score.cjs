const fs=require('fs')
const rows=JSON.parse(fs.readFileSync(process.argv[2],'utf8'))
const seen=new Set(),groups={}
for(const {id,task,reviewer,expected,actual} of rows){
 if(!['classification','metadata','completeness','routing'].includes(task)||![id,reviewer,expected,actual].every(x=>typeof x==='string'&&x.trim())||seen.has(task+':'+id))throw Error('Missing fields or duplicate task/document')
 seen.add(task+':'+id)
 const g=groups[task]??={correct:0,incorrect:0}
 g[expected.trim()===actual.trim()?'correct':'incorrect']++
}
if(!seen.size)throw Error('No reviewed labels')
for(const [k,g] of Object.entries(groups))console.log(k,g,100*g.correct/(g.correct+g.incorrect),'%')
