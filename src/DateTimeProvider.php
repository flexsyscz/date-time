<?php declare(strict_types=1);

namespace Flexsyscz\DateTime;

use DateTimeImmutable as DateTimeImmutableNative;
use DateTimeZone;
use Flexsyscz\Localization\Translations\TranslatedComponent;
use Nette\Utils\Strings;
use Nextras\Dbal\Utils\DateTimeImmutable;


class DateTimeProvider
{
	use TranslatedComponent;

	/** @var string[] */
	private array $locale;

	private PublicHolidayChecker $publicHolidayChecker;


	public function __construct(
		PublicHolidayChecker $publicHolidayChecker,
		?string $formatDate = null,
		?string $formatTime = null,
	) {
		$this->publicHolidayChecker = $publicHolidayChecker;

		$this->locale['date'] = $formatDate ?? DateTimeFormat::Date->value;
		$this->locale['time'] = $formatTime ?? DateTimeFormat::TimeWoSecs->value;
	}


	public static function now(): DateTimeImmutable
	{
		return new DateTimeImmutable;
	}


	/**
	 * Like the native createFromFormat(), keeps microseconds and the timezone or offset of the string.
	 * The format 'c' accepts any format supported by the constructor and throws an exception instead of returning false.
	 * @throws InvalidDateTimeException
	 */
	public static function createFromFormat(string $format, string $datetime, ?DateTimeZone $timezone = null): DateTimeImmutable|false
	{
		if ($format === 'c') {
			try {
				return new DateTimeImmutable($datetime, $timezone);
			} catch (\Throwable $e) {
				throw new InvalidDateTimeException('Invalid datetime format', 0, $e);
			}
		}

		$datetimeObject = DateTimeImmutableNative::createFromFormat($format, $datetime, $timezone);
		return $datetimeObject instanceof DateTimeImmutableNative
			? DateTimeImmutable::createFromInterface($datetimeObject)
			: false;
	}


	public function ago(DateTimeImmutableNative $ago): string
	{
		$params = [
			'y' => 'year',
			'm' => 'month',
			'w' => 'week',
			'd' => 'day',
			'h' => 'hour',
			'i' => 'minute',
			's' => 'second',
		];

		$diff = self::now()->diff($ago);
		$prefix = $diff->invert ? 'ago' : 'in'; // invert is set for a date in the past
		$values = [];
		foreach ($params as $k => $n) {
			if ($k === 'w') {
				$values[$n] = (int) (floor($diff->d / 7));
			} else {
				$values[$n] = $diff->$k ?? 0;
			}
		}

		foreach ($values as $n => $v) {
			if ($v > 0) {
				return $this->translatorNamespace->translate(sprintf('%s.%s', $prefix, $n), $v);
			}
		}

		return $this->translatorNamespace->translate('ago.justNow');
	}


	public function format(DateTimeImmutableNative $dateTime): string
	{
		return $dateTime->format(sprintf('%s %s', $this->locale['date'], $this->locale['time']));
	}


	public function formatDate(DateTimeImmutableNative $dateTime): string
	{
		return $dateTime->format($this->locale['date']);
	}


	public function formatTime(DateTimeImmutableNative $dateTime): string
	{
		return $dateTime->format($this->locale['time']);
	}


	public function formatMonth(DateTimeImmutableNative $dateTime): string
	{
		return $this->translatorNamespace->translate(sprintf('months.%s', Strings::lower($dateTime->format('F'))));
	}


	public function formatDay(DateTimeImmutableNative $dateTime): string
	{
		return $this->translatorNamespace->translate(sprintf('days.%s', Strings::lower($dateTime->format('l'))));
	}


	/**
	 * @param callable(DateTimeImmutableNative): string $callback
	 */
	public function formatCallback(DateTimeImmutableNative $dateTime, callable $callback): string
	{
		return $callback($dateTime);
	}


	public function isToday(DateTimeImmutableNative $dateTime): bool
	{
		return self::isSameAsNow($dateTime, 'Y-m-d');
	}


	public function isYesterday(DateTimeImmutableNative $dateTime): bool
	{
		return self::isSameAsNow($dateTime, 'Y-m-d', -1);
	}


	public function isTomorrow(DateTimeImmutableNative $dateTime): bool
	{
		return self::isSameAsNow($dateTime, 'Y-m-d', 1);
	}


	public function isCurrentMonth(DateTimeImmutableNative $dateTime): bool
	{
		return self::isSameAsNow($dateTime, 'Y-m');
	}


	public function isCurrentYear(DateTimeImmutableNative $dateTime): bool
	{
		return self::isSameAsNow($dateTime, 'Y');
	}


	public function isPast(DateTimeImmutableNative $dateTime): bool
	{
		return self::now() > $dateTime;
	}


	public function isFuture(DateTimeImmutableNative $dateTime): bool
	{
		return self::now() < $dateTime;
	}


	public function isPublicHoliday(DateTimeImmutableNative $dateTime): bool
	{
		return $this->publicHolidayChecker->check($this->translatorNamespace->translator->getLanguage(), $dateTime);
	}


	public function isWeekend(DateTimeImmutableNative $dateTime): bool
	{
		return (int) ($dateTime->format('N')) >= 6;
	}


	/**
	 * Compares the date in the timezone of now(), i.e. the default one.
	 */
	private static function isSameAsNow(DateTimeImmutableNative $dateTime, string $mask, int $days = 0): bool
	{
		$now = self::now();
		if ($days !== 0) {
			$interval = new \DateInterval(sprintf('P%dD', abs($days)));
			$now = $days > 0 ? $now->add($interval) : $now->sub($interval);
		}

		return $now->format($mask) === $dateTime->setTimezone($now->getTimezone())->format($mask);
	}
}
