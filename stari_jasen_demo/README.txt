STARI JASEN | INFORMACIONI SISTEM RESTORANA
Aleksa Bošković · 334/24
PHP, PDO, MariaDB / MySQL · XAMPP

INSTALACIJA
1. Pokreni Apache i MySQL u XAMPP-u.
2. Raspakuj paket i kopiraj stari_jasen_demo u C:\xampp\htdocs.
   U CMD izvrši C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < "C:\xampp\htdocs\stari_jasen_demo\database.sql"
   ako bazu instaliraš prvi put. Ako je prethodna verzija već instalirana i radi,
   ponovni uvoz nije potreban. Sve tabele i test nalozi su u database.sql.
3. Otvori http://localhost/stari_jasen_demo/nalog.php.
4. Test nalozi su u TEST-NALOZI.txt. Baza stari_jasen_demo je odvojena od tvoje
   stare baze stari_jasen; ona se ne briše niti se prepisuje.
   Postojeći nalozi u demo bazi se pri ponovnom uvozu ne resetuju.
5. Sve uloge koriste jednu formu. Za paralelnu demonstraciju koristi odvojene
   profile pregledača. Testni nalozi su namenjeni samo lokalnoj demonstraciji.

TOK ZA ODBRANU
1. Gost pregleda jelovnik i podnosi zahtev za rezervaciju. Konobar u panelu
   potvrđuje ili otkazuje zahtev. Gost prati status na stranici Rezervacije
   u istoj sesiji pregledača. Provera koristi kapacitet od 40 mesta po terminu,
   termine na pun sat i potvrđene rezervacije. Ponedeljkom je restoran zatvoren.
2. Gost šalje porudžbinu. Konobar može i da unese porudžbinu za registrovanog
   gosta. Konobar je potvrđuje. Kuvar je vidi u redu za pripremu, označava
   „U pripremi“ i zatim „Spremna za izdavanje“. Konobar izdaje i završava
   porudžbinu. Gost prati statuse i istoriju. Kuvar menja dostupnost postojećih jela i predlaže nova. Admin određuje cenu i odobrava objavu jela.
3. Nakon završetka, konobar u „Računi i naplata“ izdaje interni račun iz
   sačuvanih cena i količina. Gost bira način plaćanja i šalje zahtev za naplatu. Tek nakon tog zahteva i stvarne uplate konobar može da evidentira naplatu. Gost vidi stavke, iznos i potvrdu. Kartica je način
   evidentirane naplate u restoranu. Aplikacija ne naplaćuje karticu onlajn
   i nema integraciju sa fiskalnim servisom.
4. Gost podnosi prigovor. Konobar vidi otvorene prigovore u panelu i upisuje
   odgovor. Gost vidi odgovor i status obrade u svom nalogu.

VEZA SA PIS PREZENTACIJOM
- SSA i DFD (slajdovi 2–11) obuhvataju rezervacije, meni, porudžbine,
  račun, naplatu i prigovore. U veb aplikaciji povratne informacije gost
  vidi na stranicama aplikacije, a osoblje u panelu.
- IDEF1X i rečnik (12–17). Gost = guest_accounts, rezervacija = reservations,
  stavka menija = menu_items, narudžbina = restaurant_orders, stavke narudžbine
  = restaurant_order_items, račun = restaurant_invoices, žalba/prigovor =
  restaurant_complaints. Osoblje je u admins sa kolonom role. Račun ima
  jedinstven order_id, a prigovor guest_id. Prigovor je u obradi sve dok
  answered_at nije popunjen.
- Pseudokod i UML (18–25). Gost i konobar mogu da evidentiraju narudžbinu,
  konobar je potvrđuje, kuvar je priprema, a konobar izdaje i završava.
  Gost sam otvara jelovnik. Konobar ga može otvoriti i iz panela.
- Ako se dijagrami prilagođavaju za završnu prezentaciju, u fizički model
  dodaj stavku narudžbine i ulogu osoblja. U sekvenci naplate prikaži da
  konobar unosi potvrdu uplate, a da je gost preuzima iz svog naloga.

JEZIK I SLIKE
Srpski je podrazumevan i prikazuje se ćirilicom. U navigaciji biraj „Српски“ ili „English“. Prevodi postojećih
jela su u includes/translations.php. Za nova jela engleski prevod se može
dodati u taj fajl. Za prikaz fotografija potreban je internet.

