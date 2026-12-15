<?php

function gamestore_shop_post_update_dutch_variation_titles(&$sandbox) {
  $storage = \Drupal::entityTypeManager()->getStorage('commerce_product_variation');
  foreach ($storage->loadMultiple() as $variation) {
    $variation->save();
  }
}

function gamestore_shop_post_update_over_ons(&$sandbox) {
  $entity_type_manager = \Drupal::entityTypeManager();

  $links = $entity_type_manager->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'main', 'title' => 'About']);
  foreach ($links as $link) {
    $link->set('title', 'Over ons')->save();
  }

  $nodes = $entity_type_manager->getStorage('node')->loadByProperties(['type' => 'basic_page', 'title' => 'About']);
  foreach ($nodes as $node) {
    $alias = $node->get('path')->alias;
    $node->setTitle('Over ons');
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Titel About hernoemd naar Over ons');
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    if ($alias) {
      $node->set('path', ['alias' => $alias, 'pathauto' => 0]);
    }
    $node->save();
  }
}

function gamestore_shop_post_update_profielen_afsluiten(&$sandbox) {
  user_role_revoke_permissions('authenticated', ['access user profiles']);
}
