<?php declare(strict_types=1);

namespace Flexsyscz\DateTime;

use DateTimeImmutable as DateTimeImmutableNative;
use Nette\Neon\Exception as NeonException;
use Nette\Neon\Neon;
use Nextras\Dbal\Utils\DateTimeImmutable;


/**
 * Public holidays (days off) per language. The configuration maps a language to a list of holidays:
 *
 * - a string is a fixed date in the format of date(), e.g. 'Y-12-24';
 * - an array has exactly one of the keys `date` (as the string above), `easter` (offset in days from Easter Sunday)
 *   or `relative` (relative format applied to January 1, e.g. 'fourth thursday of november'),
 *   and optional keys `since` and `until` (years, inclusive) and `except` (list of years).
 *
 * A language listing only strings (the format of version 2.1) gets Good Friday and Easter Monday automatically.
 */
final class PublicHolidayChecker
{
	private const LegacyEaster = [-2, 1];

	/** @var array<string, list<array{type: string, value: string|int, since: ?int, until: ?int, except: list<int>}>> */
	private array $rules = [];

	/** @var array<string, array<int, array<string, DateTimeImmutable>>> */
	private array $cache = [];


	/**
	 * @param string|array<mixed>|null $customConfig path to a NEON file or the configuration itself, null for the bundled one
	 * @throws InvalidConfigurationException
	 */
	public function __construct(string|array|null $customConfig = null)
	{
		$config = is_array($customConfig)
			? $customConfig
			: $this->load($customConfig ?? __DIR__ . '/config/publicHolidays.neon');

		foreach ($config as $language => $days) {
			$days = is_array($days) ? $days : [$days];
			$legacy = true;
			$this->rules[(string) $language] = [];
			foreach ($days as $day) {
				$legacy = $legacy && is_string($day);
				$this->rules[(string) $language][] = $this->parseRule((string) $language, $day);
			}

			if ($legacy) {
				foreach (self::LegacyEaster as $offset) {
					$this->rules[(string) $language][] = [
						'type' => 'easter',
						'value' => $offset,
						'since' => null,
						'until' => null,
						'except' => [],
					];
				}
			}
		}
	}


	public function check(?string $language, DateTimeImmutableNative $dateTime): bool
	{
		if ($language === null || !isset($this->rules[$language])) {
			return false;
		}

		$holidays = $this->getHolidaysOfYear($language, (int) $dateTime->format('Y'));
		return isset($holidays[$dateTime->format('m-d')]);
	}


	/**
	 * Public holidays of the year (the current one by default) sorted by date, at midnight in the default timezone.
	 * @return DateTimeImmutable[]
	 */
	public function getPublicHolidays(string $language, ?int $year = null): array
	{
		if (!isset($this->rules[$language])) {
			return [];
		}

		return array_values($this->getHolidaysOfYear($language, $year ?? (int) date('Y')));
	}


	/**
	 * @return array<string, DateTimeImmutable> indexed by 'm-d', sorted
	 */
	private function getHolidaysOfYear(string $language, int $year): array
	{
		if (!isset($this->cache[$language][$year])) {
			$holidays = [];
			foreach ($this->rules[$language] as $rule) {
				if (($rule['since'] !== null && $year < $rule['since'])
					|| ($rule['until'] !== null && $year > $rule['until'])
					|| in_array($year, $rule['except'], true)
				) {
					continue;
				}

				$date = $this->resolve($rule['type'], $rule['value'], $year);
				$holidays[$date->format('m-d')] = $date;
			}

			ksort($holidays);
			$this->cache[$language][$year] = $holidays;
		}

		return $this->cache[$language][$year];
	}


	private function resolve(string $type, string|int $value, int $year): DateTimeImmutable
	{
		$base = new DateTimeImmutable(sprintf('%04d-01-01', $year));
		if ($type === 'date') {
			return new DateTimeImmutable($base->format((string) $value));
		} elseif ($type === 'easter') {
			return $base->setDate($year, 3, 21 + easter_days($year) + (int) $value); // the day overflows to April
		}

		$timestamp = strtotime((string) $value, $base->getTimestamp());
		if ($timestamp === false) {
			throw new InvalidConfigurationException(sprintf("Unable to resolve the public holiday '%s' in %d.", $value, $year));
		}

		return $base->setTimestamp($timestamp);
	}


	/**
	 * @return array<mixed>
	 */
	private function load(string $file): array
	{
		$content = is_file($file) ? file_get_contents($file) : false;
		if ($content === false) {
			throw new InvalidConfigurationException(sprintf("Public holidays configuration '%s' cannot be read.", $file));
		}

		try {
			$config = Neon::decode($content);
		} catch (NeonException $e) {
			throw new InvalidConfigurationException(
				sprintf("Public holidays configuration '%s' is not valid NEON: %s", $file, $e->getMessage()),
				previous: $e,
			);
		}

		return is_array($config) ? $config : [];
	}


	/**
	 * @return array{type: string, value: string|int, since: ?int, until: ?int, except: list<int>}
	 */
	private function parseRule(string $language, mixed $day): array
	{
		$invalid = fn(string $reason) => new InvalidConfigurationException(sprintf(
			"Invalid public holiday %s of the language '%s': %s",
			json_encode($day, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
			$language,
			$reason,
		));

		if (is_string($day)) {
			$day = ['date' => $day];
		} elseif (!is_array($day)) {
			throw $invalid('expected a string or an array');
		}

		$types = array_values(array_intersect(['date', 'easter', 'relative'], array_keys($day)));
		if (count($types) !== 1) {
			throw $invalid('expected exactly one of the keys date, easter, relative');
		}

		$unknown = array_diff(array_keys($day), ['date', 'easter', 'relative', 'since', 'until', 'except']);
		if ($unknown) {
			throw $invalid(sprintf('unknown key %s', implode(', ', $unknown)));
		}

		$type = $types[0];
		$value = $day[$type];
		if ($type === 'easter') {
			if (!is_int($value)) {
				throw $invalid("the value of 'easter' must be an integer");
			}
		} elseif (!is_string($value)) {
			throw $invalid(sprintf("the value of '%s' must be a string", $type));
		}

		$since = $day['since'] ?? null;
		$until = $day['until'] ?? null;
		$except = $day['except'] ?? [];
		if (($since !== null && !is_int($since)) || ($until !== null && !is_int($until))) {
			throw $invalid('since and until must be years');
		}

		if (!is_array($except) || !array_is_list($except) || array_filter($except, fn($year) => !is_int($year))) {
			throw $invalid('except must be a list of years');
		}

		/** @var list<int> $except */
		try {
			$this->resolve($type, $value, (int) date('Y'));
		} catch (\Throwable $e) {
			throw $invalid($e->getMessage());
		}

		return ['type' => $type, 'value' => $value, 'since' => $since, 'until' => $until, 'except' => $except];
	}
}
