<?php

declare(strict_types=1);

namespace Weatherline\Tests;

use Weatherline\Controllers\TempDataController;
use Weatherline\Framework\HttpRequest;
use Weatherline\Framework\JsonHttpResponse;
use Weatherline\Framework\MySQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TempDataControllerTest extends TestCase
{
    private MySQL&MockObject $dbMock;
    private TempDataController $controller;

    protected function setUp(): void
    {
        $this->dbMock = $this->createMock(MySQL::class);
        $this->controller = new TempDataController($this->dbMock);
    }

    #[Test]
    public function getCityTempDataReturns400IfCityIdIsMissingOrInvalid(): void
    {
        $request = new HttpRequest(query: [
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getCityTempDataReturns400IfCityIdIsZeroOrNegative(): void
    {
        $request = new HttpRequest(query: [
            "cityId" => "0",
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getCityTempDataReturns400IfStartDateIsInvalid(): void
    {
        $request = new HttpRequest(query: [
            "cityId" => "1",
            "startDate" => "invalid-date",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getCityTempDataReturns400IfStartDateIsGreaterThanEndDate(): void
    {
        $request = new HttpRequest(query: [
            "cityId" => "1",
            "startDate" => "2020-05-01",
            "endDate" => "2020-01-01",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getCityTempDataReturns200WithRowsOnValidRequest(): void
    {
        $expectedRows = [
            [
                "cityId" => 1,
                "date" => "2020-01-01",
                "tempMin" => 1.5,
                "tempMax" => 7.2,
                "precipitation" => 0.0,
            ],
        ];

        $this->dbMock
            ->expects($this->once())
            ->method("queryAssoc")
            ->willReturn($expectedRows);

        $request = new HttpRequest(query: [
            "cityId" => "1",
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(200, $response->getStatus());
    }

    #[Test]
    public function getRegionAvgTempDataReturns400IfRegionNameIsMissingOrEmpty(): void
    {
        $request = new HttpRequest(query: [
            "regionName" => "   ",
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getAverageRegionTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getRegionAvgTempDataReturns400IfStartDateIsGreaterThanEndDate(): void
    {
        $request = new HttpRequest(query: [
            "regionName" => "Transdanubia",
            "startDate" => "2020-05-01",
            "endDate" => "2020-01-01",
        ]);

        $response = $this->controller->getAverageRegionTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getRegionAvgTempDataReturns200WithRowsOnValidRequest(): void
    {
        $expectedRows = [
            [
                "date" => "2020-01-01",
                "tempMin" => 0.5,
                "tempMax" => 6.2,
                "precipitation" => 0.0,
            ],
        ];

        $this->dbMock
            ->expects($this->once())
            ->method("queryAssoc")
            ->willReturn($expectedRows);

        $request = new HttpRequest(query: [
            "regionName" => "Transdanubia",
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getAverageRegionTempDataForTimePeriod($request);

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(200, $response->getStatus());
    }

    #[Test]
    public function getCitiesAndRegionsReturns200WithLists(): void
    {
        $this->dbMock
            ->expects($this->exactly(2))
            ->method("queryAssoc")
            ->willReturnOnConsecutiveCalls(
                [["id" => 1, "name" => "Budapest", "region" => "Central Hungary"]],
                [["region" => "Central Hungary"]]
            );

        $response = $this->controller->getCitiesAndRegions();

        $this->assertInstanceOf(JsonHttpResponse::class, $response);
        $this->assertSame(200, $response->getStatus());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidDateFormatProvider(): array
    {
        return [
            "rosszul tagolt" => ["20-20-0301"],
            "perjeles" => ["2020/03/01"],
            "missing separators" => ["20200301"],
            "missing separator" => ["2020-0301"],
            "nonexistent day" => ["2020-02-30"],
        ];
    }

    #[Test]
    #[DataProvider("invalidDateFormatProvider")]
    public function getCityTempDataReturns400IfDateIsNotStrictYmd(string $date): void
    {
        $this->dbMock->expects($this->never())->method("queryAssoc");

        $request = new HttpRequest(query: [
            "cityId" => "1",
            "startDate" => $date,
            "endDate" => "2020-03-05",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    #[DataProvider("invalidDateFormatProvider")]
    public function getRegionAvgTempDataReturns400IfDateIsNotStrictYmd(string $date): void
    {
        $this->dbMock->expects($this->never())->method("queryAssoc");

        $request = new HttpRequest(query: [
            "regionName" => "Transdanubia",
            "startDate" => "2020-01-01",
            "endDate" => $date,
        ]);

        $response = $this->controller->getAverageRegionTempDataForTimePeriod($request);

        $this->assertSame(400, $response->getStatus());
    }

    #[Test]
    public function getCityTempDataPassesNormalizedDatesToQuery(): void
    {
        $this->dbMock
            ->expects($this->once())
            ->method("queryAssoc")
            ->with(
                $this->anything(),
                $this->callback(fn (array $params) => $params[":startDate"] === "20200101"
                    && $params[":endDate"] === "20200105"),
            )
            ->willReturn([]);

        $request = new HttpRequest(query: [
            "cityId" => "1",
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getCityTempDataForTimePeriod($request);

        $this->assertSame(200, $response->getStatus());
    }

    #[Test]
    public function getRegionAvgTempDataTrimsRegionNameBeforeQuery(): void
    {
        $this->dbMock
            ->expects($this->once())
            ->method("queryAssoc")
            ->with(
                $this->anything(),
                $this->callback(fn (array $params) => $params[":regionName"] === "Transdanubia"),
            )
            ->willReturn([]);

        $request = new HttpRequest(query: [
            "regionName" => "  Transdanubia \t",
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getAverageRegionTempDataForTimePeriod($request);

        $this->assertSame(200, $response->getStatus());
    }

    #[Test]
    public function getRegionAvgTempDataReturns400IfRegionNameIsNotString(): void
    {
        $this->dbMock->expects($this->never())->method("queryAssoc");

        $request = new HttpRequest(query: [
            "regionName" => ["Transdanubia"],
            "startDate" => "2020-01-01",
            "endDate" => "2020-01-05",
        ]);

        $response = $this->controller->getAverageRegionTempDataForTimePeriod($request);

        $this->assertSame(400, $response->getStatus());
    }
}
