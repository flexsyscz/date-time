<?php declare(strict_types=1);

namespace Tests\DateTime;

use Flexsyscz\DateTime\InvalidConfigurationException;
use Flexsyscz\DateTime\PublicHolidayChecker;
use Nextras\Dbal\Utils\DateTimeImmutable;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class PublicHolidayCheckerTest extends TestCase
{
	public function testCzech(): void
	{
		$checker = new PublicHolidayChecker;

		Assert::true($checker->check('cs_CZ', new DateTimeImmutable('2026-12-24')));
		Assert::false($checker->check('cs_CZ', new DateTimeImmutable('2026-12-23')));
		Assert::true($checker->check('cs_CZ', new DateTimeImmutable('2026-04-03'))); // Good Friday
		Assert::true($checker->check('cs_CZ', new DateTimeImmutable('2026-04-06'))); // Easter Monday
		Assert::false($checker->check('cs_CZ', new DateTimeImmutable('2015-04-03'))); // Good Friday since 2016
		Assert::true($checker->check('cs_CZ', new DateTimeImmutable('2015-04-06')));
		Assert::false($checker->check(null, new DateTimeImmutable('2026-12-24')));
		Assert::false($checker->check('de_DE', new DateTimeImmutable('2026-12-24')));
	}


	public function testSlovak(): void
	{
		$checker = new PublicHolidayChecker;

		Assert::true($checker->check('sk_SK', new DateTimeImmutable('2025-05-08')));
		Assert::false($checker->check('sk_SK', new DateTimeImmutable('2026-05-08')));
		Assert::true($checker->check('sk_SK', new DateTimeImmutable('2027-05-08')));
		Assert::false($checker->check('sk_SK', new DateTimeImmutable('2026-09-15')));
		Assert::true($checker->check('sk_SK', new DateTimeImmutable('2025-09-01')));
		Assert::false($checker->check('sk_SK', new DateTimeImmutable('2026-09-01')));
		Assert::true($checker->check('sk_SK', new DateTimeImmutable('2024-11-17')));
		Assert::false($checker->check('sk_SK', new DateTimeImmutable('2025-11-17')));
		Assert::false($checker->check('sk_SK', new DateTimeImmutable('2026-10-28')));
		Assert::true($checker->check('sk_SK', new DateTimeImmutable('2026-04-03'))); // Good Friday
	}


	public function testUnitedStates(): void
	{
		$checker = new PublicHolidayChecker;

		Assert::same([
			'2026-01-01',
			'2026-01-19',
			'2026-02-16',
			'2026-05-25',
			'2026-06-19',
			'2026-07-04',
			'2026-09-07',
			'2026-10-12',
			'2026-11-11',
			'2026-11-26',
			'2026-12-25',
		], $this->format($checker->getPublicHolidays('en_US', 2026)));

		Assert::false($checker->check('en_US', new DateTimeImmutable('2020-06-19'))); // Juneteenth since 2021
		Assert::false($checker->check('en_US', new DateTimeImmutable('2026-04-06'))); // no Easter
	}


	public function testEasterOutsideTimestampRange(): void
	{
		$checker = new PublicHolidayChecker;

		Assert::true($checker->check('cs_CZ', new DateTimeImmutable('2040-04-02'))); // Easter Monday
		Assert::true($checker->check('cs_CZ', new DateTimeImmutable('2100-03-29')));
	}


	public function testEasterIgnoresTzEnvironment(): void
	{
		putenv('TZ=Pacific/Kiritimati');
		Assert::true((new PublicHolidayChecker)->check('cs_CZ', new DateTimeImmutable('2024-04-01')));
	}


	public function testGetPublicHolidays(): void
	{
		$checker = new PublicHolidayChecker;

		Assert::same([
			'2026-01-01',
			'2026-04-03',
			'2026-04-06',
			'2026-05-01',
			'2026-05-08',
			'2026-07-05',
			'2026-07-06',
			'2026-09-28',
			'2026-10-28',
			'2026-11-17',
			'2026-12-24',
			'2026-12-25',
			'2026-12-26',
		], $this->format($checker->getPublicHolidays('cs_CZ', 2026)));

		Assert::count(13, $checker->getPublicHolidays('cs_CZ')); // the current year
		Assert::same('00:00:00', $checker->getPublicHolidays('cs_CZ')[0]->format('H:i:s'));
		Assert::same([], $checker->getPublicHolidays('de_DE'));
	}


	public function testCustomConfig(): void
	{
		$checker = new PublicHolidayChecker([
			'legacy' => ['Y-04-01'],
			'custom' => [
				'Y-04-01',
				['date' => 'Y-06-01', 'since' => 2020, 'until' => 2022, 'except' => [2021]],
				['relative' => 'last friday of august'],
				['easter' => 0],
			],
		]);

		Assert::same(['2026-04-01', '2026-04-03', '2026-04-06'], $this->format($checker->getPublicHolidays('legacy', 2026)));
		Assert::same(['2026-04-01', '2026-04-05', '2026-08-28'], $this->format($checker->getPublicHolidays('custom', 2026)));
		Assert::same(
			['2020-04-01', '2020-04-12', '2020-06-01', '2020-08-28'],
			$this->format($checker->getPublicHolidays('custom', 2020)),
		);
		Assert::false($checker->check('custom', new DateTimeImmutable('2021-06-01')));
		Assert::true($checker->check('custom', new DateTimeImmutable('2022-06-01')));
	}


	public function testConfigFile(): void
	{
		$checker = new PublicHolidayChecker(__DIR__ . '/fixtures/publicHolidays.neon');
		Assert::true($checker->check('xx', new DateTimeImmutable('2026-03-15')));
		Assert::true($checker->check('xx', new DateTimeImmutable('2026-04-03'))); // legacy format, Easter added

		Assert::exception(
			fn() => new PublicHolidayChecker(__DIR__ . '/fixtures/missing.neon'),
			InvalidConfigurationException::class,
			"Public holidays configuration '%a%missing.neon' cannot be read.",
		);
	}


	public function testInvalidConfig(): void
	{
		foreach ([
			[123],
			[['since' => 2020]],
			[['date' => 'Y-01-01', 'easter' => 1]],
			[['date' => 'Y-01-01', 'unknown' => 1]],
			[['easter' => 'sunday']],
			[['date' => 'Y-01-01', 'since' => '2020']],
			[['date' => 'Y-01-01', 'except' => 2020]],
			[['relative' => 'nonsense']],
			['nonsense'],
		] as $days) {
			Assert::exception(
				fn() => new PublicHolidayChecker(['xx' => $days]),
				InvalidConfigurationException::class,
				"Invalid public holiday %a% of the language 'xx': %a%",
			);
		}
	}


	/**
	 * @param DateTimeImmutable[] $dates
	 * @return list<string>
	 */
	private function format(array $dates): array
	{
		return array_map(fn(DateTimeImmutable $date): string => $date->format('Y-m-d'), array_values($dates));
	}
}


(new PublicHolidayCheckerTest)->run();
