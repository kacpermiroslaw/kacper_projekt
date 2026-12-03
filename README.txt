RowerGo - instrukcja uruchomienia w XAMPP
==========================================

1. Uruchom XAMPP Control Panel i wlacz Apache oraz MySQL (Start).
2. Wejdz na http://localhost/phpmyadmin -> zakladka "Import" -> wybierz plik database.sql -> Wykonaj.
   (powstanie baza "rowergo" z tabelami i danymi startowymi)
3. Skopiuj caly folder "rowergo" do:
     Windows: C:\xampp\htdocs\
     Linux:   /opt/lampp/htdocs/
     macOS:   /Applications/XAMPP/htdocs/
4. Otworz w przegladarce: http://localhost/rowergo/
   (WAZNE: nie otwieraj index.html dwuklikiem - strona musi isc przez http://localhost)

Test API: http://localhost/rowergo/api.php?action=bikes

Haslo do bazy: domyslnie root bez hasla. Jesli masz inne, zmien $DB_PASS na gorze pliku api.php.

Pliki:
  index.html    - strona (oferta, logowanie, rezerwacje, odziez)
  api.php       - polaczenie ze strona i baza MySQL
  database.sql  - struktura bazy i dane startowe
