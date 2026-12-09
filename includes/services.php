<?php
declare(strict_types=1);

// Funcții pentru servicii: denumiri, categorii și imagini.

function serviceSlug(string $value): string
{
    $value = trim(mb_strtolower($value));
    $value = strtr($value, [
        'ă' => 'a', 'â' => 'a', 'î' => 'i',
        'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't',
    ]);

    return trim(preg_replace('/[^a-z0-9]+/u', '-', $value) ?: '', '-');
}



// Configurează o singură dată structura nouă cu 8 categorii de servicii.
// După aplicare, serviciile rămân complet editabile din Admin.
function ensureServicePresetV44(PDO $pdo): void
{
    try {
        $marker = $pdo->prepare('SELECT content_value FROM site_content WHERE content_key = ? LIMIT 1');
        $marker->execute(['services_preset_v44']);
        if ((string) $marker->fetchColumn() === '1') {
            return;
        }

        $preset = [
            'poligrafie' => [
                'name' => 'Poligrafie',
                'card_title' => 'Print pentru prezentare și promovare',
                'card_text' => 'Materiale tipărite pentru comunicarea zilnică a brandului.',
                'detail_title' => 'Materiale tipărite pentru prezentare, promovare și vânzare',
                'detail_text' => 'Realizăm materiale tipărite pentru companii, magazine, restaurante, campanii și evenimente. Formatul și finisarea se aleg în funcție de modul în care materialul va fi folosit.',
                'examples' => "Etichete și stickere pentru produse\nMeniuri și fișe de preț\nMateriale promoționale și pliante\nPrint personalizat pentru campanii",
                'sort_order' => 10,
                'images' => ['images/tipar_mare.jpg','images/inghetata_uv.jpg','images/inghetata-uv1.jpg'],
            ],
            'tipar-mare' => [
                'name' => 'Print format mare',
                'card_title' => 'Vizibilitate la scară mare',
                'card_text' => 'Print pentru suprafețe, vitrine, panouri și materiale de promovare.',
                'detail_title' => 'Print de mari dimensiuni pentru interior și exterior',
                'detail_text' => 'Pregătim soluții de print pentru spații comerciale, evenimente, vitrine și promovare exterioară. Alegem suportul potrivit astfel încât grafica să rămână clară și vizibilă în contextul în care este montată.',
                'examples' => "Bannere publicitare\nPostere și afișe\nAutocolant și One Way Vision\nPrint pentru interior și exterior",
                'sort_order' => 20,
                'images' => ['images/tipar_mare.jpg','images/plotter-2.jpg','images/inghetata_uv.jpg'],
            ],
            'taiere-plotter' => [
                'name' => 'Tăiere Plotter',
                'card_title' => 'Decupare precisă pentru forme și aplicații',
                'card_text' => 'Decupare de folie, autocolant, hârtie și elemente grafice personalizate.',
                'detail_title' => 'Tăiere plotter pentru autocolant, folie și forme personalizate',
                'detail_text' => 'Tăierea plotter este potrivită pentru inscripții, decor, etichete și elemente grafice care trebuie decupate curat. Putem adapta forma și dimensiunea după grafica proiectului.',
                'examples' => "Decupare autocolant\nTăiere folie\nTăiere hârtie și carton\nForme și inscripții personalizate",
                'sort_order' => 30,
                'images' => ['images/taiere_plotter.jpg','images/plotter-2.jpg','images/inghetata-uv1.jpg'],
            ],
            'laser' => [
                'name' => 'Tăiere & Gravare Laser',
                'card_title' => 'Detalii precise, tăiate și gravate',
                'card_text' => 'Tăiere și gravare pentru plexiglas, PVC, lemn și alte materiale compatibile.',
                'detail_title' => 'Tăiere și gravare laser pentru elemente personalizate',
                'detail_text' => 'Tehnologia laser permite realizarea unor contururi curate, detalii fine și gravuri personalizate. Este potrivită pentru elemente decorative, semnalistică, accesorii și piese realizate la comandă.',
                'examples' => "Tăiere plexiglas\nTăiere PVC și lemn\nGravare personalizată\nElemente decorative și forme speciale",
                'sort_order' => 40,
                'images' => ['images/taiere_laser.jpg','images/litere_volum2.jpg','images/box.jpg'],
            ],
            'standuri' => [
                'name' => 'Standuri & Expoziționale',
                'card_title' => 'Soluții pentru prezentare și evenimente',
                'card_text' => 'Standuri și sisteme vizuale pentru promovare, expoziții și puncte de prezentare.',
                'detail_title' => 'Standuri pentru prezentare, expoziții și promovare',
                'detail_text' => 'Realizăm soluții de prezentare pentru evenimente, showroom-uri, expoziții și spații comerciale. Configurația se adaptează spațiului, graficii și modului în care va fi utilizat standul.',
                'examples' => "Roll-up și X-Stand\nA-Stand și Pop-up\nFotostanduri\nStanduri și panouri publicitare",
                'sort_order' => 50,
                'images' => ['images/stand sticla.jpg','images/cub-sticla.jpg','images/box.jpg'],
            ],
            'posm' => [
                'name' => 'P.O.S.M.',
                'card_title' => 'Materiale pentru retail și promovare',
                'card_text' => 'Display-uri și suporturi realizate pentru produse, campanii și puncte de vânzare.',
                'detail_title' => 'Materiale pentru expunere, retail și campanii promoționale',
                'detail_text' => 'P.O.S.M. include elementele folosite pentru prezentarea produselor și susținerea campaniilor direct în punctul de vânzare. Realizăm forme și dimensiuni adaptate produsului și spațiului.',
                'examples' => "Display-uri și suporturi\nSuporturi pentru meniuri\nUrne și lototron\nElemente promoționale pentru retail",
                'sort_order' => 60,
                'images' => ['images/box.jpg','images/cub-sticla.jpg','images/stand sticla.jpg'],
            ],
            'volum' => [
                'name' => 'Litere volumetrice & Luminoase',
                'card_title' => 'Semnalistică ce face brandul vizibil',
                'card_text' => 'Litere, logo-uri și casete luminoase pentru fațade și interior.',
                'detail_title' => 'Litere volumetrice și soluții luminoase pentru branduri',
                'detail_text' => 'Transformăm logo-ul și identitatea vizuală în elemente tridimensionale pentru fațade, recepții și spații comerciale. Putem integra iluminare frontală, contrajur sau casete luminoase.',
                'examples' => "Litere volumetrice\nLitere cu iluminare\nLitere cu contrajur\nCasete luminoase",
                'sort_order' => 70,
                'images' => ['images/BonjourLightBox.jpg','images/good-break.jpg','images/litere_volum1.jpg'],
            ],
            'auto' => [
                'name' => 'Branding Auto',
                'card_title' => 'Publicitate în mișcare pentru afacerea ta',
                'card_text' => 'Colantare și grafică publicitară pentru autoturisme și flote comerciale.',
                'detail_title' => 'Branding auto pentru autoturisme, microbuze și flote',
                'detail_text' => 'Transformăm vehiculele în suporturi vizuale pentru brand prin colantare integrală sau parțială. Grafica poate include logo, servicii și date de contact, adaptate formei fiecărui vehicul.',
                'examples' => "Colantare autoturisme\nBranding microbuze\nBranding camioane și autobuze\nGrafică publicitară pentru flote",
                'sort_order' => 80,
                'images' => ['images/brand_auto1.jpg','images/brand_auto2.jpg','images/brand_auto1.jpg'],
            ],
        ];

        $pdo->beginTransaction();

        $find = $pdo->prepare('SELECT id FROM services WHERE slug = ? LIMIT 1');
        $update = $pdo->prepare(
            'UPDATE services SET name=:name, card_title=:card_title, card_text=:card_text, detail_title=:detail_title, detail_text=:detail_text, examples=:examples, btn_examples=:btn_examples, btn_quote=:btn_quote, sort_order=:sort_order, is_active=1 WHERE slug=:slug'
        );

        foreach ($preset as $slug => $item) {
            $find->execute([$slug]);
            $id = $find->fetchColumn();

            if ($id) {
                $update->execute([
                    'name' => $item['name'], 'card_title' => $item['card_title'], 'card_text' => $item['card_text'],
                    'detail_title' => $item['detail_title'], 'detail_text' => $item['detail_text'], 'examples' => $item['examples'],
                    'btn_examples' => 'Vezi exemple', 'btn_quote' => 'Solicită o ofertă', 'sort_order' => $item['sort_order'], 'slug' => $slug,
                ]);
                continue;
            }

            $fields = [
                'slug' => $slug, 'name' => $item['name'], 'card_title' => $item['card_title'], 'card_text' => $item['card_text'],
                'detail_title' => $item['detail_title'], 'detail_text' => $item['detail_text'], 'examples' => $item['examples'],
                'btn_examples' => 'Vezi exemple', 'btn_quote' => 'Solicită o ofertă', 'sort_order' => $item['sort_order'], 'is_active' => 1,
            ];
            for ($i = 1; $i <= 3; $i++) {
                $fields["image{$i}"] = $item['images'][$i - 1] ?? '';
                $fields["image{$i}_crop_x"] = 50;
                $fields["image{$i}_crop_y"] = 50;
                $fields["image{$i}_zoom"] = 1;
                $fields["image{$i}_rotation"] = 0;
                $fields["image{$i}_fit"] = 'cover';
            }
            $fields['image1_card_crop_x'] = 50;
            $fields['image1_card_crop_y'] = 50;
            $fields['image1_card_zoom'] = 1;
            $fields['image1_card_rotation'] = 0;
            $fields['image1_card_fit'] = 'cover';

            $columns = implode(', ', array_keys($fields));
            $values = implode(', ', array_map(static fn(string $key): string => ':' . $key, array_keys($fields)));
            $pdo->prepare("INSERT INTO services ({$columns}) VALUES ({$values})")->execute($fields);
        }

        // Denumirea proiectelor existente rămâne sincronizată cu serviciul ales.
        foreach (['poligrafie','laser','posm','volum','auto'] as $slug) {
            $pdo->prepare('UPDATE projects SET service = ? WHERE category = ?')->execute([$preset[$slug]['name'], $slug]);
        }

        $pdo->prepare(
            'INSERT INTO site_content (content_key, content_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE content_value = VALUES(content_value), updated_at = CURRENT_TIMESTAMP'
        )->execute(['services_preset_v44', '1']);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Service preset V44: ' . $e->getMessage());
    }
}

// Se iau serviciile din BD în ordinea setată în admin.
function getServices(PDO $pdo, bool $activeOnly = false): array
{
    ensureServicePresetV44($pdo);
    $sql = 'SELECT * FROM services'
         . ($activeOnly ? ' WHERE is_active = 1' : '')
         . ' ORDER BY sort_order ASC, id ASC';

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Se pregătesc serviciile pentru listele de categorii.
function serviceCategories(PDO $pdo): array
{
    $categories = [];

    foreach (getServices($pdo, true) as $service) {
        $categories[(string) $service['slug']] = (string) $service['name'];
    }

    return $categories;
}

// Se verifică și se salvează imaginea unui serviciu.
function saveServiceUpload(array $file): string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Nu a fost selectată imaginea.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Imaginea nu s-a încărcat corect.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format neacceptat. Folosește JPG, PNG, WEBP sau GIF.');
    }
    if ($size < 1 || $size > 8 * 1024 * 1024) {
        throw new RuntimeException('Imaginea trebuie să aibă maximum 8 MB.');
    }

    $dir = dirname(__DIR__) . '/uploads/homepage';

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Nu s-a putut crea uploads/homepage.');
    }

    $name = 'service-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4))
          . '.' . $allowed[$mime];

    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        throw new RuntimeException('Imaginea nu a putut fi salvată.');
    }

    return 'uploads/homepage/' . $name;
}