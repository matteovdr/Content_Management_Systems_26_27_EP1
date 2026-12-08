<?php
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;

$key = getenv('RAWG_KEY');
$client = \Drupal::httpClient();
$ua = ['User-Agent' => 'GamestoreSchoolProject/1.0 (student project)'];
$dir = 'public://covers';
\Drupal::service('file_system')->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY);

function slugify($s) {
  return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $s))), '-');
}

function rawg_image($client, $ua, $key, $title) {
  if (!$key) { return NULL; }
  $r = json_decode((string) $client->get('https://api.rawg.io/api/games', [
    'headers' => $ua, 'timeout' => 20,
    'query' => ['key' => $key, 'search' => $title, 'page_size' => 1],
  ])->getBody(), TRUE);
  $g = $r['results'][0] ?? NULL;
  return $g ? [$g['background_image'], 'RAWG: ' . $g['name']] : NULL;
}

function commons_image($client, $ua, $query) {
  $r = json_decode((string) $client->get('https://commons.wikimedia.org/w/api.php', [
    'headers' => $ua, 'timeout' => 20,
    'query' => [
      'action' => 'query', 'format' => 'json', 'generator' => 'search',
      'gsrsearch' => "filetype:bitmap $query", 'gsrnamespace' => 6, 'gsrlimit' => 8,
      'prop' => 'imageinfo', 'iiprop' => 'url|mime|extmetadata', 'iiurlwidth' => 800,
    ],
  ])->getBody(), TRUE);
  $pages = $r['query']['pages'] ?? [];
  usort($pages, fn($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));
  foreach ($pages as $p) {
    $i = $p['imageinfo'][0] ?? NULL;
    if ($i && $i['mime'] === 'image/jpeg' && !empty($i['thumburl'])) {
      $lic = $i['extmetadata']['LicenseShortName']['value'] ?? '?';
      $by = strip_tags($i['extmetadata']['Artist']['value'] ?? '?');
      return [$i['thumburl'], $p['title'] . " | $lic | $by"];
    }
  }
  return NULL;
}

// Zoekterm overschrijven als de titel geen goede foto oplevert.
$override = [
  'PlayStation 5' => 'PlayStation 5 console',
  'PlayStation 5 Digital Edition' => 'PlayStation 5 Digital Edition',
  'Xbox Series X' => 'Xbox Series X console',
  'Xbox Series S' => 'Xbox Series S console',
  'Nintendo Switch OLED' => 'Nintendo Switch OLED',
  'Steam Deck OLED' => 'Steam Deck',
  'DualSense Controller' => 'DualSense controller',
  'DualSense Edge' => 'DualSense Edge',
  'Xbox Wireless Controller' => 'Xbox Wireless Controller',
  'Nintendo Switch Pro Controller' => 'Nintendo Switch Pro Controller',
  'PULSE 3D Wireless Headset' => 'Pulse 3D headset',
  'Xbox Wireless Headset' => 'Xbox Wireless Headset',
  'Logitech G PRO X Headset' => 'Logitech G Pro X headset',
];

$credits = [];
$products = \Drupal::entityTypeManager()->getStorage('commerce_product')->loadMultiple();
foreach ($products as $p) {
  $title = $p->label();
  $slug = slugify($title);
  $own = DRUPAL_ROOT . "/../scripts/covers/$slug.jpg";
  $source = NULL;
  try {
    sleep(2);
    sleep(2);
    if (file_exists($own)) {
      $data = file_get_contents($own);
      $source = 'eigen bestand';
    }
    else {
      $hit = $p->bundle() === 'game'
        ? rawg_image($client, $ua, $key, $title)
        : commons_image($client, $ua, $override[$title] ?? $title);
      if (!$hit) { echo "GEEN RESULTAAT: $title\n"; continue; }
      $data = (string) $client->get($hit[0], ['headers' => $ua, 'timeout' => 30])->getBody();
      $source = $hit[1];
    }
    $file = \Drupal::service('file.repository')->writeData($data, "$dir/$slug.jpg", FileExists::Replace);
    $p->set('field_cover', ['target_id' => $file->id(), 'alt' => $title]);
    $p->save();
    $credits[] = "$title => $source";
    echo "OK  $title  <=  $source\n";
  }
  catch (\Throwable $e) {
    echo "FOUT $title: " . $e->getMessage() . "\n";
  }
}
file_put_contents(DRUPAL_ROOT . '/../scripts/COVER-CREDITS.txt', implode("\n", $credits) . "\n");
echo "\nBronnen opgeslagen in scripts/COVER-CREDITS.txt\n";
