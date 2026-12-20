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

function gamestore_shop_post_update_bestelstatus(&$sandbox) {
  $order_type = \Drupal::entityTypeManager()->getStorage('commerce_order_type')->load('default');
  $order_type->setWorkflowId('order_fulfillment');
  $order_type->save();
}

function gamestore_shop_post_update_winkelmandlink(&$sandbox) {
  $block = \Drupal::entityTypeManager()->getStorage('block')->load('gamestore_pro_cart');
  if ($block) {
    $settings = $block->get('settings');
    $settings['label'] = 'Winkelmand';
    $settings['dropdown'] = FALSE;
    $block->set('settings', $settings);
    $block->save();
  }
}

function gamestore_shop_post_update_laagste_prijs(&$sandbox) {
  $index = \Drupal::entityTypeManager()->getStorage('search_api_index')->load('producten');
  $fields = $index->get('field_settings');
  $fields['number'] = [
    'label' => 'Laagste prijs',
    'property_path' => 'aggregated_field',
    'type' => 'decimal',
    'configuration' => [
      'type' => 'min',
      'fields' => ['entity:commerce_product/variations:entity:price:number'],
    ],
  ];
  $index->set('field_settings', $fields);
  $index->save();
  $index->reindex();
  $index->indexItems();
}

function gamestore_shop_post_update_mailadres(&$sandbox) {
  $old = 'info@gamestore.be';
  $new = 'info@mvdgamestore.be';
  foreach (['block_content', 'node'] as $entity_type) {
    $storage = \Drupal::entityTypeManager()->getStorage($entity_type);
    foreach ($storage->loadMultiple() as $entity) {
      $changed = FALSE;
      foreach ($entity->getFields(FALSE) as $field) {
        if (!in_array($field->getFieldDefinition()->getType(), ['text_long', 'text_with_summary'], TRUE)) {
          continue;
        }
        foreach ($field as $item) {
          if (str_contains((string) $item->value, $old)) {
            $item->value = str_replace($old, $new, $item->value);
            $changed = TRUE;
          }
        }
      }
      if ($changed) {
        $entity->setNewRevision(TRUE);
        $entity->setRevisionLogMessage('E-mailadres aangepast naar ' . $new);
        $entity->setRevisionCreationTime(\Drupal::time()->getRequestTime());
        $entity->save();
      }
    }
  }
}

function gamestore_shop_post_update_categorieen(&$sandbox) {
  $entity_type_manager = \Drupal::entityTypeManager();
  $categories = [
    'Portal 2' => 'Action',
    'Stardew Valley' => 'RPG',
  ];
  foreach ($categories as $title => $name) {
    $terms = $entity_type_manager->getStorage('taxonomy_term')->loadByProperties(['vid' => 'productcategorie', 'name' => $name]);
    $term = reset($terms);
    if (!$term) {
      continue;
    }
    foreach ($entity_type_manager->getStorage('commerce_product')->loadByProperties(['title' => $title]) as $product) {
      $product->set('field_productcategorie', $term->id())->save();
    }
  }
}
