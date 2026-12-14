<?php declare(strict_types=1);

namespace Tests\Resources;

use Flexsyscz;


enum SupportedLanguages: string implements Flexsyscz\Localization\Translations\SupportedLanguages
{
	case Czech = 'cs_CZ';
	case English = 'en_US';
	case Slovak = 'sk_SK';


	public function getShortCode(): string
	{
		return match ($this) {
			self::Czech => 'cs',
			self::English => 'en',
			self::Slovak => 'sk',
		};
	}


	public function getDescription(): string
	{
		return match ($this) {
			self::Czech => 'Čeština',
			self::English => 'English',
			self::Slovak => 'Slovenčina',
		};
	}
}
