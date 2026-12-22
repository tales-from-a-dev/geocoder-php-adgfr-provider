# [adresse.data.gouv.fr](https://adresse.data.gouv.fr/) Geocoder provider

[![Tests](https://img.shields.io/github/actions/workflow/status/tales-from-a-dev/geocoder-php-adgfr-provider/provider.yml?label=tests&style=for-the-badge)](https://github.com/tales-from-a-dev/geocoder-php-adgfr-provider/actions/workflows/provider.yml)
![PHP Version](https://img.shields.io/badge/php->=8.2-4f5b93.svg?style=for-the-badge)
[![Packagist Version](https://img.shields.io/packagist/v/tales-from-a-dev/geocoder-php-adgfr-provider?style=for-the-badge)](https://packagist.org/packages/tales-from-a-dev/geocoder-php-adgfr-provider)
[![License](https://img.shields.io/github/license/tales-from-a-dev/geocoder-php-adgfr-provider?style=for-the-badge)](https://github.com/tales-from-a-dev/geocoder-php-adgfr-provider/blob/main/LICENSE)

> [!NOTE]
> [Geocoder PHP](https://github.com/geocoder-php/Geocoder) is a PHP library which helps you build geo-aware applications by providing a powerful abstraction layer for geocoding manipulations.

This is the [adresse.data.gouv.fr](https://adresse.data.gouv.fr/) provider for the PHP Geocoder. It uses the [Géoplateforme geocoding API](https://cartes.gouv.fr/aide/fr/guides-utilisateur/utiliser-les-services-de-la-geoplateforme/geocodage/), which covers France only and needs no API key. It supports forward and reverse geocoding, but not IP addresses.

## Install

```bash
composer require tales-from-a-dev/geocoder-php-adgfr-provider
```

You also need a [PSR-18 HTTP client](https://packagist.org/providers/psr/http-client-implementation) and a [PSR-17 factory](https://packagist.org/providers/psr/http-factory-implementation).

## Usage

```php
use Geocoder\Provider\Adgfr\Adgfr;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;
use Http\Discovery\Psr18ClientDiscovery;

$provider = new Adgfr(Psr18ClientDiscovery::find());

$addresses = $provider->geocodeQuery(GeocodeQuery::create('20 avenue de Ségur, Paris'));
$addresses = $provider->reverseQuery(ReverseQuery::fromCoordinates(48.850699, 2.308628));
```

Results are `AdgfrAddress` objects. On top of the standard Geocoder fields, they expose `getId()`, `getType()`, `getCityCode()` (INSEE code), `getDistrict()` and `getPopulation()`. The last two are nullable.

The API returns at most 50 results, so higher limits are lowered to 50.

See the [Geocoder PHP README file](https://github.com/geocoder-php/Geocoder/blob/master/README.md) for general usage.

### Options

Pass these with `withData()`:

- `type` (forward and reverse): a `Geocoder\Provider\Adgfr\Enum\Type` case or its value (`housenumber`, `street`, `locality` or `municipality`). Anything else throws an `InvalidArgument` exception.
- `postcode` (forward and reverse): restricts the results to a postal code.
- `citycode` (forward and reverse): restricts the results to an INSEE city code.
- `depcode` (forward and reverse): restricts the results to a department code.
- `lat` and `lon` (forward): favour the results closest to this position. Set both.

```php
$query = GeocodeQuery::create('rue de la Paix')
    ->withData('type', 'street')
    ->withData('depcode', '31');
```

> [!NOTE]
> Only the `address` index of the API is supported. Setting `index` to another value, such as `poi` or `parcel`, throws an `UnsupportedOperation` exception.

## Tests

```bash
composer test
```

The tests replay the responses stored in `tests/.cached_responses`. To record a response again, delete its file and run the tests.

## Credits

* [Romain Monteil](https://github.com/ker0x)
* [All contributors](https://github.com/tales-from-a-dev/geocoder-php-adgfr-provider/graphs/contributors)

## License

This library is under the MIT license.  
For the whole copyright, see the [LICENSE](LICENSE) file distributed with this source code.
