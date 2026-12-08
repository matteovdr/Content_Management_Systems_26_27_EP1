<?php
$etm = \Drupal::entityTypeManager();
$fm = \Drupal::service('entity_field.manager');

foreach ($etm->getStorage('commerce_product_type')->loadMultiple() as $id => $t) {
  echo "product type $id -> variation types: " . implode(',', $t->getVariationTypeIds()) . "\n";
}

echo "\nstores: " . implode(',', array_keys($etm->getStorage('commerce_store')->loadMultiple())) . "\n";

echo "\n== attribuutwaarden ==\n";
foreach ($etm->getStorage('commerce_product_attribute')->loadMultiple() as $aid => $a) {
  echo "$aid: ";
  foreach ($etm->getStorage('commerce_product_attribute_value')->loadByProperties(['attribute' => $aid]) as $v) echo $v->label() . ' ; ';
  echo "\n";
}

echo "\n== taxonomie ==\n";
foreach (['platform', 'genre', 'uitgever', 'productcategorie'] as $vid) {
  echo "$vid: ";
  foreach ($etm->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid]) as $term) echo $term->id() . '=' . $term->label() . ' ; ';
  echo "\n";
}

echo "\n== toegestane waarden ==\n";
foreach ([['game', 'field_pegi'], ['console', 'field_opslagcapaciteit']] as [$b, $f]) {
  $d = $fm->getFieldDefinitions('commerce_product', $b)[$f];
  echo "$b.$f: " . json_encode($d->getFieldStorageDefinition()->getSetting('allowed_values')) . "\n";
}

echo "\n== bestaande producten ==\n";
foreach ($etm->getStorage('commerce_product')->loadMultiple() as $p) echo $p->id() . ' [' . $p->bundle() . '] ' . $p->label() . "\n";
