# LMSMbankImportPlugin

Plugin do LMS umożliwiający import operacji kasowych z pliku CSV eksportowanego z mBank.

## Instalacja

1. Skopiuj katalog `LMSMbankImportPlugin` do katalogu `plugins/` w instalacji LMS:
   ```
   cp -r LMSMbankImportPlugin /path/to/lms/plugins/
   ```

2. Włącz plugin w `lms.ini`:
   ```ini
   [phpui]
   plugins = "LMSMbankImportPlugin"
   ```
   Jeśli masz już inne pluginy, dodaj po przecinku:
   ```ini
   plugins = "InnyPlugin,LMSMbankImportPlugin"
   ```

3. Upewnij się, że katalog `backups/import/` istnieje i jest zapisywalny przez serwer www:
   ```
   mkdir -p /path/to/lms/backups/import
   chown www-data:www-data /path/to/lms/backups/import
   ```

## Użycie

Po włączeniu pluginu w menu **Finanse** pojawi się pozycja **Import mBank**.

Plugin obsługuje pliki CSV eksportowane z mBank (kodowanie windows-1250).

### Algorytm dopasowania

Przelew jest dopasowywany do klienta w kolejności:

1. **Numer faktury** — szuka wzorca `/LMS/` lub `\LMS` w tytule przelewu
2. **ID klienta** — szuka wzorca `ID:XXXX` w tytule przelewu
3. **Imię i nazwisko** — porównuje dane nadawcy z bazą klientów

Nierozpoznane przelewy trafiają do listy "Do przypisania", gdzie można je ręcznie przypisać do klientów.

## Wymagania

- LMS z systemem pluginów (wersja z `LMSPlugin` / `LMSPluginManager`)
- Tabela `cashimport` w bazie danych (standardowa tabela LMS)
