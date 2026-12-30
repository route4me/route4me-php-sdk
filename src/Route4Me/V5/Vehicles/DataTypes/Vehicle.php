<?php

namespace Route4Me\V5\Vehicles\DataTypes;

use Route4Me\Common as Common;
use Route4Me\Route4Me as Route4Me;
use Route4Me\V5\Enum\Endpoint as Endpoint;
use Route4Me\V5\Vehicles\QueryTypes\VehicleOrderParameters as VehicleOrderParameters;
use Route4Me\V5\Vehicles\QueryTypes\VehicleParameters as VehicleParameters;
use Route4Me\V5\Vehicles\QueryTypes\VehicleSearchParameters;

/**
 * Class Vehicle
 * (Vehicle response from the endpoint https://wh.route4me.com/modules/api/v5.0/vehicles).
 */
class Vehicle extends Common
{
    /** The vehicle ID.
     * @var string
     */
    public $vehicle_id;

    /** Member ID assigned to the vehicle.
     * @var int
     */
    public $member_id;

    /** If true, the vehicle is marked as deleted.
     * @var bool
     */
    public $is_deleted;

    /** Vehicle alias.
     * @var string
     */
    public $vehicle_alias;

    /** Vehicle VIN.
     * @var string
     */
    public $vehicle_vin;

    /** Vehicle registration state ID.
     * @var int
     */
    public $vehicle_reg_state_id;

    /** Vehicle registration country ID.
     * @var int
     */
    public $vehicle_reg_country_id;

    /** A license plate of the vehicle.
     * @var string
     */
    public $vehicle_license_plate;

    /** Vehicle type.
     * <para>Availbale values:</para>
     * sedan', 'suv', 'pickup_truck', 'van', '18wheeler', 'cabin', 'hatchback',
     * '<para>motorcyle', 'waste_disposal', 'tree_cutting', 'bigrig', 'cement_mixer', </para>
     * 'livestock_carrier', 'dairy','tractor_trailer'.
     * @var string
     */
    public $vehicle_type_id;

    /** When the vehicle was added.
     * @var string
     */
    public $timestamp_added;

    /** Vehicle maker brend.
     * <para>Available values:</para>
     * "american coleman", "bmw", "chevrolet", "ford", "freightliner", "gmc",
     * <para>"hino", "honda", "isuzu", "kenworth", "mack", "mercedes-benz", "mitsubishi", </para>
     * "navistar", "nissan", "peterbilt", "renault", "scania", "sterling", "toyota",
     * <para>"volvo", "western star" </para>
     * </value>".
     * @var string
     */
    public $vehicle_make;

    /** Vehicle model year.
     * @var int
     */
    public $vehicle_model_year;

    /** Vehicle model.
     * @var string
     */
    public $vehicle_model;

    /** The year, vehicle was acquired.
     * @var int
     */
    public $vehicle_year_acquired;

    /** A cost of the new vehicle.
     * @var float
     */
    public $vehicle_cost_new;

    /** If true, the vehicle was purchased new.
     * @var bool
     */
    public $purchased_new;

    /** Start date of the license.
     * @var string
     */
    public $license_start_date;

    /** End date of the license.
     * @var string
     */
    public $license_end_date;

    /** If equal to '1', the vehicle is operational.
     * @var bool
     */
    public $is_operational;

    /** A type of the fuel.
     * @var string
     * enum: ['unleaded 87','unleaded 89','unleaded 91','unleaded 93','diesel','electric','hybrid']
     */
    public $fuel_type;

    /** External telematics vehicle IDs.
     * @var int
     */
    public $external_telematics_vehicle_id;

    /** When the vehcile was marked as deleted.
     * @var int
     */
    public $timestamp_removed;

    /** Vehicle profile ID.
     * @var int
     */
    public $vehicle_profile_id;

    /** Fuel consumption city.
     * @var float
     */
    public $fuel_consumption_city;

    /** Fuel consumption in the highway area.
     * @var float
     */
    public $fuel_consumption_highway;

    /** Fuel consumption units in the city area (e.g. mi/l).
     * @var string
     */
    public $fuel_consumption_city_unit;

    /** Fuel consumption units in the highway area (e.g. mi/l).
     * @var string
     */
    public $fuel_consumption_highway_unit;

    /** Miles per gallon in the city area.
     * @var float
     */
    public $mpg_city;

    /** Miles per gallon in the highway area.
     * @var float
     */
    public $mpg_highway;

    /** Fuel consumption UF value in the city area (e.g. '20.01 mi/l').
     * @var string
     */
    public $fuel_consumption_city_uf_value;

    /** Fuel consumption UF value in the highway area (e.g. '2,000.01 mpg').
     * @var string
     */
    public $fuel_consumption_highway_uf_value;

    public static function fromArray(array $params)
    {
        $vehicle = new self();

        foreach ($params as $key => $value) {
            if (is_null(Common::getValue($params, $key))) {
                continue;
            }
            if (property_exists($vehicle, $key)) {
                $vehicle->$key = $value;
            }
        }

        return $vehicle;
    }

    public function __construct()
    {
        Route4Me::setBaseUrl('');
    }

    /** Creates a vehicle.
     * @param  $vehicleParams - an array of vehicle's parameters or Vehicle object
     * @return array          - a vehicle object or failure info.
     */
    public function createVehicle($vehicleParams)
    {
        $excludeFields = ['vehicle_id', 'is_deleted', 'created_time', 'timestamp_added', 'timestamp_removed'];
        $allBodyFields = Route4Me::getObjectProperties(new self(), $excludeFields);

        $response = Route4Me::makeRequst([
            'url' => Endpoint::Vehicles,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $vehicleParams),
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);

        return $response;
    }

    /** Removes a vehicle by specified vehicle ID.
     * @param  string $vehicleID - Vehicle ID
     * @return array             - an array of parameers of removed vehicle object.
     * @throws \Route4Me\Exception\ApiError
     */
    public function removeVehicle($vehicleParams)
    {
        $vehicleId = $vehicleParams['vehicle_id'];

        $response = Route4Me::makeRequst([
            'url' => Endpoint::Vehicles . '/' . Route4Me::pathSegment($vehicleId),
            'method' => 'DELETE',
        ]);

        return $response;
    }

    /** Returns the VehiclesPaginated type object containing an array of the vehicles.
     * @param  $params - an array of pagginated parameters or VehicleParameters object.
     * @return array   - an array of the Vehicle objects.
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVehiclesPaginatedList($params)
    {
        $allQueryFields = ['with_pagination', 'page', 'perPage'];

        $response = Route4Me::makeRequst([
            'url' => Endpoint::Vehicles,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $response;
    }

    /** Creates temporary vehicle in the database.
     * @param  $vehicleParams - an array of parameters or VehicleTemporary object.
     * @return array          - an array of parameters of VehicleTemporary.
     * @throws \Route4Me\Exception\ApiError
     */
    public function createTemporaryVehicle($vehicleParams)
    {
        $excludeFields = [];
        $allBodyFields = Route4Me::getObjectProperties(new VehicleTemporary(), $excludeFields);

        $response = Route4Me::makeRequst([
            'url' => Endpoint::VehicleTemporary,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $vehicleParams),
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);

        return $response;
    }

    /** Execute a vehicle order.
     * @param  $vehicleParams - an array of order parameters or VehicleOrderParameters object
     * @return array          - an array of parameters of VehicleOrderResponse.
     * @throws \Route4Me\Exception\ApiError
     */
    public function executeVehicleOrder($vehicleParams)
    {
        $excludeFields = [];
        $allBodyFields = Route4Me::getObjectProperties(new VehicleOrderParameters(), $excludeFields);

        $response = Route4Me::makeRequst([
            'url' => Endpoint::VehicleExecuteOrder,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $vehicleParams),
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);

        return $response;
    }

    /** Get latest vehicle locations by specified vehicle IDs.
     * @param  $vehicleParams - Vehicle query parameters containing vehicle IDs
     * @return array          - Data with vehicles
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVehicleLocations($vehicleParams)
    {
        $allQueryFields = ['ids'];

        $response = Route4Me::makeRequst([
            'url' => Endpoint::VehicleLocation,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $vehicleParams),
        ]);

        return $response;
    }

    /**
     * Synchronize pending vehicle telematics data on the first-party V5 API.
     * @param array|object $syncParams Vehicle fields plus r4m_telematics_gateway_connection_id,
     *     r4m_telematics_gateway_vehicle_id and external_telematics_vehicle_id.
     * @return mixed Complete decoded synchronized-vehicle response.
     * @throws \Route4Me\Exception\ApiError
     */
    public function syncPendingTelematicsData($syncParams)
    {
        $fields = [
            'vehicle_id', 'vehicle_alias', 'vehicle_vin', 'vehicle_license_plate', 'vehicle_make',
            'vehicle_model_year', 'vehicle_model', 'vehicle_year_acquired', 'vehicle_cost_new',
            'purchased_new', 'license_start_date', 'license_end_date', 'is_operational', 'facility_ids',
            'member_id', 'is_deleted', 'vehicle_reg_state_id', 'vehicle_reg_country_id', 'vehicle_type_id',
            'timestamp_added', 'fuel_type', 'external_telematics_vehicle_id', 'timestamp_removed',
            'vehicle_profile_id', 'fuel_consumption_city', 'fuel_consumption_highway',
            'fuel_consumption_city_unit', 'fuel_consumption_highway_unit', 'mpg_city', 'mpg_highway',
            'fuel_consumption_city_uf_value', 'fuel_consumption_highway_uf_value',
            'r4m_telematics_gateway_connection_id', 'r4m_telematics_gateway_vehicle_id',
            'vehicle_capacity_profile_id', 'client_reference_id', 'color_id', 'fuel_tank_capacity',
            'fuel_tank_capacity_unit', 'labels', 'metadata',
        ];

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::VehicleSyncTelematics,
            'method' => 'POST',
            'body' => (object)Route4Me::generateRequestParameters($fields, $syncParams),
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);
    }

    /** Get the Vehicle by specifying vehicle ID.
     * @param  $vehicleParams - Vehicle query parameters containing vehicle ID.
     * @return array          - an array of parameters of Vehicle.
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVehicleById($vehicleParams)
    {
        $allQueryFields = ['vehicle_id'];

        $response = Route4Me::makeRequst([
            'url' => Endpoint::Vehicles . '/' . Route4Me::pathSegment($vehicleParams['vehicle_id']),
            'method' => 'GET',
            'query' => null,
        ]);

        return $response;
    }

    /** Get the Vehicle track by specifying vehicle ID.
     * @param  $vehicleParams - Vehicle query parameters containing vehicle ID.
     * @return array          - an array of parameters of VehicleTrackResponse.
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVehicleTrack($vehicleParams)
    {
        $response = Route4Me::makeRequst([
            'url' => Endpoint::Vehicles . '/' . Route4Me::pathSegment($vehicleParams['vehicle_id']) . '/track',
            'method' => 'GET',
            'query' => null,
        ]);

        return $response;
    }

    /** Get the Vehicle Profile by license plate.
     * @param  $vehicleParams - Vehicle query parameters containing 'vehicle_license_plate'.
     * @return array          - an array of parameters of Vehicle
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVehicleByLicensePlate($vehicleParams)
    {
        $allQueryFields = ['vehicle_license_plate'];

        $response = Route4Me::makeRequst([
            'url' => Endpoint::VehicleLicense,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $vehicleParams),
        ]);

        return $response;
    }

    /** Search for the Vehicle by sending the corresponding body payload.
     * @param  $searchParams - query parameters or VehicleSearchParameters object.
     * @return array         - an array of Vehicles
     * @throws \Route4Me\Exception\ApiError
     */
    public function searchVehicles($searchParams)
    {
        $excludeFields = [];
        $allBodyFields = Route4Me::getObjectProperties(new VehicleSearchParameters(), $excludeFields);

        $response = Route4Me::makeRequst([
            'url' => Endpoint::VehicleSearch,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $searchParams),
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);

        return $response;
    }

    /** Update the Vehicle Profile by specifying the path parameter ID and by sending.
     * @param  $vehicleParams - an array of vehicle's parameters or Vehicle object.
     * @return array          - an array of parameters of Vehicle
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateVehicle($vehicleParams)
    {
        $excludeFields = ['vehicle_id', 'is_deleted', 'created_time', 'timestamp_added', 'timestamp_removed'];
        $allBodyFields = Route4Me::getObjectProperties(new self(), $excludeFields);

        $response = Route4Me::makeRequst([
            'url' => Endpoint::Vehicles . '/' . Route4Me::pathSegment($vehicleParams['vehicle_id']),
            'method' => 'PATCH',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $vehicleParams),
            'HTTPHEADER' => 'Content-Type: application/json',
        ]);

        return $response;
    }
}
