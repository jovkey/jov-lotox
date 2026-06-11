<?php

/**
 * Ajouter ces blocs dans config/auth.php
 *
 * 'guards' => [
 *     ...
 *     'admin' => [
 *         'driver'   => 'session',
 *         'provider' => 'admins',
 *     ],
 * ],
 *
 * 'providers' => [
 *     ...
 *     'admins' => [
 *         'driver' => 'eloquent',
 *         'model'  => App\Models\Admin::class,
 *     ],
 * ],
 *
 * 'passwords' => [
 *     ...
 *     'admins' => [
 *         'provider' => 'admins',
 *         'table'    => 'password_reset_tokens',
 *         'expire'   => 60,
 *     ],
 * ],
 */

return [
    'guard_name'         => 'admin',
    'admin_model'        => \App\Models\Admin::class,
    'session_key'        => 'admin_authenticated',
    'login_route'        => 'admin.login',
    'dashboard_route'    => 'admin.dashboard',
];
