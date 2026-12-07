<?php

namespace Route4Me\Tests\Offline;

use PHPUnit\Framework\TestCase;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\AddressBook\AddressBook;
use Route4Me\V5\AddressBook\ResponseAll;
use Route4Me\V5\AddressBook\ResponsePagination;
use Route4Me\V5\Orders\Orders;

final class SdkBehaviorTest extends TestCase
{
    private $previousBaseUrl;

    protected function setUp() : void
    {
        $this->previousBaseUrl = Route4Me::getBaseUrl();
    }

    protected function tearDown() : void
    {
        Route4Me::setBaseUrl($this->previousBaseUrl);
    }

    public function testAddressPaginationPreservesExplicitZeroValues() : void
    {
        HttpFixture::respond('{"results":[],"total":0,"current_page":0,"last_page":0,"per_page":0}');

        $page = (new AddressBook())->getAddressesPaginated(['page' => 0, 'per_page' => 0]);
        parse_str(parse_url(HttpFixture::options()[CURLOPT_URL], PHP_URL_QUERY), $query);

        self::assertSame('0', $query['page']);
        self::assertSame('0', $query['per_page']);
        self::assertInstanceOf(ResponsePagination::class, $page);
        self::assertSame(0, $page->total);
        self::assertSame(0, $page->current_page);
        self::assertSame(0, $page->last_page);
        self::assertSame(0, $page->per_page);
        self::assertSame([], $page->results);
    }

    public function testEmptyAddressListReturnsTypedResponse() : void
    {
        HttpFixture::respond('{"results":[],"total":0}');

        $addresses = (new AddressBook())->getAddresses();

        self::assertInstanceOf(ResponseAll::class, $addresses);
        self::assertSame([], $addresses->results);
        self::assertSame(0, $addresses->total);
    }

    public function testOrderSearchOmitsAnAbsentFilter() : void
    {
        $filters = $this->sentOrderFilters(['display' => 'all']);

        self::assertSame('all', $filters['display']);
        self::assertArrayNotHasKey('only_unscheduled', $filters);
    }

    public function testOrderSearchSendsAnExplicitFalseFilter() : void
    {
        $filters = $this->sentOrderFilters(['display' => 'all', 'only_unscheduled' => false]);

        self::assertSame(false, $filters['only_unscheduled']);
    }

    public function testOrderSearchSendsAnExplicitNullFilter() : void
    {
        $filters = $this->sentOrderFilters(['display' => 'all', 'only_unscheduled' => null]);

        self::assertArrayHasKey('only_unscheduled', $filters);
        self::assertNull($filters['only_unscheduled']);
    }

    public function testTransportFailureWithoutAnHttpStatusRaisesApiError() : void
    {
        HttpFixture::respond(false, 0, 'Transfer interrupted');

        try {
            Route4Me::makeRequst(['baseUrl' => 'file:///unused']);
            self::fail('Expected a transport error');
        } catch (ApiError $error) {
            self::assertSame(0, $error->getCode());
            self::assertSame('Transfer interrupted', $error->getMessage());
            self::assertSame('', $error->getSource());
        }
    }

    private function sentOrderFilters(array $filters) : array
    {
        HttpFixture::respond('{"total":0,"results":[]}');
        (new Orders())->search(['filters' => $filters]);

        $body = json_decode(HttpFixture::options()[CURLOPT_POSTFIELDS], true, 512, JSON_THROW_ON_ERROR);

        return $body['filters'];
    }
}
