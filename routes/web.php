<?php

return [

    'home' => [
        'view' => 'home',
        'title' => 'Home',
    ],

    // Public legislative portal
    'public/portal' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'index',
    ],
    'public/portal/members' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'members',
    ],
    'public/portal/members/profile' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'memberProfile',
    ],
    'public/portal/documents' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'documents',
    ],
    'public/portal/search' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'search',
    ],
    'public/portal/sessions' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'sessions',
    ],
    'public/portal/session-download' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'downloadSessionMaterial',
    ],
    'public/portal/sample-download' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'sampleDownload',
    ],
    'public/portal/documents/view' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'documentDetail',
    ],
    'public/portal/download-attachment' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'downloadAttachment',
    ],
    'public/portal/committees' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'committees',
    ],
    'public/portal/about' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'about',
    ],
    'public/portal/contact' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'contact',
    ],
    'public/portal/privacy' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'privacy',
    ],
    'public/portal/terms' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'terms',
    ],
    'public/portal/accessibility' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'accessibility',
    ],
    'public/portal/disclaimer' => [
        'controller' => 'Public/PublicPortalController',
        'action' => 'disclaimer',
    ],

    'login' => [
        [
            'method' => 'GET',
            'controller' => 'AuthController',
            'action' => 'showLogin',
            'middleware' => ['GuestMiddleware'],
        ],
        [
            'method' => 'POST',
            'controller' => 'AuthController',
            'action' => 'login',
            'middleware' => ['GuestMiddleware'],
        ],
    ],

    'register' => [
        [
            'method' => 'GET',
            'controller' => 'AuthController',
            'action' => 'showRegister',
            'middleware' => ['GuestMiddleware'],
        ],
        [
            'method' => 'POST',
            'controller' => 'AuthController',
            'action' => 'register',
            'middleware' => ['GuestMiddleware'],
        ],
    ],

    'logout' => [
        'method' => 'POST',
        'controller' => 'AuthController',
        'action' => 'logout',
        'middleware' => ['AuthMiddleware'],
    ],

    'dashboard' => [
        'controller' => 'AuthController',
        'action' => 'relogin',
        'middleware' => ['AuthMiddleware'],
    ],

    'master/dashboard' => [
        'controller' => 'Admin/DashboardController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/dashboard' => [
        'controller' => 'Receiving/ReceivingDashboardController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/logs' => [
        'method' => 'GET',
        'controller' => 'UserHistoryController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/dashboard' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminDashboardController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/logs' => [
        'method' => 'GET',
        'controller' => 'UserHistoryController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/dashboard' => [
        'controller' => 'Spsec/SpsecDashboardController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/logs' => [
        'method' => 'GET',
        'controller' => 'UserHistoryController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/dashboard' => [
        'controller' => 'Plenary/PlenaryDashboardController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/logs' => [
        'method' => 'GET',
        'controller' => 'UserHistoryController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/dashboard' => [
        'view' => 'committee/dashboard',
        'title' => 'Committee Dashboard',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/logs' => [
        'method' => 'GET',
        'controller' => 'UserHistoryController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'profile' => [
        [
            'method' => 'GET',
            'controller' => 'User/ProfileController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware'],
        ],
    ],

    'profile/update' => [
        'method' => 'POST',
        'controller' => 'User/ProfileController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware'],
    ],

    'test/database' => [
        'controller' => 'TestController',
        'action' => 'database',
        'title' => 'Database Test',
    ],

    'master/legislative-terms' => [
        [
            'method' => 'GET',
            'controller' => 'Master/TermController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/legislative-terms/store' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/edit' => [
        'method' => 'GET',
        'controller' => 'Master/TermController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/update' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/set-active' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'setActive',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/clone' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'clone',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/show' => [
        'method' => 'GET',
        'controller' => 'Master/TermController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/assign-legislators' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'assignLegislators',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/remove-legislator' => [
        'method' => 'POST',
        'controller' => 'Master/TermController',
        'action' => 'removeLegislator',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/export-csv' => [
        'method' => 'GET',
        'controller' => 'Master/TermController',
        'action' => 'exportCsv',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/legislative-terms/generate-name' => [
        'method' => 'GET',
        'controller' => 'Master/TermController',
        'action' => 'generateNameSuggestion',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/positions' => [
        [
            'method' => 'GET',
            'controller' => 'Master/PositionController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/positions/store' => [
        'method' => 'POST',
        'controller' => 'Master/PositionController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/positions/edit' => [
        'method' => 'GET',
        'controller' => 'Master/PositionController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/positions/update' => [
        'method' => 'POST',
        'controller' => 'Master/PositionController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/positions/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/PositionController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/positions/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/PositionController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/districts' => [
        [
            'method' => 'GET',
            'controller' => 'Master/DistrictController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/districts/store' => [
        'method' => 'POST',
        'controller' => 'Master/DistrictController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/districts/edit' => [
        'method' => 'GET',
        'controller' => 'Master/DistrictController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/districts/update' => [
        'method' => 'POST',
        'controller' => 'Master/DistrictController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/districts/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/DistrictController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/districts/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/DistrictController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/municipalities' => [
        [
            'method' => 'GET',
            'controller' => 'Master/MuniCityController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/municipalities/store' => [
        'method' => 'POST',
        'controller' => 'Master/MuniCityController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/municipalities/edit' => [
        'method' => 'GET',
        'controller' => 'Master/MuniCityController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/municipalities/update' => [
        'method' => 'POST',
        'controller' => 'Master/MuniCityController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/municipalities/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/MuniCityController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/municipalities/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/MuniCityController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/documents' => [
        [
            'method' => 'GET',
            'controller' => 'Master/DocumentRegistryController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/documents/edit' => [
        'method' => 'GET',
        'controller' => 'Master/DocumentRegistryController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/documents/update' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentRegistryController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/documents/update-related' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentRegistryController',
        'action' => 'updateRelated',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-types' => [
        [
            'method' => 'GET',
            'controller' => 'Master/DocumentTypeController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/document-types/store' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentTypeController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-types/edit' => [
        'method' => 'GET',
        'controller' => 'Master/DocumentTypeController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-types/update' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentTypeController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-types/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentTypeController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-types/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentTypeController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-statuses' => [
        [
            'method' => 'GET',
            'controller' => 'Master/DocumentStatusController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/document-statuses/store' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentStatusController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-statuses/edit' => [
        'method' => 'GET',
        'controller' => 'Master/DocumentStatusController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-statuses/update' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentStatusController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-statuses/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentStatusController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/document-statuses/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/DocumentStatusController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/source-types' => [
        [
            'method' => 'GET',
            'controller' => 'Master/SourceTypeController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/source-types/store' => [
        'method' => 'POST',
        'controller' => 'Master/SourceTypeController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/source-types/edit' => [
        'method' => 'GET',
        'controller' => 'Master/SourceTypeController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/source-types/update' => [
        'method' => 'POST',
        'controller' => 'Master/SourceTypeController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/source-types/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/SourceTypeController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/source-types/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/SourceTypeController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/external-offices' => [
        [
            'method' => 'GET',
            'controller' => 'Master/ExternalOfficeController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/external-offices/store' => [
        'method' => 'POST',
        'controller' => 'Master/ExternalOfficeController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/external-offices/edit' => [
        'method' => 'GET',
        'controller' => 'Master/ExternalOfficeController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/external-offices/update' => [
        'method' => 'POST',
        'controller' => 'Master/ExternalOfficeController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/external-offices/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/ExternalOfficeController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/external-offices/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/ExternalOfficeController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/routing-options' => [
        [
            'method' => 'GET',
            'controller' => 'Master/RoutingOptionController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/routing-options/store' => [
        'method' => 'POST',
        'controller' => 'Master/RoutingOptionController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/routing-options/edit' => [
        'method' => 'GET',
        'controller' => 'Master/RoutingOptionController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/routing-options/update' => [
        'method' => 'POST',
        'controller' => 'Master/RoutingOptionController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/routing-options/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/RoutingOptionController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/routing-options/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/RoutingOptionController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/communication-categories' => [
        [
            'method' => 'GET',
            'controller' => 'Master/CommunicationCategoryController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/communication-categories/store' => [
        'method' => 'POST',
        'controller' => 'Master/CommunicationCategoryController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/communication-categories/edit' => [
        'method' => 'GET',
        'controller' => 'Master/CommunicationCategoryController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/communication-categories/update' => [
        'method' => 'POST',
        'controller' => 'Master/CommunicationCategoryController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/communication-categories/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/CommunicationCategoryController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/communication-categories/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/CommunicationCategoryController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-offices' => [
        [
            'method' => 'GET',
            'controller' => 'Master/OpinionOfficeController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/opinion-offices/store' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionOfficeController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-offices/edit' => [
        'method' => 'GET',
        'controller' => 'Master/OpinionOfficeController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-offices/update' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionOfficeController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-offices/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionOfficeController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-offices/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionOfficeController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-statuses' => [
        [
            'method' => 'GET',
            'controller' => 'Master/OpinionStatusController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/opinion-statuses/store' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionStatusController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-statuses/edit' => [
        'method' => 'GET',
        'controller' => 'Master/OpinionStatusController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-statuses/update' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionStatusController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-statuses/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionStatusController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/opinion-statuses/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/OpinionStatusController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/hospitals' => [
        [
            'method' => 'GET',
            'controller' => 'Master/HospitalController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/hospitals/store' => [
        'method' => 'POST',
        'controller' => 'Master/HospitalController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/hospitals/edit' => [
        'method' => 'GET',
        'controller' => 'Master/HospitalController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/hospitals/update' => [
        'method' => 'POST',
        'controller' => 'Master/HospitalController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/hospitals/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/HospitalController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/hospitals/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/HospitalController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/system-logs' => [
        'method' => 'GET',
        'controller' => 'Master/SystemLogController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/system-logs/show' => [
        'method' => 'GET',
        'controller' => 'Master/SystemLogController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/system-logs/export-csv' => [
        'method' => 'GET',
        'controller' => 'Master/SystemLogController',
        'action' => 'exportCsv',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/system-logs/clear-old' => [
        'method' => 'POST',
        'controller' => 'Master/SystemLogController',
        'action' => 'clearOld',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/audit-logs' => [
        'method' => 'GET',
        'controller' => 'Master/AuditLogController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/audit-logs/show' => [
        'method' => 'GET',
        'controller' => 'Master/AuditLogController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/audit-logs/export-csv' => [
        'method' => 'GET',
        'controller' => 'Master/AuditLogController',
        'action' => 'exportCsv',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/audit-logs/clear-old' => [
        'method' => 'POST',
        'controller' => 'Master/AuditLogController',
        'action' => 'clearOld',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/sp-members' => [
        [
            'method' => 'GET',
            'controller' => 'Master/SpMemberController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/sp-members/store' => [
        'method' => 'POST',
        'controller' => 'Master/SpMemberController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/sp-members/edit' => [
        'method' => 'GET',
        'controller' => 'Master/SpMemberController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/sp-members/update' => [
        'method' => 'POST',
        'controller' => 'Master/SpMemberController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/sp-members/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/SpMemberController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/sp-members/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/SpMemberController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists' => [
        [
            'method' => 'GET',
            'controller' => 'Master/ChecklistController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/checklists/store' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/edit' => [
        'method' => 'GET',
        'controller' => 'Master/ChecklistController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/update' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/show' => [
        'method' => 'GET',
        'controller' => 'Master/ChecklistController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/assign-document-types' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistDocumentTypeController',
        'action' => 'assign',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/remove-document-type' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistDocumentTypeController',
        'action' => 'remove',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/checklists/update-required' => [
        'method' => 'POST',
        'controller' => 'Master/ChecklistDocumentTypeController',
        'action' => 'updateRequired',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/users' => [
        [
            'method' => 'GET',
            'controller' => 'Master/UserAccountController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/users/store' => [
        'method' => 'POST',
        'controller' => 'Master/UserAccountController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/users/edit' => [
        'method' => 'GET',
        'controller' => 'Master/UserAccountController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/users/update' => [
        'method' => 'POST',
        'controller' => 'Master/UserAccountController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/users/update-status' => [
        'method' => 'POST',
        'controller' => 'Master/UserAccountController',
        'action' => 'updateStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/users/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/UserAccountController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/user-roles' => [
        [
            'method' => 'GET',
            'controller' => 'Master/UserRoleController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/user-roles/store' => [
        'method' => 'POST',
        'controller' => 'Master/UserRoleController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/user-roles/edit' => [
        'method' => 'GET',
        'controller' => 'Master/UserRoleController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/user-roles/update' => [
        'method' => 'POST',
        'controller' => 'Master/UserRoleController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/user-roles/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/UserRoleController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/user-roles/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/UserRoleController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/committees' => [
        [
            'method' => 'GET',
            'controller' => 'Master/CommitteeController',
            'action' => 'index',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'master/committees/store' => [
        'method' => 'POST',
        'controller' => 'Master/CommitteeController',
        'action' => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/committees/edit' => [
        'method' => 'GET',
        'controller' => 'Master/CommitteeController',
        'action' => 'edit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/committees/update' => [
        'method' => 'POST',
        'controller' => 'Master/CommitteeController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/committees/destroy' => [
        'method' => 'POST',
        'controller' => 'Master/CommitteeController',
        'action' => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'master/committees/toggle-status' => [
        'method' => 'POST',
        'controller' => 'Master/CommitteeController',
        'action' => 'toggleStatus',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Active committees list as JSON (used by Share-to-Report modal)
    'master/committees/json' => [
        'method'     => 'GET',
        'controller' => 'Master/CommitteeController',
        'action'     => 'json',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Admin Communications Routes
    // -------------------------------------------------------------------------

    'admin/communications' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminCommunicationsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/communications/show' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminCommunicationsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/noted-documents' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminNotedDocumentsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/noted-documents/show' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminNotedDocumentsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Admin Routed Documents Routes
    // -------------------------------------------------------------------------

    'admin/routed' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminRoutedDocumentController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/routed/show' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminRoutedDocumentController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Admin Inbox Routes
    // -------------------------------------------------------------------------

    'admin/inbox' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminInboxController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/inbox/show' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminInboxController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/inbox/process' => [
        'method' => 'POST',
        'controller' => 'Admin/AdminInboxController',
        'action' => 'process',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/inbox/upload' => [
        'method' => 'POST',
        'controller' => 'Admin/AdminInboxController',
        'action' => 'upload',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Admin Archived Records Routes
    // -------------------------------------------------------------------------

    'admin/archived-records' => [
        'method'     => 'GET',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/show' => [
        'method'     => 'GET',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/validate-number' => [
        'method'     => 'GET',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'validateApprovedNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/store' => [
        'method'     => 'POST',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/update' => [
        'method'     => 'POST',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/destroy' => [
        'method'     => 'POST',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'destroy',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/upload' => [
        'method'     => 'POST',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'uploadAttachment',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/archived-records/attachment/delete' => [
        'method'     => 'POST',
        'controller' => 'Admin/ArchivedRecordsController',
        'action'     => 'deleteAttachment',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Admin Filed Documents Routes
    // -------------------------------------------------------------------------

    'admin/filed' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/file' => [
        'method'     => 'POST',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'file',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/edit' => [
        'method'     => 'POST',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'updateFiling',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/source-show' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'viewSource',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/source-attachment' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'previewSourceAttachment',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/show' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/download' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'download',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/filed/download-all' => [
        'method'     => 'GET',
        'controller' => 'Admin/AdminFiledDocumentsController',
        'action'     => 'downloadAll',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // SP Secretary Inbox Routes
    // -------------------------------------------------------------------------

    'spsec/inbox' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecInboxController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/inbox/show' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecInboxController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/inbox/process' => [
        'method'     => 'POST',
        'controller' => 'Spsec/SpsecInboxController',
        'action'     => 'process',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/inbox/upload' => [
        'method'     => 'POST',
        'controller' => 'Spsec/SpsecInboxController',
        'action'     => 'upload',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // SP Secretary Route Document Routes
    // -------------------------------------------------------------------------

    'spsec/route-document' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecRouteDocumentController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/route-document/submit' => [
        'method'     => 'POST',
        'controller' => 'Spsec/SpsecRouteDocumentController',
        'action'     => 'submit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // SP Secretary Routed Documents Routes
    // -------------------------------------------------------------------------

    'spsec/routed' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecRoutedDocumentController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/routed/show' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecRoutedDocumentController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // SP Secretary Communications Routes
    // -------------------------------------------------------------------------

    'spsec/communications' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecCommunicationsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/communications/show' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecCommunicationsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/noted-documents' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecNotedDocumentsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/noted-documents/show' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecNotedDocumentsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Committee Inbox Routes
    // -------------------------------------------------------------------------

    'committee/noted-documents' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeNotedDocumentsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/noted-documents/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeInboxController',
        'action'     => 'showNoted',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/inbox' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeInboxController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/inbox/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeInboxController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/inbox/process' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeInboxController',
        'action'     => 'process',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/inbox/upload' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeInboxController',
        'action'     => 'upload',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Committee Referred Documents Routes
    // -------------------------------------------------------------------------

    'committee/referred' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeReferredController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/referred/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeReferredController',
        'action'     => 'documentShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Endorse a referred document to opinion offices (GET = form, POST = process)
    'committee/referred/endorse' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'endorseShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'endorseStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // Submit an opinion for a specific endorsement (GET = form, POST = process)
    'committee/referred/opinion' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'opinionShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'opinionStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],


    // Resolve a cycle: Proceed to Agenda or Withdraw Document (GET = form, POST = process)
    'committee/referred/resolve' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'resolveShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'resolveStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // Issue a second endorsement for an UNFAVORABLE office (POST only)
    'committee/referred/second-endorse' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeReferredController',
        'action'     => 'secondEndorseStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Schedule an agenda after a Proceed-to-Agenda resolution (GET = form, POST = process)
    'committee/referred/agenda' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'agendaShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeReferredController',
            'action'     => 'agendaStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // -------------------------------------------------------------------------
    // Committee Hearing Routes
    // -------------------------------------------------------------------------

    // List all documents with status "On Going"
    'committee/hearing' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeHearingController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Detail page + hearing outcome form
    'committee/hearing/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeHearingController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Shared read-only history page opened from Committee Hearings.
    'committee/hearing/document-history/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'resubmissionShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Shared read-only history page opened from Admin document views.
    'admin/document-history/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'resubmissionShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Shared read-only history page opened from SP Secretary document views.
    'spsec/document-history/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'resubmissionShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Save hearing outcome
    'committee/hearing/store' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeHearingController',
        'action'     => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Committee report form (GET) + save (POST)
    'committee/hearing/report' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeHearingController',
            'action'     => 'reportShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeHearingController',
            'action'     => 'reportStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // Check committee report number availability while entering its sequence
    'committee/hearing/report-number-validation' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeHearingController',
        'action'     => 'validateReportNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Committee report detail view (from hearing workflow)
    'committee/hearing/report/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeHearingController',
        'action'     => 'reportDetail',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Share multiple approved documents to a committee report â€” dedicated page
    'committee/hearing/share-to-report' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeHearingController',
            'action'     => 'shareToReportShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeHearingController',
            'action'     => 'shareToReport',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // JSON endpoint â€” fetch existing committee reports for the share modal
    'committee/hearing/reports-json' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeHearingController',
        'action'     => 'reportsJson',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Committee Reports Routes
    // -------------------------------------------------------------------------

    // Committee Reports list page
    'committee/reports' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeReportsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Committee Report detail view (from Reports page)
    'committee/reports/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeReportsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/reports/document-show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeReportsController',
        'action'     => 'documentShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'committee/reports/attachments' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeReportsController',
        'action'     => 'manageAttachments',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Return to Plenary action
    'committee/reports/return-to-plenary' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeReportsController',
        'action'     => 'returnToPlenary',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Committee Cases Routes
    // -------------------------------------------------------------------------

    // Cases index / list page
    'committee/cases' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Case creation form (GET) + store (POST)
    'committee/cases/create' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeCasesController',
            'action'     => 'create',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeCasesController',
            'action'     => 'store',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // Case detail / timeline view
    'committee/cases/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Check docket sequence availability while entering pending case details
    'committee/cases/docket-validation' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'validateDocketSequence',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Add a timeline action to an existing case
    'committee/cases/actions/store' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'storeAction',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Complete / update the case details entered from the Cases page
    'committee/cases/details' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'detailsStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Set / update the final outcome for a case
    'committee/cases/outcome' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'outcomeStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Approved cases â€” For Report list
    'committee/cases/for-report' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'forReport',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Deferred cases list
    'committee/cases/deferred' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'deferred',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Withdrawn cases list
    'committee/cases/withdrawn' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'withdrawn',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Noted cases list
    'committee/cases/noted' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCasesController',
        'action'     => 'noted',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Create Committee Report from case (GET = form, POST = persist)
    'committee/cases/report' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeCasesController',
            'action'     => 'caseReportShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeCasesController',
            'action'     => 'caseReportStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'committee/referred/agenda/validate-number' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeReferredController',
        'action'     => 'validateAgendaNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Committee Communications Routes
    // -------------------------------------------------------------------------

    // Communications listing page
    'committee/communications' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCommunicationsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Communication creation form (GET) + store (POST)
    'committee/communications/create' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'create',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'store',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // Communication detail view
    'committee/communications/show' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCommunicationsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Schedule agenda (GET = form, POST = save)
    'committee/communications/agenda' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'agendaShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'agendaStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    'committee/communications/agenda/validate-number' => [
        'method'     => 'GET',
        'controller' => 'Committee/CommitteeCommunicationsController',
        'action'     => 'validateAgendaNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Record hearing outcome (GET = form, POST = save)
    'committee/communications/hearing' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'hearingShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'hearingStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // Create committee report (GET = form, POST = save)
    'committee/communications/report' => [
        [
            'method'     => 'GET',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'reportShow',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
        [
            'method'     => 'POST',
            'controller' => 'Committee/CommitteeCommunicationsController',
            'action'     => 'reportStore',
            'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
        ],
    ],

    // -------------------------------------------------------------------------
    // Admin Direct Receive Routes
    // -------------------------------------------------------------------------

    'admin/receive-document' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminReceiveDocumentController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/receive-document/submit' => [
        'method' => 'POST',
        'controller' => 'Admin/AdminReceiveDocumentController',
        'action' => 'submit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/receive-document/get-checklists' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminReceiveDocumentController',
        'action' => 'getChecklistsByDocumentType',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/receive-document/get-eligible-cases' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminReceiveDocumentController',
        'action' => 'getEligibleCasesForMotion',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'admin/receive-document/get-resubmission-references' => [
        'method' => 'GET',
        'controller' => 'Admin/AdminReceiveDocumentController',
        'action' => 'getResubmissionReferences',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Receiving Routes
    // -------------------------------------------------------------------------

    'receiving/receive-document' => [
        'method' => 'GET',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/receive-document/submit' => [
        'method' => 'POST',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'submit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/receive-document/get-checklists' => [
        'method' => 'GET',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'getChecklistsByDocumentType',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/receive-document/get-eligible-cases' => [
        'method' => 'GET',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'getEligibleCasesForMotion',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/receive-document/get-resubmission-references' => [
        'method' => 'GET',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'getResubmissionReferences',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/route-document' => [
        'method' => 'GET',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/route-document/submit' => [
        'method' => 'POST',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'submit',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/route-document/get-checklists' => [
        'method' => 'GET',
        'controller' => 'Receiving/RouteDocumentController',
        'action' => 'getChecklistsByDocumentType',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/routed-documents' => [
        'method' => 'GET',
        'controller' => 'Receiving/RoutedDocumentController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/routed-documents/show' => [
        'method' => 'GET',
        'controller' => 'Receiving/RoutedDocumentController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/inbox' => [
        'method' => 'GET',
        'controller' => 'Receiving/ReceivingInboxController',
        'action' => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/inbox/show' => [
        'method' => 'GET',
        'controller' => 'Receiving/ReceivingInboxController',
        'action' => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/inbox/accept' => [
        'method' => 'POST',
        'controller' => 'Receiving/ReceivingInboxController',
        'action' => 'acceptDocument',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/inbox/update' => [
        'method' => 'POST',
        'controller' => 'Receiving/ReceivingInboxController',
        'action' => 'update',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/inbox/attachment/delete' => [
        'method' => 'POST',
        'controller' => 'Receiving/ReceivingInboxController',
        'action' => 'deleteAttachment',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'receiving/inbox/attachment/upload' => [
        'method' => 'POST',
        'controller' => 'Receiving/ReceivingInboxController',
        'action' => 'uploadAttachment',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],


    // =========================================================================
    // Plenary Workflow Routes
    // =========================================================================

    // -------------------------------------------------------------------------
    // Plenary Inbox
    // -------------------------------------------------------------------------

    'plenary/inbox' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryInboxController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/inbox/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryInboxController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/inbox/proposed-number-validation' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryInboxController',
        'action'     => 'validateProposedNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/inbox/accept' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryInboxController',
        'action'     => 'accept',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/inbox/process' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryInboxController',
        'action'     => 'processPredecision',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Plenary First Reading
    // -------------------------------------------------------------------------

    'plenary/first-reading' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'firstReadingIndex',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/first-reading/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'firstReadingShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/first-reading/store' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'firstReadingStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Plenary Referred to Committee. Returned reports must be adopted before
    // an approved document proceeds to Second Reading; disapproved reports are
    // saved to the Plenary Reports archive.
    // -------------------------------------------------------------------------

    'plenary/referred-to-committee' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'referredToCommitteeIndex',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/referred-to-committee/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'referredToCommitteeShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/referred-to-committee/validate-number' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'validateCommitteeAdoptionNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/referred-to-committee/adopt-report' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'adoptCommitteeReportStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/reports' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReportsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/reports/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReportsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/reports/document-show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReportsController',
        'action'     => 'documentShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Plenary Second Reading
    // -------------------------------------------------------------------------

    'plenary/second-reading' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'secondReadingIndex',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/second-reading/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'secondReadingShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/second-reading/validate-number' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'validateSecondReadingNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/second-reading/store' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'secondReadingStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/second-reading/return-deferred' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'secondReadingReturnDeferred',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/second-reading/advance-from-committee' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'advanceFromCommittee',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Plenary Finalization (redirects to second-reading)
    // -------------------------------------------------------------------------

    'plenary/finalize/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'finalizeShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/finalize/store' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'finalizeStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // -------------------------------------------------------------------------
    // Plenary Status List (Finalized Documents)
    // -------------------------------------------------------------------------

    'plenary/status-list' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'statusList',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/status-list/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'statusListShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // Shared read-only detail page for linked documents across workflow roles.
    'plenary/resubmissions/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'resubmissionShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Communications Process Flow ï¿½ SP Secretary Comm Inbox
    // =========================================================================

    'spsec/comm-inbox' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecCommInboxController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/comm-inbox/show' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecCommInboxController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/comm-inbox/send-to-fr' => [
        'method'     => 'POST',
        'controller' => 'Spsec/SpsecCommInboxController',
        'action'     => 'sendToFirstReading',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Communications Process Flow ï¿½ SP Secretary Comm First Reading
    // =========================================================================

    'spsec/comm-first-reading' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecCommFirstReadingController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/comm-first-reading/show' => [
        'method'     => 'GET',
        'controller' => 'Spsec/SpsecCommFirstReadingController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'spsec/comm-first-reading/store' => [
        'method'     => 'POST',
        'controller' => 'Spsec/SpsecCommFirstReadingController',
        'action'     => 'store',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Communications Process Flow ï¿½ Plenary Communications
    // =========================================================================

    'plenary/communications' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryCommController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/communications/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryCommController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Petitions Page — Noted Complaints / Administrative Cases
    // =========================================================================

    'plenary/petitions' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryPetitionsController',
        'action'     => 'index',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/petitions/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryPetitionsController',
        'action'     => 'show',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Communications Process Flow ï¿½ Committee adopt report for Comm
    // =========================================================================

    'committee/reports/adopt-comm' => [
        'method'     => 'POST',
        'controller' => 'Committee/CommitteeReportsController',
        'action'     => 'adoptComm',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Communications Process Flow - Plenary Comm First Reading
    // =========================================================================

    'plenary/comm-first-reading' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'commFirstReadingIndex',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/comm-first-reading/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'commFirstReadingShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/comm-first-reading/validate-number' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'validateCommFirstReadingNumber',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/comm-first-reading/store' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'commFirstReadingStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Communications Process Flow - Plenary Adopt Committee Report for Comm
    // =========================================================================

    'plenary/referred-to-committee/adopt-comm' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'adoptCommStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    // =========================================================================
    // Complaints / Administrative Cases Process Flow - Plenary Cases First Reading
    // =========================================================================

    'plenary/cases-first-reading/show' => [
        'method'     => 'GET',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'casesFirstReadingShow',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/cases-first-reading/store' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'casesFirstReadingStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],

    'plenary/cases-first-reading/adopt-report' => [
        'method'     => 'POST',
        'controller' => 'Plenary/PlenaryReadingController',
        'action'     => 'adoptCasesReportStore',
        'middleware' => ['AuthMiddleware', 'RoleMiddleware'],
    ],
];