Changelog
=========

Unreleased
----------

**Added**

- License file.


2.2 (2026-12-14)
----------------

**Upgrade notes**

- PHP is limited to 8.1 - 8.4.
- The package requires `nextras/dbal` instead of `nextras/orm`. Require `nextras/orm` in your application if you use it and got it only through this package.
- Public holidays are corrected: Slovakia without 28 October, without 1 September and 17 November since 2025 and 2026, without 8 May and 15 September in 2026; the United States has the federal holidays and no Easter; the Czech Good Friday since 2016.
- `ago()` returns a future phrase (*za 5 minut*, *in 5 mins.*) for a date in the future, it returned the past one (*před 5 min.*) before.
- `createFromFormat()` keeps microseconds and the timezone or offset parsed from the string. It used to convert the date to the default timezone (or `$timezone`) and drop microseconds.
- `getPublicHolidays()` includes Easter holidays and is sorted by date.
- `PublicHolidayChecker` throws `InvalidConfigurationException` for a configuration file which cannot be read or decoded and for an invalid holiday. A missing file produced a warning and no holidays before.

**Added**

- Public holidays configuration accepts holidays as arrays with keys `date`, `easter` (offset from Easter Sunday), `relative` (e.g. `fourth thursday of november`), `since`, `until` and `except`. The previous format (list of strings) works as before.
- `getPublicHolidays()` has an optional parameter `$year`.
- Future phrases of `ago()` in all languages.
- Added documentation and continuous integration (tests on PHP 8.1 - 8.4, PHPStan, coding standard).

**Fixed**

- `isCurrentMonth()` compared the month name only, so the same month of another year was current.
- `isToday()`, `isYesterday()`, `isTomorrow()`, `isCurrentMonth()` and `isCurrentYear()` compare the date in the default timezone, not in the timezone of the given date.
- Easter is computed without `easter_date()`, which failed for years after 2037 on PHP 8.1 and 8.2 and depended on the `TZ` environment variable.
- Translations: Czech *před 2 lety*, Slovak *september*, English *a few moments ago* and *a year ago*.

**Changed**

- `nette/neon` is a direct dependency, it was required only through `flexsyscz/localization`.
- Autoloading by PSR-4.
- Development files (tests, CI, scripts) are left out of the dist package.
