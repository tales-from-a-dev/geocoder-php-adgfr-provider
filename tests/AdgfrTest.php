<?php

declare(strict_types=1);

namespace Geocoder\Provider\Adgfr\Tests;

use Geocoder\Exception\InvalidArgument;
use Geocoder\Exception\UnsupportedOperation;
use Geocoder\IntegrationTest\BaseTestCase;
use Geocoder\Model\Address;
use Geocoder\Model\AddressCollection;
use Geocoder\Provider\Adgfr\Adgfr;
use Geocoder\Provider\Adgfr\Enum\Type;
use Geocoder\Provider\Adgfr\Model\AdgfrAddress;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;
use Psr\Http\Message\RequestInterface;

final class AdgfrTest extends BaseTestCase
{
    protected function getCacheDir(): string
    {
        return __DIR__.'/.cached_responses';
    }

    public function testGetName(): void
    {
        $provider = new Adgfr($this->getHttpClient());

        $this->assertSame('adgfr', $provider->getName());
    }

    public function testGeocodeWithRealAddress(): void
    {
        $provider = new Adgfr($this->getHttpClient());
        $results = $provider->geocodeQuery(GeocodeQuery::create('20 avenue de ségur'));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(5, $results);

        /** @var AdgfrAddress $address */
        $address = $results->first();
        $this->assertInstanceOf(Address::class, $address);
        $this->assertEqualsWithDelta(48.850699, $address->getCoordinates()->getLatitude(), 0.00001);
        $this->assertEqualsWithDelta(2.308628, $address->getCoordinates()->getLongitude(), 0.00001);
        $this->assertSame('20', $address->getStreetNumber());
        $this->assertSame('Avenue de Ségur', $address->getStreetName());
        $this->assertSame('75007', $address->getPostalCode());
        $this->assertSame('Paris', $address->getLocality());
        $this->assertSame('FR', $address->getCountry()->getCode());
        $this->assertSame('75107_8909_00020', $address->getId());
        $this->assertSame(Type::HouseNumber, $address->getType());
        $this->assertSame('75107', $address->getCityCode());
        $this->assertSame('Paris 7e Arrondissement', $address->getDistrict());
    }

    public function testGeocodeHouseNumberTypeQuery(): void
    {
        $provider = new Adgfr($this->getHttpClient());
        $results = $provider->geocodeQuery(
            GeocodeQuery::create('20 avenue Kléber, Paris')->withData('type', Type::HouseNumber->value)
        );

        $this->assertInstanceOf(AddressCollection::class, $results);

        /** @var AdgfrAddress $address */
        $address = $results->first();
        $this->assertInstanceOf(Address::class, $address);
        $this->assertSame('20', $address->getStreetNumber());
        $this->assertSame('Avenue Kléber', $address->getStreetName());
        $this->assertSame('75116', $address->getPostalCode());
        $this->assertSame('Paris', $address->getLocality());
    }

    public function testGeocodeStreetTypeQuery(): void
    {
        $provider = new Adgfr($this->getHttpClient());
        $results = $provider->geocodeQuery(
            GeocodeQuery::create('20 avenue Kléber, Paris')->withData('type', Type::Street->value)
        );

        $this->assertInstanceOf(AddressCollection::class, $results);

        /** @var AdgfrAddress $address */
        $address = $results->first();
        $this->assertInstanceOf(Address::class, $address);
        $this->assertNull($address->getStreetNumber());
        $this->assertSame('Avenue Kléber', $address->getStreetName());
        $this->assertSame('75116', $address->getPostalCode());
        $this->assertSame('Paris', $address->getLocality());
    }

    public function testGeocodeLocalityQuery(): void
    {
        $provider = new Adgfr($this->getHttpClient());
        $results = $provider->geocodeQuery(
            GeocodeQuery::create('20 avenue Kléber, Paris')->withData('type', Type::Locality->value)
        );

        $this->assertInstanceOf(AddressCollection::class, $results);

        /** @var AdgfrAddress $address */
        $address = $results->first();
        $this->assertInstanceOf(Address::class, $address);
        $this->assertNull($address->getStreetNumber());
        $this->assertNull($address->getStreetName());
        $this->assertEqualsWithDelta(43.631962, $address->getCoordinates()?->getLatitude(), 0.00001);
        $this->assertEqualsWithDelta(1.380094, $address->getCoordinates()?->getLongitude(), 0.00001);
        $this->assertSame('31700', $address->getPostalCode());
        $this->assertSame('Blagnac', $address->getLocality());
    }

    public function testReverseWithCoordinates(): void
    {
        $provider = new Adgfr($this->getHttpClient());
        $results = $provider->reverseQuery(ReverseQuery::fromCoordinates(48.850699, 2.308628));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(5, $results);

        /** @var AdgfrAddress $result */
        $address = $results->first();
        $this->assertInstanceOf(Address::class, $address);
        $this->assertEqualsWithDelta(48.850699, $address->getCoordinates()?->getLatitude(), 0.00001);
        $this->assertEqualsWithDelta(2.308628, $address->getCoordinates()?->getLongitude(), 0.00001);
        $this->assertSame('20', $address->getStreetNumber());
        $this->assertSame('Avenue de Ségur', $address->getStreetName());
        $this->assertSame('75007', $address->getPostalCode());
        $this->assertSame('Paris', $address->getLocality());
        $this->assertSame('FR', $address->getCountry()->getCode());
    }

    public function testReverseStreetUsesNameAsStreetName(): void
    {
        $body = <<<'JSON'
            {"features": [{"geometry": {"coordinates": [2.308628, 48.850699]}, "properties": {"type": "street", "name": "Avenue de Ségur", "postcode": "75007", "citycode": "75107", "city": "Paris", "id": "75107_8909"}}]}
            JSON;
        $provider = new Adgfr($this->getMockedHttpClient($body));

        $results = $provider->reverseQuery(ReverseQuery::fromCoordinates(48.850699, 2.308628));

        $this->assertSame('Avenue de Ségur', $results->first()->getStreetName());
    }

    public function testGeocodeLimitIsCapped(): void
    {
        $params = [];
        $provider = $this->createProviderCapturingParams($params);
        $query = GeocodeQuery::create('paris')->withLimit(100);

        $provider->geocodeQuery($query);

        $this->assertSame('50', $params['limit']);
    }

    public function testReverseLimitIsCapped(): void
    {
        $params = [];
        $provider = $this->createProviderCapturingParams($params);
        $query = ReverseQuery::fromCoordinates(48.850699, 2.308628)->withLimit(100);

        $provider->reverseQuery($query);

        $this->assertSame('50', $params['limit']);
    }

    public function testReverseForwardsDepcode(): void
    {
        $params = [];
        $provider = $this->createProviderCapturingParams($params);
        $query = ReverseQuery::fromCoordinates(48.850699, 2.308628)->withData('depcode', '31');

        $provider->reverseQuery($query);

        $this->assertSame('31', $params['depcode']);
    }

    public function testGeocodeWithUnsupportedIndex(): void
    {
        $provider = new Adgfr($this->getMockedHttpClient());
        $query = GeocodeQuery::create('mairie blagnac')->withData('index', 'poi');

        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Adgfr provider only supports the "address" index.');

        $provider->geocodeQuery($query);
    }

    public function testReverseWithUnsupportedIndex(): void
    {
        $provider = new Adgfr($this->getMockedHttpClient());
        $query = ReverseQuery::fromCoordinates(48.850699, 2.308628)->withData('index', 'parcel');

        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Adgfr provider only supports the "address" index.');

        $provider->reverseQuery($query);
    }

    /**
     * @dataProvider provideTypes
     */
    public function testGeocodeForwardsType(string|Type $type): void
    {
        $params = [];
        $provider = $this->createProviderCapturingParams($params);
        $query = GeocodeQuery::create('paris')->withData('type', $type);

        $provider->geocodeQuery($query);

        $this->assertSame('street', $params['type']);
    }

    /**
     * @dataProvider provideTypes
     */
    public function testReverseForwardsType(string|Type $type): void
    {
        $params = [];
        $provider = $this->createProviderCapturingParams($params);
        $query = ReverseQuery::fromCoordinates(48.850699, 2.308628)->withData('type', $type);

        $provider->reverseQuery($query);

        $this->assertSame('street', $params['type']);
    }

    /**
     * @return iterable<string, array{string|Type}>
     */
    public static function provideTypes(): iterable
    {
        yield 'string' => ['street'];
        yield 'enum' => [Type::Street];
    }

    /**
     * @dataProvider provideInvalidTypes
     */
    public function testGeocodeWithInvalidType(mixed $type): void
    {
        $provider = new Adgfr($this->getMockedHttpClient());
        $query = GeocodeQuery::create('paris')->withData('type', $type);

        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('The "type" option must be');

        $provider->geocodeQuery($query);
    }

    /**
     * @dataProvider provideInvalidTypes
     */
    public function testReverseWithInvalidType(mixed $type): void
    {
        $provider = new Adgfr($this->getMockedHttpClient());
        $query = ReverseQuery::fromCoordinates(48.850699, 2.308628)->withData('type', $type);

        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('The "type" option must be');

        $provider->reverseQuery($query);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideInvalidTypes(): iterable
    {
        yield 'unknown value' => ['steet'];
        yield 'empty string' => [''];
        yield 'not a string' => [1];
    }

    /**
     * @param array<string, string> $params
     */
    private function createProviderCapturingParams(array &$params): Adgfr
    {
        $httpClient = $this->getMockedHttpClientCallback(
            static function (RequestInterface $request) use (&$params): string {
                parse_str($request->getUri()->getQuery(), $params);

                return '{"features": []}';
            }
        );

        return new Adgfr($httpClient);
    }

    public function testGeocodeWithLocalhostIPv4(): void
    {
        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Adgfr provider does not support IP addresses.');

        $provider = new Adgfr($this->getMockedHttpClient());
        $provider->geocodeQuery(GeocodeQuery::create('127.0.0.1'));
    }

    public function testGeocodeWithRealIPv6(): void
    {
        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Adgfr provider does not support IP addresses.');

        $provider = new Adgfr($this->getMockedHttpClient());
        $provider->geocodeQuery(GeocodeQuery::create('::ffff:88.188.221.14'));
    }

    public function testGeocodeWithEmptyQuery(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Geocode query cannot be empty');

        $provider = new Adgfr($this->getMockedHttpClient());
        $provider->geocodeQuery(GeocodeQuery::create(''));
    }
}
