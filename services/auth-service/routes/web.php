<?php

$router->get('/', function () {
    return response()->json([
        'service' => 'Auth Service',
        'status' => 'running',
        'version' => '1.0.0'
    ]);
});

// ===== RUTAS PÚBLICAS =====
$router->group(['prefix' => 'api/auth'], function () use ($router) {
    $router->post('login', 'AuthController@login');
    $router->post('register', 'AuthController@register');
    $router->post('forgot-password', 'AuthController@forgotPassword');
    $router->post('reset-password', 'AuthController@resetPassword');
});

// ===== RUTAS PROTEGIDAS =====
$router->group(['prefix' => 'api', 'middleware' => 'auth'], function () use ($router) {

    // Auth
    $router->group(['prefix' => 'auth'], function () use ($router) {
        $router->post('logout', 'AuthController@logout');
        $router->post('verify-token', 'AuthController@verifyToken');
        $router->post('refresh-token', 'AuthController@refreshToken');
        $router->get('me', 'AuthController@me');
    });

    // Perfil
    $router->group(['prefix' => 'profile'], function () use ($router) {
        $router->get('/', 'ProfileController@getProfile');
        $router->put('/', 'ProfileController@updateProfile');
        $router->put('password', 'ProfileController@changePassword');
        $router->post('picture', 'ProfileController@uploadProfilePicture');
        $router->delete('picture', 'ProfileController@deleteProfilePicture');
        $router->get('docente', 'ProfileController@getDocenteInfo');
        $router->put('docente', 'ProfileController@updateDocenteInfo');
    });

    // Roles
    $router->group(['prefix' => 'roles'], function () use ($router) {
        $router->get('/', 'RolesController@index');
        $router->post('/', 'RolesController@store');
        $router->get('{id}/usuarios', 'RolesController@getUsuarios');
        $router->post('{id}/asignar-usuario', 'RolesController@asignarUsuario');
        $router->get('{id}', 'RolesController@show');
        $router->put('{id}', 'RolesController@update');
        $router->delete('{id}', 'RolesController@destroy');
    });

    // Departamentos
    $router->group(['prefix' => 'departamentos'], function () use ($router) {
        $router->get('/', 'DepartamentosController@index');
        $router->post('/', 'DepartamentosController@store');
        $router->get('{id}/docentes', 'DepartamentosController@getDocentes');
        $router->post('{id}/asignar-jefe', 'DepartamentosController@asignarJefe');
        $router->get('{id}', 'DepartamentosController@show');
        $router->put('{id}', 'DepartamentosController@update');
        $router->delete('{id}', 'DepartamentosController@destroy');
    });

    // Sesiones - RUTAS ESTÁTICAS PRIMERO
    $router->group(['prefix' => 'sesiones'], function () use ($router) {
        $router->get('/', 'SessionsController@index');
        $router->post('/', 'SessionsController@store');
        $router->post('verificar-token', 'SessionsController@verificarToken');
        $router->post('limpiar-expiradas', 'SessionsController@limpiarSesionesExpiradas');
        $router->get('estadisticas', 'SessionsController@getEstadisticas');
        $router->get('usuario/{usuarioId}', 'SessionsController@getSesionesByUser');
        $router->post('usuario/{usuarioId}/cerrar-todas', 'SessionsController@cerrarTodasSesiones');
        $router->get('{id}', 'SessionsController@show');
        $router->put('{id}/actividad', 'SessionsController@updateActividad');
        $router->post('{id}/cerrar', 'SessionsController@cerrarSesion');
    });

    // Auditoría
    $router->group(['prefix' => 'auditoria'], function () use ($router) {
        $router->get('/', 'AuditoriaController@index');
        $router->post('/', 'AuditoriaController@store');
        $router->get('estadisticas', 'AuditoriaController@getEstadisticas');
        $router->get('usuario/{userId}', 'AuditoriaController@getByUser');
        $router->get('{id}', 'AuditoriaController@show');
    });
});
