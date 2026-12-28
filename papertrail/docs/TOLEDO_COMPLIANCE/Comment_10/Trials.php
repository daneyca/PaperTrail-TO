<?php
use App\Models\{User,Office,ProcurementDocument};
class TrialsTest extends Tests\TestCase {
 use Illuminate\Foundation\Testing\RefreshDatabase;
 public static function cases(): array {return array_map(fn($i)=>[$i],range(1,10));}
 private function measure($i,$name,$fn,$check){
 $t=hrtime(true);
 try{$r=$fn();$ms=(hrtime(true)-$t)/1e6;$ok=$check($r);$detail=is_object($r)&&method_exists($r,'getStatusCode')?$r->getStatusCode():($r instanceof Illuminate\Testing\TestResponse?$r->status():'model');}
 catch(Throwable $e){$ms=(hrtime(true)-$t)/1e6;$ok=false;$detail=get_class($e);}
 file_put_contents(getenv('OUT10').'/times.txt',"$name,$i,$ms,".intval($ok).",$detail\n",FILE_APPEND);
 $this->errors+=!$ok;
 }
 private $errors=0;
 /** @dataProvider cases */
 public function test_requests($i){
 $admin=User::factory()->create(['user_id'=>'TRACK-ADMIN','role'=>User::ROLE_ADMIN,'status'=>User::STATUS_ACTIVE,'password'=>bcrypt('password'),'must_change_password'=>false]);
 $this->withSession(['login_captcha_hash'=>bcrypt('ABC234')]);
 $this->measure($i,'Login',fn()=>$this->post('/login',['role'=>$admin->role,'user_id'=>$admin->user_id,'password'=>'password','security_code'=>'ABC234']),fn($r)=>$r->isRedirect()&&auth()->id()===$admin->id);
 $this->actingAs($admin);
 $this->measure($i,'Users report',fn()=>$this->get('/admin/reports/users'),fn($r)=>$r->status()===200);
 $o=Office::create(['code'=>'TRACK-A','name'=>'Tracking Office A','type'=>Office::TYPE_END_USER,'status'=>Office::STATUS_ACTIVE]);
 $u=User::factory()->create(['user_id'=>'TRACK-OWNER','role'=>User::ROLE_HEAD_OFFICE,'office_id'=>$o->id,'status'=>User::STATUS_ACTIVE,'must_change_password'=>false]);
 $this->actingAs($u);
 $this->measure($i,'Dashboard',fn()=>$this->get('/head-office/dashboard'),fn($r)=>$r->status()===200);
 $doc=null;
 $this->measure($i,'PR model insert',function()use(&$doc,$o,$u){return $doc=ProcurementDocument::create(['tracking_number'=>'VISIBLE-PR','document_reference_number'=>'VISIBLE-PR','title'=>'VISIBLE-PR','document_type'=>'PR','fiscal_year'=>2026,'status'=>ProcurementDocument::STATUS_PR_DRAFT,'stage'=>'PR Preparation','prepared_by_user_id'=>$u->id,'submitting_office_id'=>$o->id]);},fn($r)=>$r->exists);
 $this->measure($i,'Tracking list',fn()=>$this->get(route('status-tracking.index')),fn($r)=>$r->status()===200&&str_contains($r->getContent(),'VISIBLE-PR'));
 $this->measure($i,'PR movement detail',fn()=>$this->get(route('status-tracking.show',['procurement_document',$doc])),fn($r)=>$r->status()===200&&str_contains($r->getContent(),'PR Progress'));
 $source=new Tests\Feature\AbstractSubmissionTest('test_successful_submission_saves_names_and_routes_to_every_selected_bac_account');
 [$staff,$rfq,$committee]=(new ReflectionMethod($source,'source'))->invoke($source);
 $payload=(new ReflectionMethod($source,'payload'))->invoke($source,$rfq,$committee);
 $this->actingAs($staff);
 $this->measure($i,'Abstract submission and routing',fn()=>$this->post(route('head-office.abstracts.store'),$payload),fn($r)=>$r->isRedirect()&&App\Models\AbstractQuotation::where('status',App\Models\AbstractQuotation::STATUS_SUBMITTED)->exists()&&App\Models\SignatureRequest::where('document_type','abstract')->count()===5);
 $this->assertSame(0,$this->errors);
 }
}
