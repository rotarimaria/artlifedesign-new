ALD V109 — Editor vizual și culori
=================================
Acces: admin/design.php (autentificare admin existentă).

1. Alege „Toate paginile”, o pagină sau o secțiune individuală.
2. Pentru fundalul întregii pagini, alege explicit „Întreaga pagină” și lucrează în panoul din dreapta.
   Click pe o secțiune în previzualizare deschide acea secțiune, nu întreaga pagină.
3. Deschide categoria dorită. Câmpurile neactivate păstrează stilul original sau setările moștenite.
4. Suprafețele (fundal, cartonaș, buton, hover) permit culoare simplă, gradient personalizat sau metal periat.
   „Argint original” reproduce gradientul metalic original. „Metal periat” generează reflexii în nuanța aleasă.
   Gradientul poate avea 2–8 culori HEX și un unghi de 0–360°.
5. „Preia stilul selectat” preia o culoare simplă sau un gradient liniar compatibil din elementul selectat.
   „Salvează presetarea” păstrează culoarea/gradientul în colecția acestui browser, pentru reutilizare.
6. Apasă „Salvează culorile” pentru publicare. Presetările din browser nu sunt publicate automat.
7. Resetarea secțiunii elimină numai personalizările ei. Resetarea globală elimină toate personalizările.

Prioritate: global → pagină → secțiune. O secțiune nu poate modifica fundalul body sau pe cel al secțiunilor vecine.
Headerul, footerul și elementele flotante au setări separate.
Efectele hover personalizează numai tipurile de iluminare existente. Meniul primește text-shadow, nu box-shadow.
Logo-urile și imaginile originale nu sunt recolorate. Filtrul colorat din Hero rămâne translucid pentru video.

Chat:
Butonul ALD din paginile Acasă și Lucrări este singurul launcher afișat în pagina publică.
Botpress este încărcat într-un cadru local (chat-frame.html), numai după acordul pentru chat.
Cadrul se afișează la evenimentul webchat:opened și se ascunde la webchat:closed.
Cercul, conturul, pictograma și iluminarea ALD sunt personalizabile din editor.
Previzualizarea admin nu pornește Botpress și nici harta.
Stilul intern al conversației rămâne dependent de configurația Botpress.
Paginile juridice își păstrează structura anterioară, fără introducerea unui chat nou.

Setările publice sunt memorate în config/ald-theme.json. Directorul config trebuie să permită scrierea PHP.
Păstrează acest fișier la actualizare și backup, dacă ai culori personalizate. Nu folosi permisiuni 777.
Nu este necesară modificarea bazei de date. API-ul CSS acceptă numai culori și gradiente validate.
Verifică lizibilitatea și contrastele după schimbarea culorilor.

Verificări V109: sintaxa PHP/JS, autentificarea/CSRF, salvarea gradientelor, respingerea CSS invalid,
separarea selectorilor de pagină/secțiune și hover-ul meniului au fost verificate local.
Testul complet în Chromium a fost blocat de politica mediului de testare. Testarea reală Botpress,
inclusiv deschiderea/închiderea conversației și redarea în iframe, trebuie confirmată în XAMPP/browser.
