<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class RouteData
{
    public static function getRoute(string $routeId)
    {
        return self::get('', $routeId);
    }

    public static function getActualRoute(string $analyzedRouteId)
    {
        return self::get('actual/', $analyzedRouteId);
    }

    public static function getCombinedRoute(string $analyzedRouteId)
    {
        return self::get('combined/', $analyzedRouteId);
    }

    private static function get(string $view, string $id)
    {
        if (in_array(trim($id), ['', '.', '..'], true)) {
            throw new BadParam('Supply a route identifier.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_ROUTE_DATA . $view . rawurlencode($id),
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
