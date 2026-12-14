Flexsys Date Time
=================

Date and time formatting with translations (Czech, Slovak, English) and public holidays for PHP (Nette) web applications.

Requirements
------------

- PHP 8.1 - 8.4 with the `calendar` extension
- [flexsyscz/localization](https://github.com/flexsyscz/localization) 2.x

Installation
------------

```sh
composer require flexsyscz/date-time
```

Register the services, e.g. in `services.neon`. The translator is injected by `injectTranslator()` of the `TranslatedComponent` trait, the translations are in `src/translations/`.

```neon
services:
	- Flexsyscz\DateTime\PublicHolidayChecker
	- Flexsyscz\DateTime\DateTimeProvider
```

The date and time formats can be changed (formats of `date()`, the common ones are in the enum `DateTimeFormat`):

```neon
services:
	- Flexsyscz\DateTime\DateTimeProvider(formatDate: 'Y-m-d', formatTime: 'H:i:s')
```

Usage
-----

```php
$now = DateTimeProvider::now(); // Nextras\Dbal\Utils\DateTimeImmutable
$date = DateTimeProvider::createFromFormat('Y-m-d', '2026-12-24'); // false when invalid

$provider->format($date);      // 24. 12. 2026 08:15
$provider->formatDate($date);  // 24. 12. 2026
$provider->formatTime($date);  // 08:15
$provider->formatDay($date);   // čtvrtek
$provider->formatMonth($date); // prosinec
$provider->ago($date);         // před 5 min., za 3 dny

$provider->isToday($date);     // also isYesterday(), isTomorrow(), isCurrentMonth(), isCurrentYear(), isPast(), isFuture()
$provider->isWeekend($date);
$provider->isPublicHoliday($date); // by the current language of the translator
```

`isToday()`, `isYesterday()`, `isTomorrow()`, `isCurrentMonth()` and `isCurrentYear()` compare the date in the default timezone.

Public holidays
---------------

`PublicHolidayChecker` knows the days off in the Czech Republic (`cs_CZ`), Slovakia (`sk_SK`) and the federal holidays of the United States (`en_US`, without the observed days of holidays falling on a weekend) since 2000.

```php
$checker->check('cs_CZ', $date);
$checker->getPublicHolidays('cs_CZ', 2027); // sorted dates, the current year by default
```

Your own configuration can be passed as an array or a path to a NEON file. Each language has a list of holidays:

```neon
cs_CZ:
	- 'Y-01-01'                                  # fixed date in the format of date()
	- {easter: -2, since: 2016}                  # offset in days from Easter Sunday
	- {relative: 'fourth thursday of november'}  # relative format applied to January 1
	- {date: 'Y-05-08', until: 2030, except: [2026]}
```

`since` and `until` are years (inclusive), `except` is a list of years. A language listing only strings (the format of version 2.1) gets Good Friday and Easter Monday automatically.
