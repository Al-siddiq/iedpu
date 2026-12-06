<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\Api\ApiInput;
use App\Libraries\Api\ApiResponder;
use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\SessionVersion;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use App\Modules\Administration\GeographyManager;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;

final class GeographyController extends BaseController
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
        $manager=new GeographyManager(db_connect());
        if ($write ? !$manager->canManage($actor) : !$manager->canView($actor)) return ApiResponder::error($this->request,$this->response,403,'forbidden','Organisation management is unavailable.');
        $data=[];
        if ($write) {
            $input=ApiInput::jsonObject($this->request,32768);
            if (!$input['ok']) return ApiResponder::error($this->request,$this->response,422,'invalid_request','Invalid request.');
            $data=$input['data'];
        }
        try {
            return ApiResponder::success($this->request,$this->response,$action($manager,$actor,$data),$status);
        } catch (DomainException $e) {
            return ApiResponder::error($this->request,$this->response,422,'geography_validation',$e->getMessage());
        } catch (Throwable) {
            return ApiResponder::error($this->request,$this->response,403,'geography_request_denied','Organisation request could not be completed.');
        }
    }

    public function index(): ResponseInterface
    {return $this->run(fn($m,$a)=>$m->directory($a));}

    public function create(string $kind): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['id'=>$m->save($a,$kind,$d)],true,201);}
    public function update(string $kind,int $id): ResponseInterface
    {return $this->run(fn($m,$a,$d)=>['id'=>$m->save($a,$kind,$d,$id)],true);}
    public function import(): ResponseInterface
    {
        return $this->run(function($m,$a,$d){
            if (array_diff(array_keys($d),['rows','reason']) || !is_array($d['rows']??null) || !is_string($d['reason']??null)) throw new DomainException('Invalid import.');
            return ['imported'=>$m->importStates($a,$d['rows'],$d['reason'])];
        },true,201);
    }
}
