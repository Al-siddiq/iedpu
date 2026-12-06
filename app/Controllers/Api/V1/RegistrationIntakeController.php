<?php
declare(strict_types=1);
namespace App\Controllers\Api\V1;
use App\Controllers\BaseController;
use App\Libraries\Api\ApiInput;
use App\Libraries\Api\ApiResponder;
use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\SessionVersion;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use App\Modules\Membership\RegistrationIntake;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;
final class RegistrationIntakeController extends BaseController {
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


 private function dispatch(bool $assisted,bool $write):ResponseInterface{
 if(!RegistrationIntake::enabled())return ApiResponder::error($this->request,$this->response,403,'disabled','Development registration is disabled.');
 $actor=$assisted?$this->actor():null;
 if($assisted&&!$actor)return ApiResponder::error($this->request,$this->response,401,'unauthenticated','Sign in and complete authenticator verification.');
 try{
 $intake=new RegistrationIntake(db_connect());
 if(!$write)return ApiResponder::success($this->request,$this->response,$intake->configuration($actor));
 if(!service('throttler')->check('registration-'.hash('sha256',$this->request->getIPAddress().':'.($actor??'self')),10,60))return ApiResponder::error($this->request,$this->response,429,'rate_limited','Please wait before submitting again.');
 $input=ApiInput::jsonObject($this->request,32768);if(!$input['ok'])return ApiResponder::error($this->request,$this->response,422,'invalid_request','Invalid submission.');
 return ApiResponder::success($this->request,$this->response,$intake->submit($actor,$input['data']),201);
 }catch(DomainException $e){return ApiResponder::error($this->request,$this->response,422,'registration_validation',$e->getMessage());}
 catch(Throwable){return ApiResponder::error($this->request,$this->response,503,'registration_unavailable','Registration could not be completed. Retry with the same submission key.');}
 }
 public function selfForm():ResponseInterface{return $this->dispatch(false,false);}
 public function selfSubmit():ResponseInterface{return $this->dispatch(false,true);}
 public function assistedForm():ResponseInterface{return $this->dispatch(true,false);}
 public function assistedSubmit():ResponseInterface{return $this->dispatch(true,true);}
}
