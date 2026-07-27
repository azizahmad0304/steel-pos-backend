<?php

return [

    'models' => [
        'permission' => Spatie\Permission\Models\Permission::class,
        'role' => Spatie\Permission\Models\Role::class,
    ],

    'table_names' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'model_has_permissions' => 'model_has_permissions',
        'model_has_roles' => 'model_has_roles',
        'role_has_permissions' => 'role_has_permissions',
    ],

'column_names' => [
    'model_morph_key' => 'model_id',
    'role_foreign_key' => 'role_id',
    'permission_foreign_key' => 'permission_id',
    'role_pivot_key' => null,
    'permission_pivot_key' => null,
],

    'register_permission_check_method' => true,

    'register_rune_check_method' => true,

    'register_octane_check_method' => false,

    'events_enabled' => true,

'cache' => [
    'store' => env('permission_cache_store', 'file'),
    'prefix' => 'spatie_permission_cache_',
    'key' => 'spatie.permission.cache',
    'ttl' => 60 * 60,
],

    'teams' => false,

    'default_permissions_team_id' => 0,

    'display_permission_in_exception' => true,

    'display_role_in_exception' => true,

    'enable_wildcard_permission' => false,

];
