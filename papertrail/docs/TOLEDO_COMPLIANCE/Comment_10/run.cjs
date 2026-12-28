const f=require('fs'),p=require('path'),os=require('os'),{spawn,spawnSync}=require('child_process'),crypto=require('crypto')
const root=p.resolve(__dirname,'../../..'),cwd=f.mkdtempSync(p.join(os.tmpdir(),'pt10-')),php='C:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe',bin='C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin/',port=35491
console.log(cwd)
const env={SystemRoot:process.env.SystemRoot,PATH:p.dirname(php)+';'+process.env.PATH,TEMP:cwd,TMP:cwd,APP_ENV:'testing',APP_KEY:'base64:'+crypto.randomBytes(32).toString('base64'),APP_URL:'http://localhost',DB_CONNECTION:'mysql',DB_HOST:'127.0.0.1',DB_PORT:String(port),DB_DATABASE:'papertrail_testing',DB_USERNAME:'root',DB_PASSWORD:'',MAIL_MAILER:'array',QUEUE_CONNECTION:'sync',SESSION_DRIVER:'array',CACHE_DRIVER:'array',BCRYPT_ROUNDS:'4',OUT10:__dirname}
const opts={cwd,env,windowsHide:true},run=(exe,...args)=>spawnSync(exe,args,{...opts,encoding:'utf8',maxBuffer:16e6})
for(const name of ['app','bootstrap','config','database','public','resources','routes','tests','vendor','artisan','composer.json','composer.lock','phpunit.xml','tools','scripts']){
 f.cpSync(p.join(root,name),p.join(cwd,name),{recursive:true,filter:x=>!['hot','.env'].includes(p.basename(x))&&!x.includes('bootstrap\\cache\\')&&!x.includes('public\\storage')&&!x.endsWith('.sqlite')&&!f.lstatSync(x).isSymbolicLink()})
}
for(const d of ['bootstrap/cache','storage/app/public','storage/framework/cache/data','storage/framework/views','storage/framework/sessions','storage/logs'])f.mkdirSync(p.join(cwd,d),{recursive:true})
const args=['--no-defaults','--datadir='+p.join(cwd,'db'),'--mysqlx=OFF','--bind-address=127.0.0.1','--port='+port,'--secure-file-priv=NULL']
const init=run(bin+'mysqld.exe',...args,'--initialize-insecure','--console')
if(init.status)throw Error(init.stderr)
const db=spawn(bin+'mysqld.exe',args,opts)
async function main(){
try{
for(let i=0;i<40;i++){
await new Promise(r=>setTimeout(r,500))
if(db.exitCode!==null)throw Error('private db failed')
const sql=q=>run(bin+'mysql.exe','--no-defaults','-h127.0.0.1','-P'+port,'-uroot','-Nse',q)
const location=sql('SELECT HEX(@@datadir)')
if(location.status===0 && f.realpathSync.native(Buffer.from(location.stdout.trim(),'hex').toString()).toLowerCase()===f.realpathSync.native(p.join(cwd,'db')).toLowerCase()){
global.verified=true
if(sql('CREATE DATABASE papertrail_testing').status)throw Error('create')
break}
if(i===39)throw Error('identity')
}
f.writeFileSync(p.join(__dirname,'times.txt'),'')
console.log('db ready',run(php,'artisan','--version').stdout)
const test=(name,...a)=>{
let r=run(php,'-d','memory_limit=768M','vendor/bin/phpunit','--log-junit',p.join(__dirname,name+'.xml'),...a)
console.log(name,r.status,r.stdout?.slice(-350),r.stderr?.slice(-200))}
if(!process.argv.includes('quick'))test('Functional','tests/Feature')
if(f.existsSync(p.join(__dirname,'Trials.php'))){
f.copyFileSync(p.join(__dirname,'Trials.php'),p.join(cwd,'TrialsTest.php'))
test('Trials','TrialsTest.php')}
if(f.existsSync(p.join(__dirname,'load.cjs')))await require('./load.cjs')(php,opts)
}finally{if(db.exitCode===null&&global.verified)run(bin+'mysqladmin.exe','--no-defaults','-h127.0.0.1','-P'+port,'-uroot','shutdown')}}
main()
