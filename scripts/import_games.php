<?php

/**
 * @file
 * Testdata: maakt games (product + variatie) aan.
 *
 * Uitvoeren: ddev drush php:script scripts/import_games.php
 */

use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\Product;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\taxonomy\Entity\Term;

$etm = \Drupal::entityTypeManager();

/**
 * Zoekt een term op naam, of maakt hem aan.
 */
function gs_term(string $vid, string $name, ?string $parent = NULL): int {
  $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')
    ->loadByProperties(['vid' => $vid, 'name' => $name]);
  if ($terms) {
    return (int) reset($terms)->id();
  }
  $values = ['vid' => $vid, 'name' => $name];
  if ($parent) {
    $values['parent'] = [gs_term($vid, $parent)];
  }
  $term = Term::create($values);
  $term->save();
  return (int) $term->id();
}

/**
 * Zoekt een attribuutwaarde (Platform, Edition, Condition), of maakt ze aan.
 */
function gs_attr(string $attribute, string $name): int {
  $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_attribute_value');
  $values = $storage->loadByProperties(['attribute' => $attribute, 'name' => $name]);
  if ($values) {
    return (int) reset($values)->id();
  }
  $value = $storage->create(['attribute' => $attribute, 'name' => $name]);
  $value->save();
  return (int) $value->id();
}

$store = $etm->getStorage('commerce_store')->loadDefault();
$variation_storage = $etm->getStorage('commerce_product_variation');

// Is release date een datum of datum+tijd?
$date_def = \Drupal::service('entity_field.manager')
  ->getFieldDefinitions('commerce_product', 'game')['field_release_date'];
$date_suffix = $date_def->getSetting('datetime_type') === 'datetime' ? 'T12:00:00' : '';

// sku, titel, platform, genre, categorie, uitgever, datum, pegi, multiplayer, prijs
$games = [
  ['ZELDA-TOTK-NSW', 'The Legend of Zelda: Tears of the Kingdom', 'Nintendo Switch', 'Action', 'Action', 'Nintendo', '2023-05-12', 12, FALSE, '59.99'],
  ['MK8D-NSW', 'Mario Kart 8 Deluxe', 'Nintendo Switch', 'Sport', 'Racing', 'Nintendo', '2017-04-28', 3, TRUE, '59.99'],
  ['ACM-PS5', "Assassin's Creed Mirage", 'PS5', 'Action', 'Action', 'Ubisoft', '2023-10-05', 18, FALSE, '49.99'],
  ['BF2042-PC', 'Battlefield 2042', 'PC', 'Shooter', 'Action', 'EA', '2021-11-19', 16, TRUE, '29.99'],
  ['WITCHER3-PC', 'The Witcher 3: Wild Hunt', 'PC', 'RPG', 'RPG', 'CD Projekt', '2015-05-19', 18, FALSE, '29.99'],
  ['HADES-XSX', 'Hades', 'Xbox Series X', 'Indie', 'Action', 'Supergiant Games', '2020-09-17', 12, FALSE, '24.99'],
  ['FH5-XSX', 'Forza Horizon 5', 'Xbox Series X', 'Sport', 'Racing', 'Xbox Game Studios', '2021-11-09', 3, TRUE, '49.99'],
  ['BG3-PC', "Baldur's Gate 3", 'PC', 'RPG', 'RPG', 'Larian Studios', '2023-08-03', 18, TRUE, '59.99'],
];

foreach ($games as [$sku, $title, $platform, $genre, $category, $publisher, $date, $pegi, $multi, $price]) {
  if ($variation_storage->loadBySku($sku)) {
    echo "Overgeslagen (bestaat al): $sku\n";
    continue;
  }

  $variation = ProductVariation::create([
    'type' => 'game_variation',
    'sku' => $sku,
    'price' => new Price($price, 'EUR'),
    'status' => 1,
    'attribute_platform' => gs_attr('platform', $platform),
    'attribute_edition' => gs_attr('edition', 'Standard'),
    'attribute_condition' => gs_attr('condition', 'New'),
  ]);
  $variation->save();

  $product = Product::create([
    'type' => 'game',
    'title' => $title,
    'uid' => 1,
    'status' => 1,
    'stores' => [$store],
    'variations' => [$variation],
    'field_platform' => [gs_term('platform', $platform)],
    'field_genre' => [gs_term('genre', $genre)],
    'field_productcategorie' => [gs_term('productcategorie', $category, 'Games')],
    'field_uitgever' => [gs_term('uitgever', $publisher)],
    'field_release_date' => $date . $date_suffix,
    'field_pegi' => $pegi,
    'field_multiplayer' => $multi ? 1 : 0,
  ]);
  $product->save();

  echo "Aangemaakt: $title\n";
}
