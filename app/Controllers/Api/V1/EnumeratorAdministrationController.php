<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\Api\ApiInput;
use App\Libraries\Api\ApiResponder;
use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\SessionVersion;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use App\Modules\Administration\EnumeratorManager;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;

final class EnumeratorAdministrationController extends BaseController
{
    private function actor(): ?int
    {
        $user=auth('session')->user();
        if (!$user||!$user->active||$user->isBanned()) return null;
        $id=(int)$user->id;$db=db_connect();
        if (!(new SessionVersion($db))->isCurrent($id)
            ||!(new VerifiedIdentifierResolver($db))->hasVerifiedIdentifier($id)
            ||(int)session()->get('iedpu_mfa_verified_user')!==$id
            ||!(new ScopeAuthorizer($db))->requiresPendingMfa($id)) return null;
        return $id;
    }

    private function run(callable $action,bool $write=false,int $status=200): ResponseInterface
    {
        $actor=$this->actor();
        if (!$actor) return ApiResponder::error($this->request,$this->response,401,'unauthenticated','Sign in and complete authenticator verification.');
        $manager=new EnumeratorManager(db_connect());
        if (!$manager->canManage($actor)) return ApiResponder::error($this->request,$this->response,403,'forbidden','Enumerator management is unavailable.');
        $data=[];
        if ($write) {
            $input=ApiInput::jsonObject($this->request,32768);
            if (!$input['ok']) return ApiResponder::error($this->request,$this->response,422,'invalid_request','Invalid request.');
            $data=$input['data'];
        }
        try {
            return ApiResponder::success($this->request,$this->response,$action($manager,$actor,$data),$status);
        } catch (DomainException $e) {
            return ApiResponder::error($this->request,$this->response,422,'enumerator_validation',$e->getMessage());
        } catch (Throwable) {
            return ApiResponder::error($this->request,$this->response,403,'enumerator_request_denied','Enumerator request could not be completed.');
        }
    }

    public function index(): ResponseInterface
    {return $this->run(fn($m,$a)=>$m->directory($a));}

    public function profile(): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['role_id'=>$m->createProfile($a,$d)],true,201);}
    public function allocate(): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['assignment_id'=>$m->allocate($a,$d)],true,201);}
    public function status(int $id): ResponseInterface
    {return $this->run(function($m,$a,$d)use($id){$m->changeStatus($a,$id,$d);return ['updated'=>true];},true);}
    public function mine(): ResponseInterface
    {
        $id=$this->actor();
        if (!$id) return ApiResponder::error($this->request,$this->response,401,'unauthenticated','Sign in and complete authenticator verification.');
        try {
            $m=new EnumeratorManager(db_connect());
            $branches=$m->myBranches($id);
            return ApiResponder::success($this->request,$this->response,['branches'=>$branches,'registration_available'=>count($branches)>0 && \App\Modules\Membership\RegistrationIntake::enabled()]);
        }catch(Throwable){return ApiResponder::error($this->request,$this->response,403,'enumerator_unavailable','Enumerator access unavailable.');}
    }
}
