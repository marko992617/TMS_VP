DRIVELINE — MAP MODUL (KOMBINOVANO)
===================================
Sadrži:
- schema.sql .................. tabele: objekti, ture, ture_stavke
- db.php ...................... konekcija na bazu (edituj kredencijale)
- import_objekti.php .......... import CSV (UTF-8) spiska objekata -> upsert u 'objekti'
- geocode_missing.php ......... geokodiranje objekata bez lat/lng (Nominatim, ~1 req/s)
- map.php ..................... prikaz objekata za jednu "turу" (ture/ture_stavke)
- get_tura_markeri.php ........ JSON feed za map.php
- map_vehicle.php ............. prikaz istovara po DATUMU i VOZILU (čita iz 'tours')
- get_vehicle_markers.php ..... JSON feed za map_vehicle.php
- index.html .................. početna: brzi linkovi ka mapama i importu

0) Zahtevi
----------
- PHP 7.4+ (pdo_mysql)
- MySQL/MariaDB
- Izlaz na Internet (ako koristiš geokodiranje)
- CSV: UTF-8 (bez BOM)

1) Deploy (cPanel)
------------------
- Upload svih fajlova u npr. /public_html/map/
- Dozvole: fajlovi 0644, folderi 0755

2) Baza
-------
- Kreiraj bazu i korisnika -> phpMyAdmin -> importuj schema.sql
- Uredi db.php sa DB_NAME / DB_USER / DB_PASS

3) Import objekata
------------------
- Otvori import_objekti.php i upload-uj CSV (kolone: Šifra, Naziv, Adresa, Grad)
- 'Šifra' je jedinstvena; update radi preko ON DUPLICATE KEY

4) Geokodiranje
---------------
- Otvori geocode_missing.php (prilagodi contact email, COUNTRY)
- Nakon geokodiranja, markeri će se pojaviti na mapama

5) Pregled mapa
---------------
- Mapa po jednoj turi (ture/ture_stavke): map.php
- Mapa po datumu & vozilu (tours): map_vehicle.php
  * tours(datum DATE, vozilo_id INT, delivery_points TEXT)
  * delivery_points primer: "TMO 213 483, TMO 213 450, ..."
  * Skripta uklanja "TMO", vadi 6 cifara (npr. 213483) i spaja na objekti.sifra
    bez obzira da li je sifra upisana sa crticom, razmakom itd.

6) Prilagođavanje
-----------------
- Ako imaš drugačije nazive tabela/kolona:
  * map.php/get_tura_markeri.php - prilagodi SELECT za tvoje tabele
  * map_vehicle.php/get_vehicle_markers.php - prilagodi SELECT za tvoju tabelu 'tours'
- Ako 'delivery_points' koristi ; kao separator, promeni splitter u get_vehicle_markers.php

Bezbednost
----------
- Za produkciju ograniči pristup import_objekti.php i geocode_missing.php (npr. basic auth)
- Nominatim: poštuj rate-limit, postavi prepoznatljiv User-Agent i email.