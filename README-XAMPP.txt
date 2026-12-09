ARTLIFE DESIGN - TESTARE LOCALĂ CU XAMPP

1. Copiază folderul proiectului în C:\\xampp\\htdocs\\artlifedesign
2. Pornește Apache și MySQL din XAMPP.
3. Deschide http://localhost/phpmyadmin
4. Creează baza de date: artlifed_artlifedesign (utf8mb4)
5. Importă: database/artlifed_artlifedesign.sql
6. Deschide: http://localhost/artlifedesign/
7. Admin: http://localhost/artlifedesign/admin/

Fișierul config/database.php detectează localhost și folosește automat root fără parolă.
Pe hosting folosește configurația existentă.

IMPORTANT:
- Nu au fost șterse imaginile existente din images/ sau uploads/.
- Arhivele vechi au fost păstrate în pachet, ca backup.
- Înainte de publicare, păstrează un backup al site-ului și al bazei de date.
