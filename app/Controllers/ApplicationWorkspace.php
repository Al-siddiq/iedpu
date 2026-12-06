<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\SessionVersion;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use App\Libraries\Auth\WorkspaceNavigation;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;
final class ApplicationWorkspace extends BaseController
{
 public function legacy():ResponseInterface{return redirect()->to(site_url('app'));}
 public function index():ResponseInterface{return $this->render('app');}
 public function committee():ResponseInterface{return $this->render('committee');}
 public function branch():ResponseInterface{return $this->render('branch');}
 private function render(string $surface):ResponseInterface{
 $this->response->setHeader('Cache-Control','no-store, private, max-age=0')->setHeader('Referrer-Policy','no-referrer')->setHeader('X-Content-Type-Options','nosniff')->setHeader('Content-Security-Policy',"default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
 $auth=auth('session');$user=$auth->user();if(!$user)return redirect()->to(site_url('sign-in'));
 try{
 $id=(int)$user->id;$db=db_connect();$mfa=(int)session()->get('iedpu_mfa_verified_user')===$id;
 $required=(new ScopeAuthorizer($db))->requiresPendingMfa($id)||$db->table('portal_totp_factors')->where('user_id',$id)->countAllResults()>0;
 if(!$user->active||$user->isBanned()||!(new SessionVersion($db))->isCurrent($id)||!(new VerifiedIdentifierResolver($db))->hasVerifiedIdentifier($id)||($required&&!$mfa)){
 $auth->logout();SessionVersion::clearLocal();return redirect()->to(site_url('sign-in'));
 }
 $service=new WorkspaceNavigation($db);$groups=$service->discover($id,$mfa);
 if($surface!=='app'&&!$groups[$surface])return $this->response->setStatusCode(403)->setBody('Your account does not have access to this workspace. Return to your application dashboard.');
 $title=match($surface){'committee'=>'Committee administration','branch'=>'Branch administration',default=>'My workspace'};
 $items=$surface==='app'?array_values(array_filter($service->navigation($groups),fn($i)=>!in_array($i['path'],['app','/'],true))):$groups[$surface];
 return $this->response->setBody(view('layouts/workspace_shell',['title'=>$title,'workspaceLabel'=>$title,'activePath'=>$surface,'navigation'=>$service->navigation($groups,$surface),'content'=>view('admin/application_dashboard',['title'=>$title,'items'=>$items,'surface'=>$surface])]));
 }catch(Throwable){return $this->response->setStatusCode(503)->setBody('Your workspace is temporarily unavailable. Please try again.');}
 }
}
