# TrailUp - instrukcja dla administratora

Wersja: **1.0.0**

Wymagania: WordPress 6.8+, PHP 8.2+.

Dodawaj mapy szlaków, własne trasy GPX i warianty wycieczek do WordPressa. Mapy z katalogu TrailUp działają bez konta.

## Opis

TrailUp pozwala umieszczać interaktywne mapy szlaków we wpisach i na stronach. Wyszukaj trasę w katalogu, wybierz mapę z biblioteki albo przygotuj własną trasę GPX. Czytelnicy nie potrzebują konta TrailUp.

Mapy uruchamiają się automatycznie, gdy zbliżają się do widocznej części strony. Wtyczka korzysta z lokalnego podglądu i metadanych, dlatego generowanie wpisu przez WordPress nie czeka na odpowiedź API TrailUp.

### Co możesz zrobić?

- Wyszukiwać trasy z publicznego katalogu TrailUp bez konta i klucza API.
- Wstawiać mapy w edytorze blokowym, edytorze klasycznym i za pomocą shortcode, również w Elementorze.
- Połączyć konto TrailUp, importować GPX i korzystać z planera tras.
- Wybierać ślady i skracać początek lub koniec trasy przed wysłaniem GPX.
- Łączyć od 2 do 20 tras w kolekcję z wyborem wariantu dla czytelnika.
- Sprawdzać prywatny szkic i świadomie zatwierdzać publikację własnej mapy.
- Ustawiać język mapy PL/EN, wysokość, wyrównanie, tytuł, parametry trasy, profil wysokości i opcjonalny podpis.
- Zmieniać nazwy lokalnych map, tworzyć kopie odwołań i sprawdzać ich użycie we wpisach.
- Opcjonalnie udostępniać oczyszczony GPX lub zgłaszać własną trasę do oceny redakcji TrailUp.

Konto jest potrzebne do własnych tras GPX, planera i kolekcji. Mapy z katalogu można osadzać bez konta. Opublikowane własne mapy i kolekcje są dostępne dla osób mających ich publiczny link. Nie trafiają automatycznie do katalogu TrailUp.

Player zawiera oznaczenie TrailUp i linki związane z trasą. Dodatkowy podpis pod mapą jest opcjonalny i domyślnie wyłączony. Jego link ma nofollow. Wtyczka nie zmienia indeksowania witryny, adresów kanonicznych ani mapy strony.

### Usługa zewnętrzna i prywatność

Wtyczka wymaga zewnętrznej usługi https://trailup.pl. Administrator włącza ją świadomie w ustawieniach TrailUp. Włączenie usługi pozwala na automatyczne pobieranie playera, informacji o trasie, stylów i zasobów mapy. Nie jest zgodą na dodatkową analitykę.

Podczas wyświetlania mapy TrailUp otrzymuje adres IP czytelnika w ramach połączenia HTTP, nazwę hosta witryny i publiczny identyfikator wystąpienia mapy. Wtyczka nie dodaje do adresu iframe ścieżki artykułu ani tokenu konta. Player nie ustawia własnych plików cookies ani nie zapisuje danych w trwałej pamięci przeglądarki. Zwykła pamięć podręczna HTTP przeglądarki pozostaje aktywna.

Działania redaktora kontaktują się z TrailUp w celu wyszukania tras, połączenia witryny i zarządzania mapami. Parowanie przekazuje adres i nazwę witryny oraz identyfikator instalacji. Uwierzytelnione zarządzanie przekazuje liczbowy identyfikator użytkownika WordPressa i informację o uprawnieniu do edycji cudzych map. Tokeny są szyfrowane po stronie serwera i nie są udostępniane przeglądarce.

Przy imporcie GPX geometria i dane wysokości są przekazywane do TrailUp. Usługa usuwa metadane autora, urządzenia, czasu i zdrowia. Surowy GPX nie jest dodawany do publicznej biblioteki mediów WordPressa. Lokalny publiczny podgląd powstaje dopiero po zatwierdzeniu publikacji.

Wtyczka nie wysyła zdarzeń analitycznych. Opcjonalne techniczne raporty usługi są domyślnie wyłączone i wymagają odrębnej konfiguracji oraz informacji o prywatności. Takie agregaty dotyczą żądań API i przejść przez linki, nie unikalnych czytelników. Nie zawierają identyfikatora odwiedzającego ani ścieżki artykułu i są przechowywane przez 90 dni.

Każda witryna multisite ma osobne połączenie. Usunięcie wtyczki usuwa lokalne sekrety i ustawienia, zachowując treść wpisów, odwołania do map, obrazy podglądu i publikacje w TrailUp.

Usługa: https://trailup.pl
Regulamin: https://trailup.pl/regulamin
Polityka prywatności: https://trailup.pl/polityka-prywatnosci
Pomoc: https://trailup.pl/kontakt

Edytowalne źródła PHP i TypeScript oraz instrukcja odtworzenia builda są dołączone do paczki. Licencja kodu: GPL-2.0-or-later. Dane map i zasoby usługi zachowują własne licencje i oznaczenia autorstwa.

## Instalacja

1. W WordPressie otwórz Wtyczki > Dodaj nową > Wyślij wtyczkę na serwer i wybierz ZIP TrailUp.
2. Aktywuj wtyczkę. Wymagany jest WordPress 6.8 lub nowszy oraz PHP 8.2 lub nowszy.
3. Otwórz TrailUp > Ustawienia, przeczytaj opis usługi zewnętrznej i włącz ją.
4. Wyszukaj trasę z katalogu i zapisz ją w bibliotece map.
5. We wpisie dodaj blok mapy TrailUp albo wklej shortcode skopiowany z biblioteki.
6. Aby używać GPX, planera i kolekcji, połącz konto TrailUp w ustawieniach i zatwierdź połączenie witryny.

## Najczęstsze pytania

### Czy mapy wymagają konta lub klucza API?

Publiczny katalog działa bez konta i klucza API. Konto TrailUp jest potrzebne do własnych tras GPX, planera i kolekcji. Czytelnik nie musi się logować.

### Czy czytelnik musi kliknąć, aby uruchomić mapę?

Nie. Mapa uruchamia się automatycznie w pobliżu widocznego obszaru. Wtyczka utrzymuje najwyżej dwa aktywne playery w artykule. Odległe mapy czekają, a miejsce na ich wyświetlenie pozostaje zarezerwowane.

### Jak użyć mapy w edytorze klasycznym lub Elementorze?

W edytorze klasycznym użyj przycisku dodawania mapy TrailUp. W Elementorze wklej shortcode skopiowany z biblioteki do standardowego widgetu Shortcode.

### Czy można wkleić sam link TrailUp?

Tak. Osadzenie URL korzysta z map zapisanych w bibliotece tej witryny. Nieznany link pozostaje zwykłym linkiem do czasu dodania mapy do biblioteki.

### Czy zastąpienie GPX od razu zmienia opublikowaną mapę?

Nie. Zastąpienie GPX tworzy prywatną wersję roboczą. Zmiana publicznej mapy wymaga zatwierdzenia publikacji. Kolekcje zachowują wybrane wersje własnych tras.

### Jaki jest limit pliku GPX?

Maksymalny rozmiar to 10 MiB. Ograniczenia hostingu i dostępna pamięć PHP mogą wymagać mniejszego pliku. Wtyczka sprawdza dostępną pamięć przed importem.

### Co się stanie po wyłączeniu wtyczki lub usługi?

Wyłączenie usługi w ustawieniach zatrzymuje ładowanie iframe, również dla wcześniej zapisanych osadzeń. Po dezaktywacji wtyczki zapisane bloki zachowują statyczny HTML. Shortcode wymaga aktywnej wtyczki. Odłączenie konta nie usuwa wcześniej opublikowanych map.

### Jak bezpiecznie odinstalować wtyczkę?

Najpierw odłącz konto w ustawieniach TrailUp, aby unieważnić zdalne połączenie. Następnie usuń wtyczkę. Treści, odwołania, obrazy podglądu i publiczne mapy pozostaną zachowane. Wycofanie publicznej mapy jest osobną czynnością.

## Zrzuty ekranu

1. Publiczny katalog TrailUp z fotografiami tras bieszczadzkich, wyszukiwaniem i filtrami.
2. Szczegóły trasy na Tarnicę z interaktywną mapą i profilem wysokości.
3. Trasa na Tarnicę wyświetlana automatycznie w artykule na telefonie.

## Historia zmian

### 1.0.0

- Pierwsze publiczne wydanie: mapy katalogowe, import GPX, planer i kolekcje tras.
- Obsługa edytora blokowego, edytora klasycznego, shortcode i Elementora.
- Interfejs PL/EN, lokalne podglądy, kontrola uprawnień i obsługa multisite.
