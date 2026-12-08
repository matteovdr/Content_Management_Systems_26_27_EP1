<?php
$repo = \Drupal::service('entity_display.repository');
$fields = [
  'accessoire' => ['field_cover','field_merk','field_platform','field_productcategorie','body'],
  'console' => ['field_cover','field_merk','field_opslagcapaciteit','field_platform','field_productcategorie','body'],
];
foreach ($fields as $bundle => $list) {
  $d = $repo->getViewDisplay('commerce_product', $bundle, 'default');
  foreach ($list as $f) {
    if ($c = $d->getComponent($f)) {
      $c['label'] = 'hidden';
      if ($f === 'field_cover') { $c['settings']['image_style'] = 'large'; }
      $d->setComponent($f, $c);
    }
  }
  $d->save();
  echo "OK $bundle\n";
}
