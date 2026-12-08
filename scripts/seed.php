<?php
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\file\Entity\File;
use Drupal\taxonomy\Entity\Term;

$etm = \Drupal::entityTypeManager();
$fm = \Drupal::service('entity_field.manager');
$format = filter_default_format();

function term_id($vid, $name) {
  $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid, 'name' => $name]);
  if ($terms) { return reset($terms)->id(); }
  $t = Term::create(['vid' => $vid, 'name' => $name]);
  $t->save();
  echo "  nieuwe term $vid: $name\n";
  return $t->id();
}

function attr_id($attr, $label) {
  $v = \Drupal::entityTypeManager()->getStorage('commerce_product_attribute_value')->loadByProperties(['attribute' => $attr, 'name' => $label]);
  return $v ? reset($v)->id() : NULL;
}

function slugify($s) {
  return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $s))), '-');
}

function hsl2rgb($h, $s, $l) {
  $c = (1 - abs(2 * $l - 1)) * $s;
  $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
  $m = $l - $c / 2;
  [$r, $g, $b] = match (true) {
    $h < 60 => [$c, $x, 0], $h < 120 => [$x, $c, 0], $h < 180 => [0, $c, $x],
    $h < 240 => [0, $x, $c], $h < 300 => [$x, 0, $c], default => [$c, 0, $x],
  };
  return [(int) (($r + $m) * 255), (int) (($g + $m) * 255), (int) (($b + $m) * 255)];
}

/** Eigen foto uit scripts/covers/<slug>.jpg, anders een gegenereerde cover. */
function make_cover($title, $label) {
  $slug = slugify($title);
  $own = DRUPAL_ROOT . "/../scripts/covers/$slug.jpg";
  $dir = 'public://covers';
  \Drupal::service('file_system')->prepareDirectory($dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);
  if (file_exists($own)) {
    $data = file_get_contents($own);
  }
  else {
    $w = 640; $h = 800;
    $img = imagecreatetruecolor($w, $h);
    $hue = crc32($title) % 360;
    [$r1, $g1, $b1] = hsl2rgb($hue, 0.6, 0.30);
    [$r2, $g2, $b2] = hsl2rgb(($hue + 40) % 360, 0.7, 0.10);
    for ($y = 0; $y < $h; $y++) {
      $t = $y / $h;
      $c = imagecolorallocate($img, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
      imageline($img, 0, $y, $w, $y, $c);
    }
    $white = imagecolorallocate($img, 255, 255, 255);
    $orange = imagecolorallocate($img, 255, 138, 0);
    imagefilledrectangle($img, 40, 60, 100, 68, $orange);
    $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
    $lines = explode("\n", wordwrap($title, 14, "\n", TRUE));
    $y = 330;
    foreach ($lines as $line) {
      if (file_exists($font) && function_exists('imagettftext')) {
        imagettftext($img, 40, 0, 40, $y, $white, $font, $line);
        $y += 58;
      }
      else {
        imagestring($img, 5, 40, $y, $line, $white);
        $y += 24;
      }
    }
    if (file_exists($font) && function_exists('imagettftext')) {
      imagettftext($img, 18, 0, 40, 740, $orange, $font, strtoupper($label));
    }
    else {
      imagestring($img, 4, 40, 740, strtoupper($label), $orange);
    }
    ob_start();
    imagejpeg($img, NULL, 88);
    $data = ob_get_clean();
    imagedestroy($img);
  }
  $file = \Drupal::service('file.repository')->writeData($data, "$dir/$slug.jpg", \Drupal\Core\File\FileExists::Replace);
  return ['target_id' => $file->id(), 'alt' => $title];
}

function exists($title, $bundle) {
  return (bool) \Drupal::entityTypeManager()->getStorage('commerce_product')->loadByProperties(['title' => $title, 'type' => $bundle]);
}

$date_type = $fm->getFieldDefinitions('commerce_product', 'game')['field_release_date']->getFieldStorageDefinition()->getSetting('datetime_type');
$fmt_date = fn($d) => $date_type === 'date' ? $d : $d . 'T12:00:00';

/* ---------- GAMES ---------- */
// titel, platform, genre, uitgever, pegi, release, prijs, multiplayer, categorie-id, beschrijving
$games = [
  ['God of War Ragnarök', 'PS5', 'Action', 'Sony Interactive Entertainment', 18, '2022-11-09', 59.99, 0, 22, 'Kratos en Atreus trekken door de negen rijken terwijl Ragnarök dichterbij komt. Een episch actieavontuur vol vechtkunst en Noorse mythologie.'],
  ['Elden Ring', 'PS5', 'RPG', 'Bandai Namco', 16, '2022-02-25', 49.99, 1, 23, 'Verken de open wereld van de Lands Between in dit uitdagende actierollenspel, gemaakt door FromSoftware en George R.R. Martin.'],
  ['Red Dead Redemption 2', 'PC', 'Action', 'Rockstar Games', 18, '2018-10-26', 39.99, 1, 22, 'Een western in een enorme open wereld. Volg Arthur Morgan en de Van der Linde-bende in het einde van het Wilde Westen.'],
  ['Gran Turismo 7', 'PS5', 'Racing', 'Sony Interactive Entertainment', 3, '2022-03-04', 49.99, 1, 25, 'De ultieme autosimulator met honderden wagens, realistische circuits en een uitgebreide carrièremodus.'],
  ['Super Mario Odyssey', 'Nintendo Switch', 'Action', 'Nintendo', 7, '2017-10-27', 49.99, 0, 22, 'Mario reist met zijn hoed Cappy door kleurrijke koninkrijken om Bowser te stoppen. Een van de beste platformgames ooit.'],
  ['Halo Infinite', 'Xbox Series X', 'Shooter', 'Xbox Game Studios', 16, '2021-12-08', 39.99, 1, 27, 'Master Chief keert terug in een open campagne en een gratis multiplayer met snelle gevechten.'],
  ['Cyberpunk 2077', 'PC', 'RPG', 'CD Projekt', 18, '2020-12-10', 29.99, 0, 23, 'Een open-wereldrollenspel in Night City, waar jij als huurling V je eigen pad kiest tussen technologie en macht.'],
  ['Stardew Valley', 'Nintendo Switch', 'Indie', 'ConcernedApe', 3, '2016-02-26', 14.99, 1, 24, 'Erf de boerderij van je grootvader, teel gewassen, vis, mijn en bouw relaties op in het dorpje Pelican Town.'],
  ['Resident Evil 4', 'PS5', 'Action', 'Capcom', 18, '2023-03-24', 39.99, 0, 22, 'De remake van de horrorklassieker. Leon Kennedy moet de dochter van de president redden uit een Spaans dorp.'],
  ['NBA 2K25', 'PS5', 'Sport', '2K', 3, '2024-09-06', 59.99, 1, 24, 'Basketbal met realistische spelers, MyCareer en online competities.'],
  ['DOOM Eternal', 'PC', 'Shooter', 'Bethesda', 18, '2020-03-20', 19.99, 1, 22, 'Rip en scheur door de hel in razendsnelle gevechten met de Doom Slayer.'],
  ['Portal 2', 'PC', 'Puzzel', 'Valve', 12, '2011-04-19', 9.99, 1, 24, 'Los vernuftige puzzels op met het portalkanon, samen met humor van GLaDOS en Wheatley.'],
];

echo "== games ==\n";
foreach ($games as [$title, $platform, $genre, $pub, $pegi, $date, $price, $multi, $cat, $desc]) {
  if (exists($title, 'game')) { echo "bestaat al: $title\n"; continue; }
  $variations = [];
  foreach ([['Standard', 'New', 1.0, 'STD-NEW'], ['Standard', 'Used', 0.7, 'STD-USED'], ['Deluxe', 'New', 1.3, 'DLX-NEW']] as [$ed, $cond, $factor, $code]) {
    $v = ProductVariation::create([
      'type' => 'game_variation',
      'sku' => strtoupper(slugify($title)) . '-' . $code . '-' . strtoupper(slugify($platform)),
      'title' => "$title ($ed, $cond)",
      'status' => 1,
      'price' => new Price((string) round($price * $factor, 2), 'EUR'),
      'attribute_platform' => attr_id('platform', $platform),
      'attribute_edition' => attr_id('edition', $ed),
      'attribute_condition' => attr_id('condition', $cond),
    ]);
    $v->save();
    $variations[] = $v;
  }
  $p = Product::create([
    'type' => 'game', 'title' => $title, 'uid' => 1, 'status' => 1, 'stores' => [1],
    'body' => ['value' => "<p>$desc</p>", 'format' => $format],
    'variations' => $variations,
    'field_cover' => make_cover($title, $platform . ' · ' . $genre),
    'field_genre' => [term_id('genre', $genre)],
    'field_uitgever' => [term_id('uitgever', $pub)],
    'field_platform' => [term_id('platform', $platform)],
    'field_productcategorie' => [$cat],
    'field_pegi' => $pegi,
    'field_multiplayer' => $multi,
    'field_release_date' => $fmt_date($date),
  ]);
  $p->save();
  echo "aangemaakt: $title\n";
}

/* ---------- HARDWARE ---------- */
$hw_prod = function ($bundle, $title, $platform, $merk, $cat, $price, $colors, $desc, $storage = NULL) use ($format) {
  if (exists($title, $bundle)) { echo "bestaat al: $title\n"; return; }
  $variations = [];
  foreach ($colors as $color) {
    $v = ProductVariation::create([
      'type' => 'hardware_variation',
      'sku' => strtoupper(slugify($title)) . '-' . strtoupper(slugify($color)),
      'title' => "$title ($color)",
      'status' => 1,
      'price' => new Price((string) $price, 'EUR'),
      'attribute_color' => attr_id('color', $color),
      'attribute_condition' => attr_id('condition', 'New'),
    ]);
    $v->save();
    $variations[] = $v;
  }
  $values = [
    'type' => $bundle, 'title' => $title, 'uid' => 1, 'status' => 1, 'stores' => [1],
    'body' => ['value' => "<p>$desc</p>", 'format' => $format],
    'variations' => $variations,
    'field_cover' => make_cover($title, $bundle === 'console' ? 'Console' : 'Accessoire'),
    'field_merk' => $merk,
    'field_platform' => [term_id('platform', $platform)],
    'field_productcategorie' => [$cat],
  ];
  if ($storage) { $values['field_opslagcapaciteit'] = $storage; }
  Product::create($values)->save();
  echo "aangemaakt: $title\n";
};

echo "== consoles ==\n";
// bundle, titel, platform, merk, categorie, prijs, kleuren, beschrijving, opslag
$hw_prod('console', 'Xbox Series X', 'Xbox Series X', 'Microsoft', 27, 499.99, ['Zwart'], 'De krachtigste Xbox ooit: 4K-gaming tot 120 fps, razendsnelle SSD en Game Pass-ondersteuning.', '1_tb');
$hw_prod('console', 'Xbox Series S', 'Xbox Series S', 'Microsoft', 27, 299.99, ['Wit', 'Zwart'], 'Compacte next-gen console voor wie digitaal wil gamen met snelle laadtijden.', '512_gb');
$hw_prod('console', 'Nintendo Switch OLED', 'Nintendo Switch', 'Nintendo', 28, 349.99, ['Wit', 'Blauw', 'Rood'], 'Hybride console met een levendig OLED-scherm, voor thuis op tv en onderweg.');
$hw_prod('console', 'PlayStation 5 Digital Edition', 'PS5', 'Sony', 26, 449.99, ['Wit'], 'De PS5 zonder schijfstation: ultrasnelle SSD, 4K en de DualSense-controller.', '825_gb');
$hw_prod('console', 'Steam Deck OLED', 'PC', 'Valve', 11, 569.99, ['Zwart'], 'Draagbare gaming-pc met OLED-scherm waarmee je je Steam-bibliotheek overal speelt.', '512_gb');

echo "== accessoires ==\n";
$hw_prod('accessoire', 'Xbox Wireless Controller', 'Xbox Series X', 'Microsoft', 29, 59.99, ['Zwart', 'Wit', 'Blauw', 'Rood'], 'Draadloze controller met comfortabele grip en Bluetooth voor Xbox en pc.');
$hw_prod('accessoire', 'Nintendo Switch Pro Controller', 'Nintendo Switch', 'Nintendo', 29, 69.99, ['Zwart'], 'Traditionele controller met bewegingssensoren en HD-rumble voor de Switch.');
$hw_prod('accessoire', 'DualSense Edge', 'PS5', 'Sony', 29, 219.99, ['Wit'], 'Pro-controller voor PS5 met verwisselbare sticks, extra knoppen en instelbare profielen.');
$hw_prod('accessoire', 'PULSE 3D Wireless Headset', 'PS5', 'Sony', 30, 99.99, ['Wit', 'Zwart'], 'Draadloze headset met 3D-audio, speciaal afgestemd op de PS5.');
$hw_prod('accessoire', 'Xbox Wireless Headset', 'Xbox Series X', 'Microsoft', 30, 109.99, ['Zwart'], 'Draadloze headset met spatial audio en automatische microfoon-demping.');
$hw_prod('accessoire', 'Logitech G PRO X Headset', 'PC', 'Logitech', 30, 129.99, ['Zwart'], 'Pro-esports headset met Blue VO!CE-microfoon en stevige geluidskwaliteit.');

/* ---------- TRAILERS (optioneel) ---------- */
$tfile = DRUPAL_ROOT . '/../scripts/trailers.json';
if (file_exists($tfile)) {
  echo "== trailers ==\n";
  foreach (json_decode(file_get_contents($tfile), TRUE) as $title => $url) {
    $found = $etm->getStorage('commerce_product')->loadByProperties(['title' => $title, 'type' => 'game']);
    if ($found) {
      $p = reset($found);
      $p->set('field_trailer', ['uri' => $url, 'title' => "Trailer $title"]);
      $p->save();
      echo "trailer: $title\n";
    }
  }
}
echo "Klaar.\n";
