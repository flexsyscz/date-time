<?php declare(strict_types=1);

namespace Tests\DateTime;

use DateTimeZone;
use Flexsyscz\DateTime\DateTimeFormat;
use Flexsyscz\DateTime\DateTimeProvider;
use Flexsyscz\DateTime\PublicHolidayChecker;
use Flexsyscz\FileSystem\Directories\AppDirectory;
use Flexsyscz\FileSystem\Directories\DocumentRoot;
use Flexsyscz\Localization;
use Flexsyscz\Localization\Translations\Configurator;
use Nextras\Dbal\Utils\DateTimeImmutable;
use Tester\Assert;
use Tester\TestCase;
use Tests\Resources\SupportedLanguages;
use Tracy\Logger;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class DateTimeProviderTest extends TestCase
{
	/**
	 * Offsets from now for ago(). Months and years are given in days, so the result does not depend on the current date
	 * (e.g. '-1 month' on March 31 is only 28 days back).
	 */
	private const AgoOffsets = [
		'',
		'-1 second',
		'-2 seconds',
		'-3 seconds',
		'-5 seconds',
		'-1 minute',
		'-4 minutes',
		'-1 hour',
		'-2 hours',
		'-1 day',
		'-2 days',
		'-5 days',
		'-1 week',
		'-2 weeks',
		'-40 days',
		'-70 days',
		'-400 days',
		'-800 days',
	];

	/** Future offsets, with a margin because now() in ago() is a moment later than the tested date. */
	private const InOffsets = [
		'+1 second +500 msec',
		'+5 seconds +500 msec',
		'+1 minute +30 seconds',
		'+4 minutes +30 seconds',
		'+1 hour +1 minute',
		'+2 hours +1 minute',
		'+1 day +1 hour',
		'+2 days +1 hour',
		'+3 days +1 hour',
		'+5 days +1 hour',
		'+1 week +1 hour',
		'+3 weeks +1 hour',
		'+40 days',
		'+100 days',
		'+400 days',
		'+1900 days',
	];

	private Localization\Translations\Translator $translator;
	private DateTimeProvider $dateTimeProvider;


	public function setUp(): void
	{
		$this->dateTimeProvider = $this->createProvider(new PublicHolidayChecker);
	}


	public function testLanguageCs(): void
	{
		$this->translator->setLanguage(SupportedLanguages::Czech);
		$this->assertCommon('středa', 'říjen');

		$b = $this->date(2020, 10, 28, 16, 8);
		Assert::true($this->dateTimeProvider->isPublicHoliday($b));

		$this->assertAgo([
			'právě teď',
			'před chvílí',
			'před chvílí',
			'před 3 sek.',
			'před 5 sek.',
			'před minutou',
			'před 4 min.',
			'před hodinou',
			'před 2 hod.',
			'včera',
			'předevčírem',
			'před 5 dny',
			'před týdnem',
			'před 2 týdny',
			'před měsícem',
			'před 2 měsíci',
			'před rokem',
			'před 2 lety',
		], [
			'za chvíli',
			'za 5 sek.',
			'za minutu',
			'za 4 min.',
			'za hodinu',
			'za 2 hod.',
			'zítra',
			'pozítří',
			'za 3 dny',
			'za 5 dní',
			'za týden',
			'za 3 týdny',
			'za měsíc',
			'za 3 měsíce',
			'za rok',
			'za 5 let',
		]);
	}


	public function testLanguageEn(): void
	{
		$this->translator->setLanguage(SupportedLanguages::English);
		$this->assertCommon('wednesday', 'october');

		Assert::true($this->dateTimeProvider->isPublicHoliday($this->date(2020, 1, 1)));
		Assert::true($this->dateTimeProvider->isPublicHoliday($this->date(2026, 11, 26))); // Thanksgiving
		Assert::false($this->dateTimeProvider->isPublicHoliday($this->date(2026, 4, 3))); // Good Friday is not a federal holiday

		$this->assertAgo([
			'just now',
			'a few moments ago',
			'a few moments ago',
			'3 secs. ago',
			'5 secs. ago',
			'a minute ago',
			'4 mins. ago',
			'an hour ago',
			'2 hrs. ago',
			'yesterday',
			'2 days ago',
			'5 days ago',
			'a week ago',
			'2 weeks ago',
			'a month ago',
			'2 months ago',
			'a year ago',
			'2 years ago',
		], [
			'in a few moments',
			'in 5 secs.',
			'in a minute',
			'in 4 mins.',
			'in an hour',
			'in 2 hrs.',
			'tomorrow',
			'in 2 days',
			'in 3 days',
			'in 5 days',
			'in a week',
			'in 3 weeks',
			'in a month',
			'in 3 months',
			'in a year',
			'in 5 years',
		]);
	}


	public function testLanguageSk(): void
	{
		$this->translator->setLanguage(SupportedLanguages::Slovak);
		$this->assertCommon('streda', 'október');

		Assert::false($this->dateTimeProvider->isPublicHoliday($this->date(2020, 10, 28))); // a state holiday, not a day off
		Assert::true($this->dateTimeProvider->isPublicHoliday($this->date(2020, 9, 1)));
		Assert::false($this->dateTimeProvider->isPublicHoliday($this->date(2026, 9, 1)));

		$this->assertAgo([
			'práve teraz',
			'pred chvíľou',
			'pred chvíľou',
			'pred 3 sek.',
			'pred 5 sek.',
			'pred minútou',
			'pred 4 min.',
			'pred hodinou',
			'pred 2 hod.',
			'včera',
			'predvčerom',
			'pred 5 dňami',
			'pred týždňom',
			'pred 2 týždňami',
			'pred mesiacom',
			'pred 2 mesiacmi',
			'pred rokom',
			'pred 2 rokmi',
		], [
			'o chvíľu',
			'o 5 sek.',
			'o minútu',
			'o 4 min.',
			'o hodinu',
			'o 2 hod.',
			'zajtra',
			'pozajtra',
			'o 3 dni',
			'o 5 dní',
			'o týždeň',
			'o 3 týždne',
			'o mesiac',
			'o 3 mesiace',
			'o rok',
			'o 5 rokov',
		]);
	}


	public function testCustomConfig(): void
	{
		$dateTimeProvider = $this->createProvider(
			new PublicHolidayChecker(['cs_CZ' => ['Y-04-01']]),
			DateTimeFormat::Ymd->value,
			DateTimeFormat::Time->value,
		);

		$b = $this->date(2020, 4, 1, 22, 15, 36);
		Assert::equal('2020-04-01 22:15:36', $dateTimeProvider->format($b));
		Assert::true($dateTimeProvider->isPublicHoliday($b));

		// the configuration of version 2.1 gets Easter automatically
		Assert::true($dateTimeProvider->isPublicHoliday($this->date(2022, 4, 15))); // Good Friday
		Assert::true($dateTimeProvider->isPublicHoliday($this->date(2022, 4, 18))); // Easter Monday

		$this->translator->setLanguage(SupportedLanguages::Slovak);
		Assert::false($dateTimeProvider->isPublicHoliday($b)); // sk_SK not defined
	}


	public function testCurrentPeriodIgnoresOtherYears(): void
	{
		$sameMonthLastYear = DateTimeProvider::now()->modify('-1 year');
		Assert::false($this->dateTimeProvider->isCurrentMonth($sameMonthLastYear));
		Assert::false($this->dateTimeProvider->isCurrentYear($sameMonthLastYear));
	}


	public function testComparesInDefaultTimezone(): void
	{
		$tz = new DateTimeZone('Pacific/Kiritimati'); // UTC+14, always a different calendar day than Prague around noon
		$today = (new DateTimeImmutable('today 12:00'))->setTimezone($tz);
		Assert::notSame((new DateTimeImmutable('today'))->format('Y-m-d'), $today->format('Y-m-d'));

		Assert::true($this->dateTimeProvider->isToday($today));
		Assert::true($this->dateTimeProvider->isYesterday((new DateTimeImmutable('yesterday 12:00'))->setTimezone($tz)));
		Assert::true($this->dateTimeProvider->isTomorrow((new DateTimeImmutable('tomorrow 12:00'))->setTimezone($tz)));
	}


	public function testFormatCallback(): void
	{
		Assert::same('2020', $this->dateTimeProvider->formatCallback(
			$this->date(2020, 1, 1),
			fn(\DateTimeImmutable $date): string => $date->format('Y'),
		));
	}


	private function assertCommon(string $wednesday, string $october): void
	{
		$dateTimeProvider = $this->dateTimeProvider;
		$a = new DateTimeImmutable;
		$b = $this->date(2020, 10, 28, 16, 8);

		Assert::equal('28. 10. 2020 16:08', $dateTimeProvider->format($b));
		Assert::equal('28. 10. 2020', $dateTimeProvider->formatDate($b));
		Assert::equal('16:08', $dateTimeProvider->formatTime($b));
		Assert::equal($wednesday, $dateTimeProvider->formatDay($b));
		Assert::equal($october, $dateTimeProvider->formatMonth($b));

		Assert::true($dateTimeProvider->isToday($a));
		Assert::false($dateTimeProvider->isToday($b));
		Assert::true($dateTimeProvider->isYesterday($a->modify('-1 day')));
		Assert::true($dateTimeProvider->isTomorrow($a->modify('+1 day')));

		Assert::true($dateTimeProvider->isPast($a->modify('-1 month')));
		Assert::true($dateTimeProvider->isFuture($a->modify('+1 month')));

		Assert::false($dateTimeProvider->isWeekend($b));
		Assert::true($dateTimeProvider->isWeekend($b->modify('+3 days'))); // saturday 31. 10. 2020

		Assert::true($dateTimeProvider->isCurrentMonth($a));
		Assert::false($dateTimeProvider->isCurrentMonth($a->modify('-40 days')));
		Assert::true($dateTimeProvider->isCurrentYear($a));
		Assert::false($dateTimeProvider->isCurrentYear($b));
	}


	/**
	 * @param list<string> $ago
	 * @param list<string> $in
	 */
	private function assertAgo(array $ago, array $in): void
	{
		$a = new DateTimeImmutable;
		foreach (array_combine(self::AgoOffsets, $ago) as $offset => $expected) {
			Assert::same($expected, $this->dateTimeProvider->ago($offset === '' ? $a : $a->modify($offset)), $offset);
		}

		foreach (array_combine(self::InOffsets, $in) as $offset => $expected) {
			Assert::same($expected, $this->dateTimeProvider->ago((new DateTimeImmutable)->modify($offset)), $offset);
		}
	}


	private function date(int $year, int $month, int $day, int $hour = 0, int $minute = 0, int $second = 0): DateTimeImmutable
	{
		return (new DateTimeImmutable)->setDate($year, $month, $day)->setTime($hour, $minute, $second);
	}


	private function createProvider(
		PublicHolidayChecker $publicHolidayChecker,
		?string $formatDate = null,
		?string $formatTime = null,
	): DateTimeProvider
	{
		$logDir = __DIR__ . '/../log/' . getmypid();
		if (!is_dir($logDir)) {
			@mkdir($logDir, 0o777, true); // @ - the directory may be created by a parallel test process
		}

		$configurator = new Configurator(
			new AppDirectory(__DIR__ . '/../../', new DocumentRoot(__DIR__ . '/../../')),
			SupportedLanguages::Czech,
			debugMode: true,
			logging: true,
			defaultNamespace: DateTimeProvider::class,
		);
		$logger = new Localization\Translations\Logger($configurator, new Logger($logDir));
		$repository = new Localization\Translations\Repository($configurator, $logger);
		$this->translator = new Localization\Translations\Translator($configurator, $repository, $logger);

		$dateTimeProvider = new DateTimeProvider($publicHolidayChecker, $formatDate, $formatTime);
		$dateTimeProvider->injectTranslator(new Localization\Translations\TranslatorNamespaceFactory(
			$configurator, $this->translator, $repository,
		));

		return $dateTimeProvider;
	}
}


(new DateTimeProviderTest)->run();
