<?php

$router->get('/', function () {
    return response()->json([
        'service' => 'Hours Service',
        'status' => 'running',
        'version' => '1.0.0'
    ]);
});

$router->group(['prefix' => 'api', 'middleware' => 'auth'], function () use ($router) {
    // Rutas de horas y asistencias
    $router->get('hours/calculate', 'HoursController@calculateHours');
    $router->get('hours/schedule', 'HoursController@getSchedule');
    $router->post('hours/attendance', 'HoursController@registerAttendance');

    // Rutas de pagos y bonificaciones
    $router->get('payments/calculate', 'PaymentsController@calculatePayment');
    $router->get('payments/history', 'PaymentsController@getPaymentHistory');
    $router->get('payments/bonifications', 'PaymentsController@getBonifications');
    $router->get('payments/observations', 'PaymentsController@getPaymentObservations');
});
