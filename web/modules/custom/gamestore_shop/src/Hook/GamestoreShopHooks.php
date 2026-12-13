<?php

namespace Drupal\gamestore_shop\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

class GamestoreShopHooks {

  use StringTranslationTrait;

  #[Hook('form_views_exposed_form_alter')]
  public function viewsExposedFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (isset($form['sort_order'])) {
      $form['sort_order']['#title'] = $this->t('Volgorde');
    }
    if (isset($form['search_api_fulltext'])) {
      $form['search_api_fulltext']['#attributes']['placeholder'] = $this->t('Zoek een game, console of accessoire…');
    }
  }

}
