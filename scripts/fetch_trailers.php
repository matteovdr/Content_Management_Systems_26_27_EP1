<?php

/**
 * @file
 * Vult field_trailer van alle games met een YouTube-trailer.
 *
 * Gebruik:
 *   ddev drush scr scripts/fetch_trailers.php
 *   ddev exec "FORCE=1 drush scr scripts/fetch_trailers.php"   (alles overschrijven)
 *
 * Volgorde per game:
 *   1. scripts/trailers.json (override: {"Titel": "https://www.youtube.com/watch?v=ID"})
 *   2. eerste YouTube-zoekresultaat voor "<titel> official trailer"
 */

$dir = DRUPAL_ROOT . '/../scripts';
$overrides = [];
if (is_file("$dir/trailers.json")) {
  $overrides = json_decode(file_get_contents("$dir/trailers.json"), TRUE) ?: [];
}

$search_names = [
  'FIFA 26' => 'EA SPORTS FC 26',
];

$force = (bool) getenv('FORCE');
$client = \Drupal::httpClient();
$log = [];

$products = \Drupal::entityTypeManager()->getStorage('commerce_product')
  ->loadByProperties(['type' => 'game']);

foreach ($products as $product) {
  $title = $product->label();

  if (!$force && !$product->get('field_trailer')->isEmpty()) {
    $log[] = "SKIP  $title (heeft al een trailer)";
    continue;
  }

  $url = NULL;
  $note = '';

  if (!empty($overrides[$title])) {
    $url = $overrides[$title];
    $note = 'trailers.json';
  }
  else {
    $query = ($search_names[$title] ?? $title) . ' official trailer';
    try {
      sleep(2);
      $response = $client->get('https://www.youtube.com/results', [
        'query' => ['search_query' => $query, 'sp' => 'EgIQAQ=='],
        'headers' => [
          'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
          'Accept-Language' => 'en-US,en;q=0.9',
          'Cookie' => 'SOCS=CAI; CONSENT=YES+cb',
        ],
        'timeout' => 20,
      ]);
      $html = (string) $response->getBody();
      if (preg_match('/"videoRenderer":\{"videoId":"([\w-]{11})".*?"title":\{"runs":\[\{"text":"(.*?)"\}/s', $html, $m)) {
        $url = 'https://www.youtube.com/watch?v=' . $m[1];
        $note = 'YouTube: ' . json_decode('"' . $m[2] . '"');
      }
    }
    catch (\Throwable $e) {
      $log[] = "FOUT  $title: " . $e->getMessage();
      continue;
    }
  }

  if (!$url) {
    $log[] = "GEEN RESULTAAT  $title";
    continue;
  }

  $product->set('field_trailer', ['uri' => $url, 'title' => 'Officiële trailer']);
  $product->save();
  $log[] = "OK    $title  =>  $url  ($note)";
}

file_put_contents("$dir/TRAILER-REVIEW.txt", implode("\n", $log) . "\n");
echo implode("\n", $log) . "\n";
echo "\nLog opgeslagen in scripts/TRAILER-REVIEW.txt\n";
