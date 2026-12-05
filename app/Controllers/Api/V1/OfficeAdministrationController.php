<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\Api\ApiInput;
use App\Libraries\Api\ApiResponder;
use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\SessionVersion;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use App\Modules\Administration\OfficeDirectoryManager;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;

final class OfficeAdministrationController extends BaseController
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
        $manager=new OfficeDirectoryManager(db_connect());
        if (!$manager->canManage($actor)) return ApiResponder::error($this->request,$this->response,403,'forbidden','Office management is unavailable.');
        $data=[];
        if ($write) {
            $input=ApiInput::jsonObject($this->request,8192);
            if (!$input['ok']) return ApiResponder::error($this->request,$this->response,422,'invalid_request','Invalid request.');
            $data=$input['data'];
        }
        try {
            return ApiResponder::success($this->request,$this->response,$action($manager,$actor,$data),$status);
        } catch (DomainException $e) {
            return ApiResponder::error($this->request,$this->response,422,'office_validation',$e->getMessage());
        } catch (Throwable) {
            return ApiResponder::error($this->request,$this->response,403,'office_request_denied','Office request could not be completed.');
        }
    }

    public function index(): ResponseInterface
    {return $this->run(fn($m,$a)=>$m->directory($a));}

    public function terms(int $id): ResponseInterface
    {
        $page=filter_var($this->request->getGet('page')??1,FILTER_VALIDATE_INT);
        return $this->run(fn($m,$a)=>$m->terms($a,$id,(int)$page));
    }

    public function create(): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['office_id'=>$m->saveOffice($a,$d)],true,201);}

    public function update(int $id): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['office_id'=>$m->saveOffice($a,$d,$id)],true);}

    public function appoint(): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['assignment_id'=>$m->appoint($a,$d)],true,201);}

    public function close(int $id): ResponseInterface
    {return $this->run(function($m,$a,$d) use($id){$m->closeTerm($a,$id,$d);return ['updated'=>true];},true);}
}
