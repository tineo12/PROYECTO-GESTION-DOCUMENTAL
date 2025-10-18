<?php

$router->get('/', function () {
    return response()->json([
        'service' => 'Notifications Service',
        'status' => 'running',
        'version' => '1.0.0'
    ]);
});

$router->group(['prefix' => 'api', 'middleware' => 'auth'], function () use ($router) {
    // Rutas de notificaciones
    $router->get('notifications', 'NotificationsController@getMyNotifications');
    $router->get('notifications/unread-count', 'NotificationsController@getUnreadCount');
    $router->put('notifications/{notificationId}/read', 'NotificationsController@markAsRead');
    $router->put('notifications/mark-all-read', 'NotificationsController@markAllAsRead');
    $router->delete('notifications/{notificationId}', 'NotificationsController@deleteNotification');

    // Rutas de configuración
    $router->get('notifications/settings', 'NotificationsController@getNotificationSettings');
    $router->put('notifications/settings', 'NotificationsController@updateNotificationSettings');
});
