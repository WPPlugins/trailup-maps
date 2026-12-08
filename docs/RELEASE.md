# Wydawanie TrailUp Maps

Kod i grafiki rozwijamy w Git w repozytorium `trailup-wordpress`. SVN służy do publikacji gotowych wersji. Testy działania wtyczki wykonujemy ręcznie przed wydaniem.

## Codzienna praca

Pracuj na gałęzi `codex/*`, uruchamiaj `npm run check:local` i sprawdzaj zmiany na swoim WordPressie. Kod jest w `src` i `includes`, grafiki katalogowe w `.wordpress-org`, a ich oryginały w `.wordpress-org/source`. Nie edytuj plików w wygenerowanej kopii SVN.

## Przygotowanie wersji

```sh
npm version 1.0.1 --no-git-tag-version
# Dodaj wpis 1.0.1 na początku Changelog w readme.txt.
npm run version:sync
npm run check:local
```

Zatwierdź zamierzony zakres zmian, scal do `main` i wypchnij commit do GitHuba. Skrypty wydawnicze nie tworzą commitów kodu. Po udanej publikacji automatycznie tworzą tag Git `v<wersja>` lokalnie i na GitHubie. Numer w package.json, nagłówku PHP, blokach, readme i changelogu musi być zgodny.

## Przygotowanie paczki i SVN

Na czystym `main`:

```sh
npm run release:prepare
```

Komenda wykonuje lokalne kontrole kodu, audyt npm, budowanie i kontrolę paczek. Pobiera publiczny SVN, synchronizuje `trunk` oraz `assets`, uwzględnia usunięte pliki i tworzy `tags/<wersja>`. Zapisuje ZIP-y, sumy SHA-256, commit źródłowy, logi i zmiany SVN w `dist/releases/<wersja>`.

Pakowanie generuje produkcyjny autoloader przez Composer w jednorazowym kontenerze PHP. Test gotowej paczki na WordPressie wykonujesz ręcznie przed wydaniem.

Wymagane narzędzia: Node z `.node-version`, npm, SVN, zip/unzip i Docker dla istniejącego kroku Composer. Po pobraniu repo wykonaj `npm ci --ignore-scripts`. Nie trzeba instalować przeglądarek ani stawiać testowych stron.

Podczas pracy na niezacommitowanych zmianach użyj:

```sh
npm run release:prepare -- --draft
```

Draft można sprawdzić, ale nie można go opublikować. Gotowego katalogu wydania nie nadpisujemy automatycznie. Jeśli potrzebujesz ponownego przygotowania tej samej wersji, przenieś poprzedni katalog poza `dist/releases/<wersja>` i uruchom komendę ponownie.

## Ręczne sprawdzenie przed wydaniem

Zainstaluj dokładny ZIP z `dist/releases/<wersja>/packages` na swoim testowym WordPressie. Sprawdź:

- instalację i aktualizację z poprzedniej wersji, zachowanie ustawień i zapisanych bloków;
- wyszukanie trasy oraz wstawienie mapy do wpisu;
- połączenie konta, import GPX i kolekcję tras;
- widok wpisu na komputerze i telefonie, mapę, profil i przełączanie tras.

Skrypty nie poświadczają tych testów automatycznie. Decyzję o publikacji podejmujesz po ręcznym sprawdzeniu paczki. Dotychczasowe komendy integracyjne i macierz pozostają opcjonalnymi narzędziami, uruchamianymi wyłącznie na żądanie.

## Publikacja

Publikacja wymaga GitHub CLI (`gh`) zalogowanego do `github.com` z prawem zapisu w `jarek512-ctrl/trailup-wordpress`. Jednorazowo wykonaj `gh auth login --hostname github.com`, jeśli nie masz jeszcze skonfigurowanego konta. Skrypt sprawdza dostęp do repozytorium, obecność commita źródłowego na GitHubie oraz ewentualne konflikty tagów przed wysłaniem commita SVN.

Najpierw sprawdź przygotowane pliki bez wysyłania:

```sh
npm run release:publish -- --version 1.0.1 --dry-run
```

Po ręcznych testach i decyzji o wydaniu:

```sh
npm run release:publish -- --version 1.0.1
```

Tylko drugie polecenie wysyła commit SVN. Używa konta `trailup`; hasło SVN wpisujesz w monicie terminala. Hasło nie jest argumentem ani plikiem projektu i nie jest zapisywane w cache uwierzytelniania. Po weryfikacji opublikowanego tagu SVN ta sama komenda tworzy tag Git i trwałe archiwum w GitHub Releases. `--dry-run` nie tworzy tagów ani wydań GitHub.

Pozostają kontrole techniczne: zgodność ZIP-a z przygotowanymi plikami, wersji i sum kontrolnych, czysty Git na tym samym commicie, brak konfliktów i obcych zmian SVN, brak istniejącej/nowszej wersji i brak zmian zdalnych od przygotowania. Gdy SVN się zmieni, przygotuj wydanie ponownie. Nie edytuj manifestu ani starego tagu.

Po commicie powstaje `published.json`; skrypt porównuje zdalny tag z przygotowanymi plikami. Następnie tworzy tag Git, np. `v1.0.1`, wskazujący dokładny commit zapisany w manifeście, oraz wydanie GitHub z pięcioma załącznikami: ZIP-em wtyczki, ZIP-em grafik, ich plikami SHA-256 i oryginalnym `manifest.json`. Pliki trafiają najpierw do szkicu wydania; skrypt pobiera je i sprawdza ich bajty przed opublikowaniem archiwum. GitHub Releases nie podlega 30-dniowej retencji artefaktów CI.

Jeśli weryfikacja SVN lub archiwizacja GitHub zostanie przerwana po commicie, ponów to samo `release:publish -- --version <wersja>` z przygotowanego checkoutu. Skrypt odczyta potwierdzenie, ponownie sprawdzi paczki i zdalny tag SVN oraz dokończy archiwizację bez drugiego commita SVN. Wysyła tylko brakujące załączniki; nie nadpisuje istniejących plików ani tagów. Zachowaj lokalny katalog wydania do zakończenia procesu. `published.json` zawiera wtedy `archiveComplete: true`, nazwę taga i adres trwałego wydania GitHub. Zakończone wydanie jest blokowane przed kolejną publikacją.

Sprawdź też stronę katalogową i pobrany z WordPress.org ZIP. Poprawki publikuj jako nową wersję.

## Grafiki i CI

Pakowanie używa jednej listy dziewięciu publicznych PNG w `scripts/check-package.mjs`: banery EN/PL w dwóch rozmiarach, dwie ikony i trzy screenshoty. Źródła grafik nie trafiają do paczki instalacyjnej ani do SVN assets. Podpisy screenshotów są w readme.txt.

Grafiki można odtworzyć lokalnie przez `npm run artwork:build`. Źródłowy układ, fotograficzne tło i oryginalne zrzuty pozostają w `.wordpress-org/source`; szczegóły są w [ARTWORK.md](ARTWORK.md). Eksport grafik jest osobnym krokiem projektowym, bez dodatkowego etapu przy wydawaniu wtyczki.

Zwykłe CI sprawdza kod, budowanie i regresje. Ręcznie uruchamiany workflow wydania wykonuje to samo `release:prepare` i udostępnia wynik jako artefakt; nigdy nie publikuje automatycznie do SVN.

Wcześniejszy ręczny pakiet `dist/wordpress-org/2026-12-08` jest archiwum. Aktualny proces używa `dist/releases/<wersja>`.

Wyniki naprawy zależności i uproszczenia: [raport](DEPENDENCY_SECURITY_2026_12_08.md). Zasady katalogu: [SVN](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/) i [grafiki](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/).
