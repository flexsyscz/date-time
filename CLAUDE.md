# CLAUDE.md

Knihovna `flexsyscz/date-time`: formátování data a času s překlady (`DateTimeProvider`: názvy měsíců a dnů, „před X minutami“, `isToday()` apod.) a kontrola státních svátků (`PublicHolidayChecker`).

Společná pravidla knihoven (PHP verze, DressCode, CI, konvence, vydávání) jsou v nadřazeném `../CLAUDE.md`. Tady je jen to, co je specifické pro tento balíček.

## Prostředí

- Povinné rozšíření: `ext-calendar` (`easter_days()`). Je ve všech brew verzích.
- Závislosti: `flexsyscz/localization ^2.0` (trait `TranslatedComponent`, přes ni i `tracy/tracy`, `flexsyscz/file-system`), `nette/utils ^4.0`, `nette/neon ^3.4` (konfigurace svátků), `nextras/dbal ^5.0` (jen `Nextras\Dbal\Utils\DateTimeImmutable`).
- Dev: `nette/tester`, `phpstan/phpstan-nette` (PHPStan 2).
- Autoload: PSR-4 `Flexsyscz\DateTime\` → `src/`, všechny třídy přímo v `src/`.
- Testy potřebují překlady z `src/translations/` (načítá je `TranslatedComponent::injectTranslator()` podle umístění třídy).

## Příkazy

```sh
# testy na všech podporovaných verzích PHP
for v in 8.1 8.2 8.3 8.4; do
  PHP="$(brew --prefix)/opt/php@$v/bin/php"
  echo "== PHP $v"; "$PHP" vendor/bin/tester -p "$PHP" -C tests -s || break
done

# statická analýza (level 9)
"$(brew --prefix)/opt/php@8.1/bin/php" vendor/bin/phpstan analyse

./check-cs.sh            # DressCode kontrola
./fix-cs.sh              # DressCode oprava
```

## Struktura

- `src/DateTimeProvider.php`: hlavní služba. Formát data a času z konstruktoru (výchozí `DateTimeFormat::Date` a `TimeWoSecs`), statické `now()` a `createFromFormat()` (vrací `Nextras\Dbal\Utils\DateTimeImmutable`), `ago()`, `format*()`, `is*()`. Jazyk pro překlady i svátky bere z translatoru (`TranslatedComponent`, namespace = název třídy).
- `src/PublicHolidayChecker.php`: svátky (dny pracovního klidu) z `src/config/publicHolidays.neon` nebo z vlastního pole/souboru, klíč = jazyk. Položka je řetězec ve formátu `date()` (`'Y-12-24'`) nebo pole s jedním z klíčů `date`/`easter` (posun od Velikonoční neděle)/`relative` (relativní formát od 1. 1.) a volitelnými `since`, `until`, `except` (roky). Jazyk jen s řetězci (formát 2.1) dostane Velký pátek a Velikonoční pondělí automaticky. Výpočet po rocích s cache. Chyby konfigurace: `InvalidConfigurationException`.
- Data svátků: CZ zákon 245/2000 Sb. (Velký pátek od 2016), SK zákon 241/1993 Z. z. ve znění účinném od 29. 10. 2026 (§ 2 ods. 3: 1. 9., 28. 10. a 17. 11. nejsou dny pracovního klidu od 1. 11. 2025; § 4b: 8. 5. a 15. 9. nejsou v roce 2026), US federální svátky bez přesunů z víkendu. Před rokem 2000 se data neověřovala. SK 1. 9. 2024 a 2025 je vedený jako den volna (vychází ze znění před novelou 261/2025, neověřeno ve starších zněních).
- `src/DateTimeFormat.php`: backed enum formátů. Výjimky `InvalidDateTimeException`, `InvalidConfigurationException`.
- `src/translations/<jazyk>.neon`: měsíce, dny, `ago.*` (minulost) a `in.*` (budoucnost), plurály přes přesné klíče (`1`, `2`, `3`, `4`) a výchozí `?`.
- `tests/`: Nette Tester, testy `*Test.php` s `@testCase`, testovací enum jazyků v `tests/Resources/`, fixtures v `tests/DateTime/fixtures/`. Logy translatoru jdou do `tests/log/<pid>` (ignorované). Testy `ago()` používají posuny ve dnech místo měsíců a roků, aby nezávisely na dni spuštění.

## Stav projektu

- Aktuální verze je **v2.2** (tag na `main`, vydaná 2026-12-14 přes PR #1), větev `release/2.2`. `branch-alias` `dev-main: 2.2-dev`. Starší patch tagy `v2.1.x` a `v1.0.x` leží na `main`, větev `release/1.0` (= `v1.0.3`, do 2026-12-14 se jmenovala `v1.0`).
- `framework` požaduje `^2.2`, používá jen `DateTimeProvider::now()` (`app/Model/UserAuthTokens/UserAuthTokensFacade.php`).
- Body z analýzy z 2026-12-14, které jdou udělat bez rozbití zpětné kompatibility, jsou hotové. Další změny zatím nejsou naplánované.
- Změny se dělají ve vlastní větvi a do `main` jdou přes pull request na GitHubu.

## Analýza 2026-12-14

Ověřeno v kopii projektu s nejnovějšími závislostmi (`localization` 2.1, `file-system` 2.2, `nextras/dbal` 5.0.7) na PHP 8.1–8.4.

### Krok 1: infrastruktura podle `../CLAUDE.md` (hotovo, vydáno ve v2.2)

- `composer.json`: `php` `8.1 - 8.4`, `branch-alias` `dev-main: 2.2-dev`, přímá závislost `nette/neon ^3.4`, odebrán `nette/coding-standard`.
- Přidány `dresscode.neon`, `.gitattributes`, `.github/workflows/tests.yml` (rozšíření `calendar`, `gd`, `fileinfo`, `iconv`), `CHANGELOG.md`; skripty převzaté z `file-system`; `phpstan.neon` kontroluje i `tests`.
- Testy: enum `SupportedLanguages` implementuje `getShortCode()`/`getDescription()` (vyžaduje `localization` ≥ 2.0.1), `tests/log/<pid>` se vytváří rekurzivně, test přejmenován na `DateTimeProviderTest.php`.
- DressCode opravy; riskantní ručně: přímé volání callbacku ve `formatCallback()`, `strict_types` v `tests/bootstrap.php`, `catch (\Throwable)` v `createFromFormat()`.
- Ověřeno: testy 8.1–8.4, PHPStan, DressCode a `--prefer-lowest` na 8.1.
- Přidán remote `github-date-time`.

### Kroky 2 a 3: opravy a vylepšení bez změny API (hotovo, rozhodnutím uživatele vydáno ve v2.2)

- `isCurrentMonth()` porovnává `Y-m`; `isToday/Yesterday/Tomorrow/CurrentMonth/CurrentYear()` převádějí datum do zóny `now()`.
- `ago()` pro budoucí datum vrací `in.*` („za 5 min.“), dřív „před …“.
- Velikonoce přes `easter_days()` + 21. 3. (dřív `easter_date()`: `ValueError` po roce 2037 na PHP < 8.3, závislost na `TZ`).
- `createFromFormat()` přes `createFromInterface()` (zachová mikrosekundy a zónu/offset), `'c'` respektuje `$timezone`.
- `PublicHolidayChecker`: nový formát konfigurace, opravená data CZ/SK/US, výjimka pro nečitelný soubor a neplatnou položku, `getPublicHolidays(language, ?year)` včetně Velikonoc a seřazené.
- `nextras/orm` → `nextras/dbal`, PSR-4, typ callbacku ve `formatCallback()`, opravy překladů, `readme.md`.
- Ověřeno: testy (20) 8.1–8.4, PHPStan, DressCode; `--prefer-lowest` na 8.1 testy OK, PHPStan 2.0.0 tam hlásí `createFromInterface()` (staré stuby bez `static`), v CI se PHPStan pouští jen s nejnovějšími závislostmi.

### Plán pro 3.0 (mění API)

- Parametry `DateTimeInterface` místo `DateTimeImmutable` (třída není `final`, potomek s užším typem by spadl), `DateTimeProvider` `final`.
- Nestatické `now()` přes injektovaný `Psr\Clock\ClockInterface` (testovatelnost), `createFromFormat()` sjednotit na výjimku místo `false`.
- Svátky podle země, ne jazyka (`cs_CZ` ≠ Česko), přesuny svátků z víkendu (US observed days), názvy svátků.
