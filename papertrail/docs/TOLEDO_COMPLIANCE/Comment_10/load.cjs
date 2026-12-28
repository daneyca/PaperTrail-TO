const os=require('os'),fs=require('fs'),{spawn}=require('child_process'),http=require('http')
module.exports=async (php,opts)=>{
const write=(name,data)=>fs.writeFileSync(__dirname+'/'+name,data)
write('machine.json',JSON.stringify({date:new Date(),cpu:os.cpus()[0].model,logical:os.cpus().length,ram:os.totalmem(),os:os.version(),node:process.version}))
fs.writeFileSync(opts.cwd+'/meter.php','<?php ob_start(); register_shutdown_function(function(){header("X-Peak: ".memory_get_peak_usage(true));}); require __DIR__."/public/index.php";')
const server=spawn(php,['-S','127.0.0.1:35492','meter.php'],{...opts,stdio:'ignore'})
try{
await new Promise(r=>setTimeout(r,1200))
function request(){return new Promise(resolve=>{
const start=performance.now()
const req=http.get('http://127.0.0.1:35492/login',{agent:false,headers:{Host:'localhost'}},res=>{
const socket=res.socket
let html=''
res.on('data',b=>html+=b).on('end',()=>resolve([performance.now()-start,res.statusCode===200&&html.includes('user_id')?1:0,res.statusCode,socket.bytesWritten,socket.bytesRead,+res.headers['x-peak']||0]))
})
req.setTimeout(30000,()=>req.destroy()).on('error',()=>resolve([performance.now()-start,0,0,0,0,0]))
})}
if(!(await request())[1])throw Error('login warmup')
const cpu=()=>os.cpus().reduce(([i,t],c)=>[i+c.times.idle,t+Object.values(c.times).reduce((x,y)=>x+y)], [0,0])
let cap='VUs,attempts,success,failed,seconds,success_per_second,mean_ms_all,max_ms_all\n',resource='VUs,host_cpu_percent,host_used_start_bytes,host_used_end_bytes,max_php_allocated_bytes,client_sent_bytes,client_received_bytes\n',raw='VUs,worker,trial,ms,success,status,sent,received,peak_php\n'
for(const n of [1,5,10,20]){
const [idle,total]=cpu(),mem=os.totalmem()-os.freemem(),rows=[],start=performance.now()
await Promise.all(Array.from({length:n},async(_,i)=>{for(let j=1;j<=10;j++){const a=await request();rows.push(a);raw+=[n,i+1,j,...a]+'\n'}}))
const sec=(performance.now()-start)/1000,[end,t]=cpu(),sum=k=>rows.reduce((s,a)=>s+a[k],0),max=k=>Math.max(...rows.map(a=>a[k]))
cap+=[n,rows.length,sum(1),rows.length-sum(1),sec,sum(1)/sec,sum(0)/rows.length,max(0)]+'\n'
resource+=[n,100*(1-(end-idle)/(t-total)),mem,os.totalmem()-os.freemem(),max(5),sum(3),sum(4)]+'\n'
write('Capacity_Test_Results.csv',cap);write('Resource_Utilization_Results.csv',resource);write('Requests.csv',raw)
}
console.log(cap,resource)
}finally{server.kill()}
}
