<?php
$d = \Drupal::service('entity_display.repository')->getViewDisplay('commerce_product', 'game', 'default');
foreach (['field_cover','field_genre','field_uitgever','field_productcategorie','field_platform','field_release_date','field_pegi','field_multiplayer','field_trailer','body'] as $f) {
  if ($c = $d->getComponent($f)) {
    $c['label'] = 'hidden';
    if ($f === 'field_cover') { $c['settings']['image_style'] = 'large'; }
    if ($f === 'field_release_date') { $c['settings']['format_type'] = 'html_date'; }
    $d->setComponent($f, $c);
  }
}
$d->save();
echo "OK\n";
