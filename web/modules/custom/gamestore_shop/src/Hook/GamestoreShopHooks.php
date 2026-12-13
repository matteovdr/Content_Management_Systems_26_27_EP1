<?php

namespace Drupal\gamestore_shop\Hook;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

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

  #[Hook('form_alter')]
  public function checkoutFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (!str_starts_with($form_id, 'commerce_checkout_flow_')) {
      return;
    }
    if (isset($form['completion_register']['user_picture'])) {
      $form['completion_register']['user_picture']['#access'] = FALSE;
    }
    if (empty($form['review'])) {
      return;
    }
    foreach ($form['review'] as $key => &$element) {
      if (!str_starts_with((string) $key, '#') && is_array($element) && isset($element['#title'])) {
        $title = (string) $element['#title'];
        if (str_contains($title, 'checkout-review-edit-link')) {
          $element['#title'] = Markup::create(str_replace('>Edit</a>', '>' . $this->t('Wijzigen') . '</a>', $title));
        }
      }
    }
  }

  #[Hook('form_user_form_alter')]
  #[Hook('form_user_register_form_alter')]
  public function accountFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    foreach (['user_picture', 'contact', 'timezone'] as $key) {
      if (isset($form[$key])) {
        $form[$key]['#access'] = FALSE;
      }
    }
    if ($form_id === 'user_form' && isset($form['actions']['submit'])) {
      $form['actions']['submit']['#value'] = $this->t('Opslaan');
    }
  }

  #[Hook('form_user_register_form_alter')]
  public function userRegisterFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (\Drupal::currentUser()->isAuthenticated()) {
      return;
    }
    $form['gs_login_link'] = [
      '#markup' => '<p class="gs-account-switch">' . $this->t('Heb je al een account? <a href=":url">Log hier in</a>.', [
        ':url' => Url::fromRoute('user.login')->toString(),
      ]) . '</p>',
      '#weight' => 1000,
    ];
  }

  #[Hook('form_user_login_form_alter')]
  public function userLoginFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $links = [];
    if (\Drupal::config('user.settings')->get('register') !== 'admin_only') {
      $links[] = $this->t('Nog geen account? <a href=":url">Maak er een aan</a>.', [
        ':url' => Url::fromRoute('user.register')->toString(),
      ]);
    }
    $links[] = $this->t('<a href=":url">Wachtwoord vergeten?</a>', [
      ':url' => Url::fromRoute('user.pass')->toString(),
    ]);
    $form['gs_register_link'] = [
      '#markup' => '<p class="gs-account-switch">' . implode('<br>', array_map('strval', $links)) . '</p>',
      '#weight' => 1000,
      '#cache' => ['tags' => ['config:user.settings']],
    ];
  }

  #[Hook('preprocess_commerce_checkout_completion_message')]
  public function preprocessCompletionMessage(array &$variables): void {
    $order = $variables['order_entity'] ?? NULL;
    if (!$order instanceof OrderInterface) {
      return;
    }
    $variables['message'] = [
      '#markup' => Markup::create(
        '<p><strong>' . $this->t('Bedankt voor je bestelling!') . '</strong></p>'
        . '<p>' . $this->t('Je bestelnummer is @number. Ben je ingelogd, dan vind je je bestelling terug onder Mijn account.', [
          '@number' => $order->getOrderNumber() ?: $order->id(),
        ]) . '</p>'
      ),
    ];
  }

}
