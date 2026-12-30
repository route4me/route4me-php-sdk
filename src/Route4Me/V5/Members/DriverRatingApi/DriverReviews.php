<?php

namespace Route4Me\V5\Members\DriverRatingApi;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class DriverReviews
{
    /**
     * List reviews with optional rating, member, date and pagination filters.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getDriverReviews(array $options = [])
    {
        $query = Route4Me::generateRequestParameters(['rating', 'member_id', 'start', 'end', 'page', 'per_page'], $options);

        return $this->request('', 'GET', $query);
    }

    /**
     * Retrieve a review by its rating ID.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getDriverReview(string $ratingId)
    {
        return $this->request('/' . Route4Me::pathSegment($ratingId), 'GET');
    }

    /**
     * Create a review using tracking_number, review and rating fields.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function createDriverReview(array $params)
    {
        $body = Route4Me::generateRequestParameters(['tracking_number', 'review', 'rating'], $params);

        return $this->request('', 'POST', [], $body);
    }

    /**
     * Patch a review using tracking_number, review and rating fields.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateDriverReview(string $ratingId, array $params)
    {
        $body = Route4Me::generateRequestParameters(['tracking_number', 'review', 'rating'], $params);

        return $this->request('/' . Route4Me::pathSegment($ratingId), 'PATCH', [], $body);
    }

    /**
     * Replace a review using the published PUT operation.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function replaceDriverReview(string $ratingId, array $params)
    {
        $body = Route4Me::generateRequestParameters(['tracking_number', 'review', 'rating'], $params);

        return $this->request('/' . Route4Me::pathSegment($ratingId), 'PUT', [], $body);
    }

    /**
     * Retrieve review settings for a tracking number.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getDriverReviewSettings(string $trackingNumber)
    {
        return $this->request('/settings/get', 'GET', ['tracking_number' => $trackingNumber]);
    }

    /**
     * Retrieve the authenticated member's review settings.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getDriverReviewSettingsByMember()
    {
        return $this->request('/settings/get-by-member', 'GET');
    }

    /**
     * Upload question, logo_background_color and logo_picture settings.
     * Supply logo_picture as an image URL or a base64 data URI.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function uploadDriverReviewSettings(array $params)
    {
        $body = Route4Me::generateRequestParameters(['question', 'logo_background_color', 'logo_picture'], $params);

        return $this->request('/settings/upload', 'POST', [], $body);
    }

    private function request(string $path, string $method, array $query = [], ?array $body = null)
    {
        $options = [
            'baseUrl' => '',
            'url' => Endpoint::DriverReview . $path,
            'method' => $method,
            'query' => $query,
        ];
        if ($body !== null) {
            $options['body'] = (object)$body;
            $options['HTTPHEADERS'] = ['Accept: application/json', 'Content-Type: application/json'];
        }

        return Route4Me::makeRequst($options);
    }
}
