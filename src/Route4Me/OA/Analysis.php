<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class Analysis
{
    private const SUMMARY_FIELDS = [
        'show_savings', 'show_business_summary', 'show_location_analysis_summary',
        'show_location_analysis', 'show_detailed_routes_analysis',
    ];

    /**
     * Download an analysis report as an unmodified response body.
     *
     * @param array|object|null $params member_id, from_ts, trim_ts and format.
     * @return string Report bytes; the caller chooses where to save them.
     */
    public function downloadReport($params = null)
    {
        return self::request('/download/report', $params, ['member_id', 'from_ts', 'trim_ts', 'format'], true);
    }

    /**
     * Download a comparison report for an analyzed route.
     *
     * @param int|string $analyzedRouteId Analyzed route identifier.
     * @param array|object|null $params Optional format query parameter.
     * @return string Report bytes; the caller chooses where to save them.
     */
    public function downloadRoutesComparisonReport($analyzedRouteId, $params = null)
    {
        $path = '/routes_comparison/' . self::encodeIdentifier($analyzedRouteId) . '/download/report';
        $query = Route4Me::generateRequestParameters(['format'], $params);
        $query['analyzed_route_id'] = $analyzedRouteId;

        return self::request($path, $query, ['analyzed_route_id', 'format'], true);
    }

    /**
     * Get analysis monitoring data.
     *
     * @param array|object|null $params start, length, ts_to and ts_from.
     * @return mixed Decoded monitoring response.
     */
    public function getMonitoring($params = null)
    {
        return self::request('/monitoring', $params, ['start', 'length', 'ts_to', 'ts_from']);
    }

    /**
     * Get a report by its identifier.
     *
     * @param int|string $reportId Report identifier.
     * @param array|object|null $params Optional show_* summary flags.
     * @return mixed Decoded report response.
     */
    public function getReport($reportId, $params = null)
    {
        return self::request('/report/' . self::encodeIdentifier($reportId), $params, self::SUMMARY_FIELDS);
    }

    /**
     * Get the analysis summary for a member.
     *
     * @param array|object|null $params member_id, from_ts, trim_ts and show_* summary flags.
     * @return mixed Decoded summary response.
     */
    public function getMemberSummary($params = null)
    {
        $fields = array_merge(self::SUMMARY_FIELDS, ['member_id', 'from_ts', 'trim_ts']);

        return self::request('/summary', $params, $fields);
    }

    /**
     * Get the analysis summary for an original Route4Me route.
     *
     * @param int|string $originalRouteId Original route identifier.
     * @param array|object|null $params Optional show_* summary flags.
     * @return mixed Decoded summary response.
     */
    public function getOriginalRouteSummary($originalRouteId, $params = null)
    {
        return self::request('/summary/' . self::encodeIdentifier($originalRouteId), $params, self::SUMMARY_FIELDS);
    }

    /**
     * Get the analysis summary for an analyzed route.
     *
     * @param int|string $analyzedRouteId Analyzed route identifier.
     * @param array|object|null $params Optional show_* summary flags.
     * @return mixed Decoded summary response.
     */
    public function getAnalyzedRouteSummary($analyzedRouteId, $params = null)
    {
        return self::request('/route/' . self::encodeIdentifier($analyzedRouteId), $params, self::SUMMARY_FIELDS);
    }

    private static function encodeIdentifier($identifier)
    {
        if ((!is_string($identifier) && !is_int($identifier))
            || $identifier === '' || $identifier === '.' || $identifier === '..') {
            throw new BadParam('An analysis identifier must be a nonempty string or integer, not a dot path segment.');
        }

        return Route4Me::pathSegment($identifier);
    }

    private static function request($path, $params, array $fields, $download = false)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_ANALYSIS . $path,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($fields, $params),
            'HTTPHEADER' => $download
                ? 'Accept: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'Accept: application/json',
            'return_raw' => $download,
        ]);
    }
}
