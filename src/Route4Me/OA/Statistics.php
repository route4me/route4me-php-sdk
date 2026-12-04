<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me;

class Statistics
{
    public static function getReceivedGpsTracks(int $fromTs, int $trimTs)
    {
        return self::counts('gps-track/received', $fromTs, $trimTs);
    }

    public static function getCreatedAnalysisSessions(int $fromTs, int $trimTs)
    {
        return self::counts('analysis-session/created', $fromTs, $trimTs);
    }

    public static function getDetectedDepots(int $fromTs, int $trimTs)
    {
        return self::counts('depot/detected', $fromTs, $trimTs);
    }

    public static function getCreatedRoutes(int $fromTs, int $trimTs)
    {
        return self::counts('route/created', $fromTs, $trimTs);
    }

    public static function getCreatedRouteDestinations(int $fromTs, int $trimTs)
    {
        return self::counts('route-destination/created', $fromTs, $trimTs);
    }

    public static function getDetectedStops(int $fromTs, int $trimTs)
    {
        return self::counts('stop/detected', $fromTs, $trimTs);
    }

    public static function getCreatedTelematicsConnections(int $fromTs, int $trimTs)
    {
        return self::counts('telematic-connection/created', $fromTs, $trimTs);
    }

    private static function counts(string $resource, int $fromTs, int $trimTs)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_STATISTICS . $resource . '/count-grouped',
            'HTTPHEADER' => 'Accept: application/json',
            'query' => ['from_ts' => $fromTs, 'trim_ts' => $trimTs],
        ]);
    }
}
