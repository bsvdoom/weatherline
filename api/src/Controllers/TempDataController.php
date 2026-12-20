<?php

declare(strict_types=1);

namespace Weatherline\Controllers;

use Weatherline\Framework\HttpRequest;
use Weatherline\Framework\HttpResponseInterface;
use Weatherline\Framework\JsonHttpResponse;
use Weatherline\Framework\MySQL;

/**
 * Handles weather data queries for cities and regions.
 * Its endpoints return city weather data, averaged regional weather data, and lists of available cities and regions.
 */
class TempDataController
{
    public function __construct(
        private readonly MySQL $db,
    ) {
    }

    /**
     * Returns the city and region lists for the client-side selectors.
     */
    public function getCitiesAndRegions(): HttpResponseInterface
    {
        $cities = $this->db->queryAssoc("SELECT id, name, region FROM cities ORDER BY name ASC");
        $regions = $this->db->queryAssoc("SELECT DISTINCT region FROM cities ORDER BY region ASC");
        return new JsonHttpResponse([
            "cities" => $cities,
            "regions" => array_map(fn ($row) => ["name" => $row["region"]], $regions),
        ]);
    }

    /**
     * Retrieves weather data for the specified city and date range.
     *
     * @param HttpRequest $request HTTP request containing the city ID and start and end dates.
     * @return HttpResponseInterface HTTP response containing the queried data in JSON format.
     */
    public function getCityTempDataForTimePeriod(HttpRequest $request): HttpResponseInterface
    {
        $cityId = filter_var($request->query["cityId"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
        if ($cityId === false) {
            return new JsonHttpResponse(["error" => "The 'cityId' query parameter is required and must be a positive integer."], 400);
        }

        $dbStartDate = $this->normalizeDate($request->query["startDate"] ?? null);
        if ($dbStartDate === null) {
            return new JsonHttpResponse(["error" => "The 'startDate' is missing or invalid."], 400);
        }
        $dbEndDate = $this->normalizeDate($request->query["endDate"] ?? null);
        if ($dbEndDate === null) {
            return new JsonHttpResponse(["error" => "The 'endDate' is missing or invalid."], 400);
        }

        if ($dbStartDate > $dbEndDate) {
            return new JsonHttpResponse(["error" => "'startDate' nem lehet nagyobb, mint 'endDate'"], 400);
        }

        $rows = $this->db->queryAssoc(
            "SELECT 
                DATE(dataset.date) AS date,
                NULLIF(MAX(dataset.min_temp), -999) AS tempMin,
                NULLIF(MAX(dataset.max_temp), -999) AS tempMax,
                NULLIF(MAX(dataset.precipitation), -999) AS precipitation
            FROM (
                SELECT city_id, date, min_temp, NULL AS max_temp, NULL AS precipitation
                FROM minimum_temperatures
                WHERE city_id = :cityId AND date BETWEEN :startDate AND :endDate
                UNION ALL
                SELECT city_id, date, NULL AS min_temp, max_temp, NULL AS precipitation
                FROM maximum_temperatures
                WHERE city_id = :cityId AND date BETWEEN :startDate AND :endDate
                UNION ALL
                SELECT city_id, date, NULL AS min_temp, NULL AS max_temp, precipitation
                FROM precipitation
                WHERE city_id = :cityId AND date BETWEEN :startDate AND :endDate
            ) AS dataset
            GROUP BY dataset.city_id, date
            ORDER BY date ASC;
            ",
            [":cityId" => $cityId, ":startDate" => $dbStartDate, ":endDate" => $dbEndDate]
        );
        return new JsonHttpResponse($rows);
    }

    /**
     * Retrieves averaged weather data for cities in the specified region and date range.
     *
     * @param HttpRequest $request HTTP request containing the region name and start and end dates.
     * @return HttpResponseInterface HTTP response containing the queried data in JSON format.
     */
    public function getAverageRegionTempDataForTimePeriod(HttpRequest $request): HttpResponseInterface
    {
        $regionName = $request->query["regionName"] ?? null;
        $regionName = is_string($regionName) ? trim($regionName) : null;
        if ($regionName === null || $regionName === '') {
            return new JsonHttpResponse(["error" => "The 'regionName' query parameter is required and must be a non-empty string."], 400);
        }

        $dbStartDate = $this->normalizeDate($request->query["startDate"] ?? null);
        if ($dbStartDate === null) {
            return new JsonHttpResponse(["error" => "The 'startDate' is missing or invalid."], 400);
        }
        $dbEndDate = $this->normalizeDate($request->query["endDate"] ?? null);
        if ($dbEndDate === null) {
            return new JsonHttpResponse(["error" => "The 'endDate' is missing or invalid."], 400);
        }

        if ($dbStartDate > $dbEndDate) {
            return new JsonHttpResponse(["error" => "'startDate' nem lehet nagyobb, mint 'endDate'"], 400);
        }

        $rows = $this->db->queryAssoc(
            "SELECT 
                DATE(dataset.date) AS date,
                ROUND(AVG(NULLIF(dataset.min_temp, -999)), 1) AS tempMin,
                ROUND(AVG(NULLIF(dataset.max_temp, -999)), 1) AS tempMax,
                ROUND(AVG(NULLIF(dataset.precipitation, -999)), 1) AS precipitation
            FROM (
                SELECT city_id, date, min_temp, NULL AS max_temp, NULL AS precipitation
                FROM minimum_temperatures
                WHERE city_id IN (
                    SELECT id FROM cities WHERE region = :regionName
                ) AND date BETWEEN :startDate AND :endDate
                UNION ALL
                SELECT city_id, date, NULL AS min_temp, max_temp, NULL AS precipitation
                FROM maximum_temperatures
                WHERE city_id IN (
                    SELECT id FROM cities WHERE region = :regionName
                ) AND date BETWEEN :startDate AND :endDate
                UNION ALL
                SELECT city_id, date, NULL AS min_temp, NULL AS max_temp, precipitation
                FROM precipitation
                WHERE city_id IN (
                    SELECT id FROM cities WHERE region = :regionName
                ) AND date BETWEEN :startDate AND :endDate
            ) AS dataset
            GROUP BY dataset.date
            ORDER BY date ASC;
            ",
            [":regionName" => $regionName, ":startDate" => $dbStartDate, ":endDate" => $dbEndDate],
        );
        return new JsonHttpResponse($rows);
    }

    private function normalizeDate(mixed $date): ?string
    {
        if (!is_string($date)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return ($d !== false && $d->format('Y-m-d') === $date) ? $d->format('Ymd') : null;
    }
}
