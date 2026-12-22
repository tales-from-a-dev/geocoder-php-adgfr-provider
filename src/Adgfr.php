<?php

declare(strict_types=1);

namespace Geocoder\Provider\Adgfr;

use Geocoder\Collection;
use Geocoder\Exception\InvalidArgument;
use Geocoder\Exception\InvalidServerResponse;
use Geocoder\Exception\UnsupportedOperation;
use Geocoder\Http\Provider\AbstractHttpProvider;
use Geocoder\Location;
use Geocoder\Model\AddressBuilder;
use Geocoder\Model\AddressCollection;
use Geocoder\Provider\Adgfr\Enum\Type;
use Geocoder\Provider\Adgfr\Model\AdgfrAddress;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;

final class Adgfr extends AbstractHttpProvider
{
    final public const PROVIDER_NAME = 'adgfr';
    final public const API_URL = 'https://data.geopf.fr/geocodage';

    private const INDEX_ADDRESS = 'address';
    private const MAX_LIMIT = 50;

    public function geocodeQuery(GeocodeQuery $query): Collection
    {
        // This API doesn't handle IPs
        if (filter_var($query->getText(), \FILTER_VALIDATE_IP)) {
            throw new UnsupportedOperation('The Adgfr provider does not support IP addresses.');
        }

        $url = \sprintf(
            '%s/search/?%s',
            self::API_URL,
            http_build_query([
                'q' => $query->getText(),
                'index' => $this->getIndex($query),
                'limit' => min($query->getLimit(), self::MAX_LIMIT),
                'lat' => $query->getData('lat'),
                'lon' => $query->getData('lon'),
                'postcode' => $query->getData('postcode'),
                'citycode' => $query->getData('citycode'),
                'depcode' => $query->getData('depcode'),
                'type' => $this->getType($query),
            ], '', '&', \PHP_QUERY_RFC3986)
        );

        return $this->executeQuery($url);
    }

    public function reverseQuery(ReverseQuery $query): Collection
    {
        $coordinates = $query->getCoordinates();

        $url = \sprintf(
            '%s/reverse/?%s',
            self::API_URL,
            http_build_query([
                'lat' => $coordinates->getLatitude(),
                'lon' => $coordinates->getLongitude(),
                'index' => $this->getIndex($query),
                'limit' => min($query->getLimit(), self::MAX_LIMIT),
                'postcode' => $query->getData('postcode'),
                'citycode' => $query->getData('citycode'),
                'depcode' => $query->getData('depcode'),
                'type' => $this->getType($query),
            ], '', '&', \PHP_QUERY_RFC3986)
        );

        return $this->executeQuery($url);
    }

    public function getName(): string
    {
        return self::PROVIDER_NAME;
    }

    private function getIndex(GeocodeQuery|ReverseQuery $query): ?string
    {
        $index = $query->getData('index');

        if (null !== $index && self::INDEX_ADDRESS !== $index) {
            throw new UnsupportedOperation('The Adgfr provider only supports the "address" index.');
        }

        return $index;
    }

    private function getType(GeocodeQuery|ReverseQuery $query): ?string
    {
        $type = $query->getData('type');

        if (null === $type || $type instanceof Type) {
            return $type?->value;
        }

        if (!\is_string($type) || null === Type::tryFrom($type)) {
            throw new InvalidArgument(\sprintf('The "type" option must be a "%s" case or one of "%s".', Type::class, implode('", "', array_column(Type::cases(), 'value'))));
        }

        return $type;
    }

    private function executeQuery(string $url): AddressCollection
    {
        $content = $this->getParsedResponse($this->getRequest($url));

        $json = json_decode($content, false, 512, \JSON_THROW_ON_ERROR);

        if (!$json instanceof \stdClass) {
            throw InvalidServerResponse::create($url);
        }

        $results = [];
        foreach ($json->features as $feature) {
            $results[] = $this->jsonResultToLocation($feature);
        }

        return new AddressCollection($results);
    }

    private function jsonResultToLocation(\stdClass $feature): Location
    {
        [$longitude, $latitude] = $feature->geometry->coordinates;
        $streetName = Type::Street->value === $feature->properties->type ? $feature->properties->name : null;

        $builder = new AddressBuilder($this->getName());
        $builder
            ->setCoordinates($latitude, $longitude)
            ->setStreetNumber($feature->properties->housenumber ?? null)
            ->setStreetName($feature->properties->street ?? $streetName)
            ->setPostalCode($feature->properties->postcode ?? null)
            ->setLocality($feature->properties->city ?? null)
            ->setCountry('France')
            ->setCountryCode('FR')
        ;

        /** @var AdgfrAddress $location */
        $location = $builder->build(AdgfrAddress::class);
        $location = $location->withType($feature->properties->type);
        $location = $location->withId($feature->properties->id);
        $location = $location->withCityCode($feature->properties->citycode);
        $location = $location->withDistrict($feature->properties->district ?? null);
        $location = $location->withPopulation($feature->properties->population ?? null);

        return $location;
    }
}
