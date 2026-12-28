const fs=require('fs'),p=require('path'),{spawnSync}=require('child_process')
const cwd=fs.realpathSync(process.argv[2])
if(!p.basename(cwd).startsWith('pt10-')||fs.existsSync(cwd+'/.env'))throw Error('Use disposable copy')
const env={SystemRoot:process.env.SystemRoot,TEMP:cwd,TMP:cwd,APP_ENV:'testing',APP_KEY:'base64:'+require('crypto').randomBytes(32).toString('base64'),DB_CONNECTION:'sqlite',DB_DATABASE:':memory:',DB_PORT:'1',DB_HOST:'127.0.0.1',MAIL_MAILER:'array',CACHE_DRIVER:'array',SESSION_DRIVER:'array'}
const result=spawnSync('C:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe',['-d','extension=pdo_sqlite','vendor/bin/phpunit','--filter','SvpTransitionEvidenceTest|SvpTimelineReviewTest|AbstractPriceComparisonTest','--log-junit',__dirname+'/SQLite.xml','tests/Feature'],{cwd,env,encoding:'utf8'})
console.log(result.stdout?.slice(-500),result.stderr?.slice(-200))
