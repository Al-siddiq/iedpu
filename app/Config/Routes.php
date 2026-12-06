<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('sign-in', 'SignIn::index');
$routes->get('app', 'ApplicationWorkspace::index');
$routes->get('committee', 'ApplicationWorkspace::committee');
$routes->get('branch', 'ApplicationWorkspace::branch');
$routes->get('invitation/activate', 'InvitationPage::index');
$routes->get('administration/workspace', 'AdminWorkspace::index');
$routes->get('administration/invitations', 'InvitationWorkspace::index');
$routes->get('administration/branches', 'BranchAdministrationWorkspace::index');
$routes->get('administration/offices', 'OfficeAdministrationWorkspace::index');
$routes->get('administration/organisation', 'GeographyWorkspace::index');
$routes->get('administration/enumerators', 'EnumeratorAdministrationWorkspace::index');
$routes->get('enumerator/workspace', 'EnumeratorWorkspace::index');
$routes->get('administration/registration-configuration', 'RegistrationConfigurationWorkspace::index');
$routes->get('registration', 'RegistrationIntakeWorkspace::selfRegistration');
$routes->get('enumerator/register', 'RegistrationIntakeWorkspace::assisted');
$routes->get('account/security', 'AccountSecurity::index');

// Historical preview bookmarks safely enter the authenticated application.
$routes->get('preview/member', 'ApplicationWorkspace::legacy');
$routes->get('preview/branch', 'ApplicationWorkspace::legacy');
$routes->get('preview/committee', 'ApplicationWorkspace::legacy');
$routes->get('preview/technical', 'ApplicationWorkspace::legacy');

// Read-only, source-derived 2015 Constitution reader. Public preview only;
// authentication and member-only visibility are deferred to WP02 policy.
$routes->get('constitution/2015', 'Constitution::index');
$routes->get('constitution/2015/(:segment)', 'Constitution::show/$1');

// P1-WP02: All API routes are explicitly declared; auto-routing is disabled.
// Do not mount Shield's default login/register routes until P2 has configured
// authentication, invitation-only account creation, and role-scoped access.
$routes->group('api/v1', ['namespace' => 'App\\Controllers\\Api\\V1'], static function (RouteCollection $routes): void {
    $routes->get('health', 'SystemController::health');
    $routes->get('bootstrap', 'SystemController::bootstrap');

    // WP02 initial, CSRF-protected session boundary. No default Shield routes,
    // no self-registration, invitation, recovery, role or administrative CRUD.
    $routes->get('auth/csrf', 'AuthController::csrf');
    $routes->get('auth/session', 'AuthController::session');
    $routes->post('auth/login', 'AuthController::login');
    $routes->post('auth/logout', 'AuthController::logout');
    $routes->post('auth/password/change', 'PasswordController::change');
    $routes->get('auth/mfa/setup', 'MfaController::setup');
    $routes->post('auth/mfa/verify', 'MfaController::verify');
    // Approved invitation workflow: protected maker/checker/issuer and public token redemption.
    $routes->get('auth/invitations/workspace', 'InvitationController::workspaceData');
    $routes->post('auth/invitations/request', 'InvitationController::requestApproval');
    $routes->post('auth/invitations/decide', 'InvitationController::decide');
    $routes->post('auth/invitations/issue', 'InvitationController::issue');
    $routes->post('auth/invitations/local-preview', 'InvitationController::localPreview');
    $routes->post('auth/invitations/activate', 'InvitationController::activate');
    $routes->add('auth', 'UnavailableController::disabled');
    $routes->add('auth/(:any)', 'UnavailableController::disabled');

    // WP03 first increment: authenticated, MFA-verified, permission-scoped
    // READ-ONLY directories. All writes remain disabled by the fallback below.
    $routes->get('administration/directory/(:segment)', 'DirectoryController::show/$1');
    // P3-WP03-A: branch management; controller and service independently enforce MFA and branches.manage.
    $routes->get('administration/branches/data', 'BranchAdministrationController::index');
    $routes->post('administration/branches', 'BranchAdministrationController::create');
    $routes->put('administration/branches/(:num)', 'BranchAdministrationController::update/$1');
    $routes->post('administration/branches/(:num)/activate', 'BranchAdministrationController::activate/$1');
    $routes->post('administration/branches/(:num)/deactivate', 'BranchAdministrationController::deactivate/$1');
    $routes->get('administration/branches/(:num)/history', 'BranchAdministrationController::history/$1');

    // P3-WP03-A: development-only official offices and term records.
    $routes->get('administration/offices/data', 'OfficeAdministrationController::index');
    $routes->post('administration/offices', 'OfficeAdministrationController::create');
    $routes->put('administration/offices/(:num)', 'OfficeAdministrationController::update/$1');
    $routes->get('administration/offices/(:num)/terms', 'OfficeAdministrationController::terms/$1');
    $routes->post('administration/offices/terms', 'OfficeAdministrationController::appoint');
    $routes->post('administration/offices/terms/(:num)/close', 'OfficeAdministrationController::close/$1');

    // P3 geographical administration.
    $routes->get('administration/organisation/data', 'GeographyController::index');
    $routes->post('administration/organisation/import', 'GeographyController::import');
    $routes->post('administration/organisation/(:segment)', 'GeographyController::create/$1');
    $routes->put('administration/organisation/(:segment)/(:num)', 'GeographyController::update/$1/$2');

    $routes->get('administration/enumerators/data', 'EnumeratorAdministrationController::index');
    $routes->post('administration/enumerators/profiles', 'EnumeratorAdministrationController::profile');
    $routes->post('administration/enumerators/allocations', 'EnumeratorAdministrationController::allocate');
    $routes->post('administration/enumerators/allocations/(:num)/status', 'EnumeratorAdministrationController::status/$1');
    $routes->get('enumerator/assignment', 'EnumeratorAdministrationController::mine');

    $routes->get('administration/registration-configuration/data', 'RegistrationConfigurationController::index');
    $routes->post('administration/registration-configuration/(:segment)', 'RegistrationConfigurationController::create/$1');
    $routes->put('administration/registration-configuration/(:segment)/(:num)', 'RegistrationConfigurationController::update/$1/$2');
    $routes->post('administration/registration-configuration/(:segment)/(:num)/transition', 'RegistrationConfigurationController::transition/$1/$2');

    $routes->get('registration/form', 'RegistrationIntakeController::selfForm');
    $routes->post('registration/submit', 'RegistrationIntakeController::selfSubmit');
    $routes->get('enumerator/registration/form', 'RegistrationIntakeController::assistedForm');
    $routes->post('enumerator/registration/submit', 'RegistrationIntakeController::assistedSubmit');

    // P2+ functions are deliberately unavailable. No temporary public CRUD,
    // membership enrolment, administrator or developer privilege is exposed.
    foreach ([
        'registration',
        'members',
        'verification',
        'branches',
        'offices',
        'administration',
        'technical',
        'finance',
        'payments',
        'official-ids',
        'announcements',
    ] as $prefix) {
        $routes->add($prefix, 'UnavailableController::disabled');
        $routes->add($prefix . '/(:any)', 'UnavailableController::disabled');
    }

    // Unknown API paths always produce a JSON 404, never a web-page fallback.
    $routes->add('(:any)', 'UnavailableController::notFound');
});
