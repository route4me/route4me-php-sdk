<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Members\DriverRatingApi\DriverReviews;

function driverReviewUsage()
{
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and run php DriverReviews.php with one of:\n"
        . "  list [PAGE PER_PAGE]\n"
        . "  get REVIEW_ID\n"
        . "  create TRACKING_NUMBER RATING REVIEW_TEXT\n"
        . "  patch REVIEW_ID TRACKING_NUMBER RATING REVIEW_TEXT\n"
        . "  put REVIEW_ID TRACKING_NUMBER RATING REVIEW_TEXT\n"
        . "  settings TRACKING_NUMBER\n"
        . "  member-settings\n"
        . "  upload-settings QUESTION LOGO_BACKGROUND_COLOR\n");
    exit(1);
}

$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || $apiKey === '') {
    driverReviewUsage();
}
Route4Me::setApiKey($apiKey);
$reviews = new DriverReviews();
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);

try {
    switch ($operation) {
        case 'list':
            if (count($arguments) !== 0 && count($arguments) !== 2) {
                driverReviewUsage();
            }
            $options = [];
            if ($arguments !== []) {
                $page = filter_var($arguments[0], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $perPage = filter_var($arguments[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($page === false || $perPage === false) {
                    driverReviewUsage();
                }
                $options = ['page' => $page, 'per_page' => $perPage];
            }
            $result = $reviews->getDriverReviews($options);
            break;
        case 'get':
            if (count($arguments) !== 1) {
                driverReviewUsage();
            }
            $result = $reviews->getDriverReview($arguments[0]);
            break;
        case 'create':
            if (count($arguments) !== 3 || !is_numeric($arguments[1])) {
                driverReviewUsage();
            }
            $result = $reviews->createDriverReview([
                'tracking_number' => $arguments[0],
                'rating' => (float)$arguments[1],
                'review' => $arguments[2],
            ]);
            break;
        case 'patch':
        case 'put':
            if (count($arguments) !== 4 || !is_numeric($arguments[2])) {
                driverReviewUsage();
            }
            $params = [
                'tracking_number' => $arguments[1],
                'rating' => (float)$arguments[2],
                'review' => $arguments[3],
            ];
            $result = $operation === 'patch'
                ? $reviews->updateDriverReview($arguments[0], $params)
                : $reviews->replaceDriverReview($arguments[0], $params);
            break;
        case 'settings':
            if (count($arguments) !== 1) {
                driverReviewUsage();
            }
            $result = $reviews->getDriverReviewSettings($arguments[0]);
            break;
        case 'member-settings':
            if ($arguments !== []) {
                driverReviewUsage();
            }
            $result = $reviews->getDriverReviewSettingsByMember();
            break;
        case 'upload-settings':
            if (count($arguments) !== 2) {
                driverReviewUsage();
            }
            $result = $reviews->uploadDriverReviewSettings([
                'question' => $arguments[0],
                'logo_background_color' => $arguments[1],
            ]);
            break;
        default:
            driverReviewUsage();
    }

    // $result contains the complete response. Avoid printing review text,
    // contact details or pagination links that may contain the account key.
    echo 'Driver review operation completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Driver review request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
