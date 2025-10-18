<?php

$router->get('/', function () {
    return response()->json([
        'service' => 'Documents Service',
        'status' => 'running',
        'version' => '1.0.0'
    ]);
});

$router->group(['prefix' => 'api', 'middleware' => 'auth'], function () use ($router) {
    // Rutas de documentos
    $router->get('documents', 'DocumentsController@getMyDocuments');
    $router->get('documents/{id}', 'DocumentsController@getDocumentDetails');
    $router->get('documents/{id}/download', 'DocumentsController@downloadDocument');
    $router->get('documents/{id}/access-history', 'DocumentsController@getAccessHistory');
    $router->get('documents/types', 'DocumentsController@getDocumentTypes');

    // Rutas de trámites
    $router->get('tramites', 'TramitesController@getMyTramites');
    $router->get('tramites/{id}', 'TramitesController@getTramiteDetails');
    $router->post('tramites', 'TramitesController@createTramite');
    $router->put('tramites/{id}/cancel', 'TramitesController@cancelTramite');
    $router->get('tramites/tipos', 'TramitesController@getTiposTramite');
    $router->get('tramites/estados', 'TramitesController@getEstadosTramite');
});
