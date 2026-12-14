<?php

use AchyutN\FilamentLogViewer\FilamentLogViewer;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\LabelSpecifications\LabelSpecificationResource;
use App\Filament\Admin\Resources\Studydesigns\StudydesignResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Widgets\ActiveUsersChart;
use App\Filament\Admin\Widgets\ProjectsChart;
use App\Filament\Admin\Widgets\StatsOverview;
use App\Filament\App\Pages\Calendar;
use App\Filament\App\Resources\Projects\ProjectResource;
use App\Filament\App\Resources\Studies\Resources\Assays\AssayResource;
use App\Filament\App\Resources\Studies\StudyResource;
use App\Filament\App\Resources\Teams\Resources\AssayDefinitions\AssayDefinitionResource;
use App\Filament\App\Resources\Teams\Resources\Programmes\ProgrammeResource;
use App\Filament\App\Resources\Teams\Resources\Protocols\ProtocolResource;
use App\Filament\App\Resources\Teams\TeamResource;
use App\Filament\App\Widgets\EventsDue;
use App\Filament\App\Widgets\EventsOverdue;
use App\Filament\Cryostore\Resources\PhysicalUnits\PhysicalUnitResource;
use App\Filament\Cryostore\Resources\UnitDefinitions\UnitDefinitionResource;
use App\Filament\Project\Resources\Projects\Resources\Arms\ArmResource;
use App\Filament\Project\Resources\Projects\Resources\Labware\LabwareResource;
use App\Filament\Project\Resources\Projects\Resources\Sites\SiteResource;
use App\Filament\Project\Resources\Projects\Resources\Specimentypes\SpecimentypeResource;
use App\Models\ProjectMember;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource;
use Filament\Pages\Dashboard;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;

return [

    /*
    |--------------------------------------------------------------------------
    | Shield Resource
    |--------------------------------------------------------------------------
    |
    | Here you may configure the built-in role management resource. You can
    | customize the URL, choose whether to show model paths, group it under
    | a cluster, and decide which permission tabs to display.
    |
    */

    'shield_resource' => [
        'slug' => 'shield/roles',
        'show_model_path' => true,
        'cluster' => null,
        'tabs' => [
            'pages' => true,
            'widgets' => true,
            'resources' => true,
            'custom_permissions' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenancy
    |--------------------------------------------------------------------------
    |
    | When your application supports teams, Shield will automatically detect
    | and configure the tenant model during setup. This enables tenant-scoped
    | roles and permissions throughout your application.
    |
    */

    'tenant_model' => 'App\Models\Project',

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | This value contains the class name of your user model. This model will
    | be used for role assignments and must implement the HasRoles trait
    | provided by the Spatie\Permission package.
    |
    */

    'auth_provider_model' => 'App\\Models\\User',

    /*
    |--------------------------------------------------------------------------
    | Super Admin
    |--------------------------------------------------------------------------
    |
    | Here you may define a super admin that has unrestricted access to your
    | application. You can choose to implement this via Laravel's gate system
    | or as a traditional role with all permissions explicitly assigned.
    |
    */

    'super_admin' => [
        'enabled' => false,
        'name' => 'super_admin',
        'define_via_gate' => true,
        'intercept_gate' => 'before',
    ],

    /*
    |--------------------------------------------------------------------------
    | Panel User
    |--------------------------------------------------------------------------
    |
    | When enabled, Shield will create a basic panel user role that can be
    | assigned to users who should have access to your Filament panels but
    | don't need any specific permissions beyond basic authentication.
    |
    */

    'panel_user' => [
        'enabled' => true,
        'name' => 'panel_user',
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Builder
    |--------------------------------------------------------------------------
    |
    | You can customize how permission keys are generated to match your
    | preferred naming convention and organizational standards. Shield uses
    | these settings when creating permission names from your resources.
    |
    | Supported formats: snake, kebab, pascal, camel, upper_snake, lower_snake
    |
    */

    'permissions' => [
        'separator' => ':',
        'case' => 'pascal',
        'generate' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | Shield can automatically generate Laravel policies for your resources.
    | When merge is enabled, the methods below will be combined with any
    | resource-specific methods you define in the resources section.
    |
    */

    'policies' => [
        'path' => app_path('Policies'),
        'merge' => true,
        'generate' => true,
        'methods' => [
            // 'viewAny',
            'view',
            'manage',
            // 'create',
            // 'update',
            'delete',
            // 'restore',
            // 'forceDelete',
            // 'forceDeleteAny',
            // 'restoreAny',
            // 'replicate',
            // 'reorder',
        ],
        'single_parameter_methods' => [
            'viewAny',
            'create',
            'deleteAny',
            // 'forceDeleteAny',
            // 'restoreAny',
            // 'reorder',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    |
    | Shield supports multiple languages out of the box. When enabled, you
    | can provide translated labels for permissions to create a more
    | localized experience for your international users.
    |
    */

    'localization' => [
        'enabled' => false,
        'key' => 'filament-shield::filament-shield',
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | Here you can fine-tune permissions for specific Filament resources.
    | Use the 'manage' array to override the default policy methods for
    | individual resources, giving you granular control over permissions.
    |
    */

    'resources' => [
        'subject' => 'model',
        'manage' => [
            ProjectMember::class => [
                'setSubstitute',
            ],
        ],
        'exclude' => [
            TeamResource::class,
            ProtocolResource::class,
            ProjectResource::class,
            AssayDefinitionResource::class,
            ProgrammeResource::class,
            StudydesignResource::class,
            App\Filament\Admin\Resources\Teams\TeamResource::class,
            InstitutionResource::class,
            LabelSpecificationResource::class,
            UserResource::class,
            UnitDefinitionResource::class,
            PhysicalUnitResource::class,
            // App\Filament\Project\Resources\Projects\ProjectResource::class,
            ArmResource::class,
            SiteResource::class,
            SpecimentypeResource::class,
            LabwareResource::class,
            QueueMonitorResource::class,
            RoleResource::class,
            StudyResource::class,
            AssayResource::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Most Filament pages only require view permissions. Pages listed in the
    | exclude array will be skipped during permission generation and won't
    | appear in your role management interface.
    |
    */

    'pages' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            Dashboard::class,
            App\Filament\App\Pages\Dashboard::class,
            App\Filament\Project\Pages\Dashboard::class,
            App\Filament\Admin\Pages\Dashboard::class,
            Calendar::class,
            FilamentLogViewer::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Widgets
    |--------------------------------------------------------------------------
    |
    | Like pages, widgets typically only need view permissions. Add widgets
    | to the exclude array if you don't want them to appear in your role
    | management interface.
    |
    */

    'widgets' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            AccountWidget::class,
            FilamentInfoWidget::class,
            EventsDue::class,
            EventsOverdue::class,
            StatsOverview::class,
            ActiveUsersChart::class,
            ProjectsChart::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Permissions
    |--------------------------------------------------------------------------
    |
    | Sometimes you need permissions that don't map to resources, pages, or
    | widgets. Define any custom permissions here and they'll be available
    | when editing roles in your application.
    |
    */

    'custom_permissions' => [
        'Attach:ProjectMember' => 'Attach Project Member',
        'Detach:ProjectMember' => 'Detach Project Member',
        'SetSubstitute:ProjectMember' => 'Set Substitute for Project Member',
    ],

    /*
    |--------------------------------------------------------------------------
    | Entity Discovery
    |--------------------------------------------------------------------------
    |
    | By default, Shield only looks for entities in your default Filament
    | panel. Enable these options if you're using multiple panels and want
    | Shield to discover entities across all of them.
    |
    */

    'discovery' => [
        'discover_all_resources' => true,
        'discover_all_widgets' => true,
        'discover_all_pages' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Policy
    |--------------------------------------------------------------------------
    |
    | Shield can automatically register a policy for role management itself.
    | This lets you control who can manage roles using Laravel's built-in
    | authorization system. Requires a RolePolicy class in your app.
    |
    */

    'register_role_policy' => true,

];
