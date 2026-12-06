<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\SessionVersion;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use CodeIgniter\HTTP\ResponseInterface;

final class RegistrationIntakeWorkspace extends BaseController
{
    public function assisted(): ResponseInterface
    {
        $this->response->setHeader('Cache-Control','no-store, private, max-age=0')
            ->setHeader('X-Content-Type-Options','nosniff')
            ->setHeader('Referrer-Policy','no-referrer')
            ->setHeader('Content-Security-Policy',"default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        $auth=auth('session');$user=$auth->user();
        if(!$user)return redirect()->to(site_url('sign-in'));
        $id=(int)$user->id;$db=db_connect();
        if(!$user->active||$user->isBanned()||!(new SessionVersion($db))->isCurrent($id)
            ||!(new VerifiedIdentifierResolver($db))->hasVerifiedIdentifier($id)
            ||(int)session()->get('iedpu_mfa_verified_user')!==$id
            ||!(new ScopeAuthorizer($db))->requiresPendingMfa($id)){
            return $this->response->setStatusCode(401)->setBody('Please sign in again and complete authenticator verification.');
        }
        if(!\App\Modules\Membership\RegistrationIntake::enabled()){
            return $this->response->setStatusCode(403)->setBody('Enumerator access unavailable.');
        }
        return $this->response->setBody(view('membership/registration_intake',['assisted'=>true]));
    }
 public function selfRegistration():ResponseInterface{
 if(!\App\Modules\Membership\RegistrationIntake::enabled())return $this->response->setStatusCode(403)->setBody('Development registration is disabled.');
 return $this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('Referrer-Policy','no-referrer')->setHeader('Content-Security-Policy',"default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'")->setBody(view('membership/registration_intake',['assisted'=>false]));
 }
}
