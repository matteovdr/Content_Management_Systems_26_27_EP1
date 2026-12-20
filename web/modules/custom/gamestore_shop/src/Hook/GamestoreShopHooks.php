<?php

namespace Drupal\gamestore_shop\Hook;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\user\UserInterface;
use Drupal\views\ViewExecutable;

class GamestoreShopHooks {

  use StringTranslationTrait;

  private const VIEW_LABELS = [
    'Price' => 'Prijs',
    'Quantity' => 'Aantal',
    'Remove' => 'Verwijderen',
    'Total' => 'Totaal',
    'Order number' => 'Bestelnummer',
    'Date' => 'Datum',
    'State' => 'Status',
    'Title' => 'Product',
    'Unit price' => 'Prijs per stuk',
    'Total price' => 'Totaal',
  ];

  #[Hook('views_pre_render')]
  public function viewsPreRender(ViewExecutable $view): void {
    $customer_views = ['commerce_cart_form', 'commerce_user_orders'];
    $shared_views = ['commerce_order_item_table'];
    if (!in_array($view->id(), $customer_views, TRUE)) {
      if (!in_array($view->id(), $shared_views, TRUE) || \Drupal::service('router.admin_context')->isAdminRoute()) {
        return;
      }
    }
    if ($view->id() === 'commerce_user_orders') {
      $view->setTitle($this->t('Mijn bestellingen'));
    }
    foreach ($view->field as $field) {
      $label = $field->options['label'] ?? '';
      if (isset(self::VIEW_LABELS[$label])) {
        $field->options['label'] = self::VIEW_LABELS[$label];
      }
    }
  }

  private const STATE_LABELS = [
    'Draft' => 'Winkelmand',
    'Fulfillment' => 'In behandeling',
    'Completed' => 'Voltooid',
    'Canceled' => 'Geannuleerd',
  ];

  #[Hook('preprocess_field')]
  public function preprocessField(array &$variables): void {
    if (($variables['field_name'] ?? '') !== 'state' || ($variables['entity_type'] ?? '') !== 'commerce_order') {
      return;
    }
    if (\Drupal::service('router.admin_context')->isAdminRoute()) {
      return;
    }
    foreach ($variables['items'] as &$item) {
      $label = (string) ($item['content']['#markup'] ?? '');
      if (isset(self::STATE_LABELS[$label])) {
        $item['content']['#markup'] = $this->t(self::STATE_LABELS[$label]);
      }
    }
  }

  #[Hook('preprocess_views_view_field')]
  public function preprocessViewsViewField(array &$variables): void {
    if ($variables['view']->id() !== 'commerce_user_orders' || $variables['field']->field !== 'state') {
      return;
    }
    $label = trim(strip_tags((string) $variables['output']));
    if (isset(self::STATE_LABELS[$label])) {
      $variables['output'] = $this->t(self::STATE_LABELS[$label]);
    }
  }

  #[Hook('menu_local_tasks_alter')]
  public function menuLocalTasksAlter(array &$data, string $route_name): void {
    $titles = [
      'entity.user.canonical' => $this->t('Overzicht'),
      'entity.user.edit_form' => $this->t('Bewerken'),
      'commerce_order.address_book.overview' => $this->t('Adresboek'),
      'entity.commerce_payment_method.collection' => $this->t('Betaalmethodes'),
      'view.commerce_user_orders.order_page' => $this->t('Bestellingen'),
    ];
    foreach ($data['tabs'] ?? [] as $level => $tabs) {
      foreach ($tabs as $key => $tab) {
        $url = $tab['#link']['url'] ?? NULL;
        if ($url instanceof Url && $url->isRouted() && isset($titles[$url->getRouteName()])) {
          $data['tabs'][$level][$key]['#link']['title'] = $titles[$url->getRouteName()];
        }
      }
    }
  }

  #[Hook('user_view_alter')]
  public function userViewAlter(array &$build, UserInterface $account): void {
    if (isset($build['member_for'])) {
      $build['member_for']['#title'] = $this->t('Klant sinds');
      $build['member_for']['#markup'] = \Drupal::service('date.formatter')->format($account->getCreatedTime(), 'custom', 'd/m/Y');
    }
  }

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
  public function accountFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (isset($form['contact'])) {
      $form['contact']['#access'] = FALSE;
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
