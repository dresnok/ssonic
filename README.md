# SSONIC — Vue 3 + Vite

Aplikacja galerii fotograficznej wykorzystująca Vue 3, Vite oraz PHP.

## Instalacja i uruchomienie

```bash
npm install
npm run dev

np. http://localhost:5173/
```

Kompilacja wersji produkcyjnej:

```bash
npm run build
```

## Katalog fotografii

Główny katalog zdjęć:

`./foto/`

Kategorie i podkategorie tworzymy poprzez dodawanie katalogów, np.:

- `./foto/krajobraz/`
- `./foto/architektura/`
- `./foto/natura/`

## Konfiguracja

Plik konfiguracyjny:

`./src_my_source/config.js`

Umożliwia konfigurację:

- Dozwolonych rozszerzeń plików.
- Domyślnej liczby zdjęć na stronie.
- Motywu kolorystycznego.
- Informacji wyświetlanych na miniaturach.
- Ustawień kolażu, pokazu slajdów i pełnego ekranu.

Preferencje użytkownika zapisywane są w `localStorage`.

## Funkcjonalności

- Automatyczne generowanie miniatur.
- Kategorie i paginacja.
- Najnowsze zdjęcia.
- Statystyki galerii i przestrzeni dyskowej.
- Kolaż od 1 do 9 zdjęć.
- Pokaz slajdów.
- Pełny ekran.
- Lupa fotograficzna.
- Skróty klawiaturowe.

## Technologie

- Vue 3
- Vite
- PHP + GD
- CSS
- Lucide Icons
- JSON

---

**Ostatnia aktualizacja:** 02.12.2026, 15:43  
**Autor:** [asperion24.eu](https://asperion24.eu)
