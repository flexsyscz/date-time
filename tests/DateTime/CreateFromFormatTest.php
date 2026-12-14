<?php declare(strict_types=1);

namespace Tests\DateTime;

use DateTimeZone;
use Flexsyscz\DateTime\DateTimeProvider;
use Flexsyscz\DateTime\InvalidDateTimeException;
use Nextras\Dbal\Utils\DateTimeImmutable;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class CreateFromFormatTest extends TestCase
{
	public function testFormat(): void
	{
		$date = DateTimeProvider::createFromFormat('Y-m-d H:i:s', '2024-06-01 12:30:00');
		Assert::type(DateTimeImmutable::class, $date);
		Assert::same('2024-06-01T12:30:00+02:00', (string) $date);

		Assert::false(DateTimeProvider::createFromFormat('Y-m-d', 'nonsense'));
	}


	public function testKeepsMicrosecondsAndOffset(): void
	{
		$date = DateTimeProvider::createFromFormat('Y-m-d H:i:s.u P', '2024-06-01 12:00:00.123456 +05:00');
		Assert::same('2024-06-01 12:00:00.123456 +05:00', $date ? $date->format('Y-m-d H:i:s.u P') : null);
	}


	public function testTimezone(): void
	{
		$date = DateTimeProvider::createFromFormat('Y-m-d H:i', '2024-06-01 12:00', new DateTimeZone('UTC'));
		Assert::same('2024-06-01T12:00:00+00:00', (string) $date);

		$date = DateTimeProvider::createFromFormat('c', '2024-06-01 12:00', new DateTimeZone('UTC'));
		Assert::same('2024-06-01T12:00:00+00:00', (string) $date);
	}


	public function testIso(): void
	{
		Assert::same('2024-06-01T12:00:00+05:00', (string) DateTimeProvider::createFromFormat('c', '2024-06-01T12:00:00+05:00'));

		Assert::exception(
			fn() => DateTimeProvider::createFromFormat('c', 'nonsense'),
			InvalidDateTimeException::class,
			'Invalid datetime format',
		);
	}
}


(new CreateFromFormatTest)->run();
