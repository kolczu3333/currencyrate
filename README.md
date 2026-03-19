# Currency rate (currencyrate)

Moduł PrestaShop wyświetlający aktualne i historyczne kursy walut z API NBP.

## Wymagania

- PrestaShop 9.2
- PHP 8.1+
- Domyślna waluta sklepu: PLN 
- Testowane na szablonie hummingbird

## Instalacja

1. Skopiuj katalog `currencyrate` do `modules/` w głównym katalogu PrestaShop.
2. W katalogu modułu uruchom: `composer install --no-dev`
3. W panelu admin: Moduły → Znajdź „Currency rate” -> Zainstaluj.
4. Po instalacji należy wejść w konfigurację modułu i kliknąć przycisk któ©y pobierze z NBP kursy

## Działanie

- **Strona z historią kursów (FO):** podstrona z tabelą kursów z ostatnich 30 dni (paginacja, sortowanie po dacie/walucie/kursie). Adres: `index.php?fc=module&module=currencyrate&controller=rates` lub przez link modułu (np. w menu).
- **Karta produktu (FO):** blok „Cena w innych walutach” z ceną produktu przeliczoną na waluty z aktualnego kursu (hook `displayProductAdditionalInfo`).
- **Źródło danych:** API NBP (EUR/PLN). Dane zapisywane w tabeli `ps_currencyrate_rate`.
- **Cache:** wyniki można cache’ować (konfiguracja TTL w panelu modułu). Odczyt historii z bazy nie używa cache; cache służy do ograniczenia wywołań API przy ewentualnym rozszerzeniu.
- **Synchronizacja:** przycisk „Pobierz ostatnie 30 dni z NBP” w konfiguracji modułu oraz zadanie cron (patrz niżej).

## Cron (automatyczne pobieranie kursów)

Uruchamianie raz dziennie (np. o 6:00):

```bash
0 6 * * * cd /ścieżka/do/prestashop && php modules/currencyrate/cron.php
```

Lub z poziomu głównego katalogu PrestaShop lub jeśli docker to z kontenera:

```bash
php modules/currencyrate/cron.php
```

Skrypt wymaga załadowania konfiguracji PrestaShop; moduł musi być aktywny.

## Technologie

- PHP 8.1, PrestaShop 9
- Architektura: CQRS (Command/Query), DTO, interfejsy (API, cache, repository), dependency injection (Symfony DI w `config/services.yml`)
- API: cURL (NBP), zapis w MySQL
- FO: ModuleFrontController (legacy), szablony Smarty, Bootstrap (klasy tabel)
- BO: konfiguracja przez `getContent()` (HelperForm)

## Composer.lock został dodany jedynie w celu reprodukcji developmentu.

- Nie jest wymagana na środowisku produkcyjnym
- wymagane jest wygenerowanie vendora komendą zamieszczoną wyżej

## Środowisko

- Prestashop na której odpalałem tą wersja 9.2, został zrobiony prestashop z gita, 
  uruchomione defaultowym docker-compose jaki znajduje sie w projekcie (make docker-start) 
  i nastepnie utworzone oddzielne repo pod moduł dlatego nie załączam pliku docker-compose.yml 
  gdyż znajduje się w projekcie PrestaShop w git'cie więc nie ma sensu.
