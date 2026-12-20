<?php

namespace Weatherline;

include __DIR__ . "/../vendor/autoload.php";

use Weatherline\Controllers\TempDataController;
use Weatherline\Framework\MySQL;
use Weatherline\Framework\Router;
use PDOException;

$router = new Router();

try {
    $mysql = new MySQL("db", "weather", "root", "root");
} catch (PDOException $e) {
    http_response_code(500);
    header("Content-Type: application/json");
    echo json_encode(["error" => "Database connection error: " . $e->getMessage()]);
    exit;
}

$tempDataController = new TempDataController(db: $mysql);

// Accepts a city ID and start and end dates as query parameters, and returns the city's weather data.
$router->addRoute("GET", "/city-temp-data", $tempDataController->getCityTempDataForTimePeriod(...));

// Accepts a region name, start date, and end date as query parameters, and returns averaged weather data for the region's cities.
$router->addRoute("GET", "/region-avg-temp-data", $tempDataController->getAverageRegionTempDataForTimePeriod(...));

// Returns the list of cities and regions available for selection.
$router->addRoute("GET", "/cities-and-regions", $tempDataController->getCitiesAndRegions(...));

$router->handleRequest();
