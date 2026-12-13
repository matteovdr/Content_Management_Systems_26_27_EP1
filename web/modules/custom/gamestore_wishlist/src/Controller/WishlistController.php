<?php

namespace Drupal\gamestore_wishlist\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Handles adding, removing and listing wishlist items.
 */
class WishlistController extends ControllerBase {

  /**
   * The database connection.
   */
  protected Connection $database;

  public function __construct(Connection $database) {
    $this->database = $database;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('database'));
  }

  /**
   * Adds a product to the wishlist, or removes it if it is already there.
   */
  public function toggle(int $product_id) {
    $uid = (int) $this->currentUser()->id();

    $product = $this->entityTypeManager()
      ->getStorage('commerce_product')
      ->load($product_id);

    if (!$product) {
      $this->messenger()->addError($this->t('Dit product bestaat niet.'));
      return new RedirectResponse(Url::fromUserInput('/producten')->toString());
    }

    $exists = $this->database->select('gamestore_wishlist', 'w')
      ->fields('w', ['id'])
      ->condition('uid', $uid)
      ->condition('product_id', $product_id)
      ->execute()
      ->fetchField();

    if ($exists) {
      $this->database->delete('gamestore_wishlist')
        ->condition('id', $exists)
        ->execute();
      $this->messenger()->addStatus($this->t('@title staat niet meer op je wishlist.',['@title' => $product->label()]));
    }
    else {
      $this->database->insert('gamestore_wishlist')
        ->fields([
          'uid' => $uid,
          'product_id' => $product_id,
          'created' => \Drupal::time()->getRequestTime(),
        ])
        ->execute();
      $this->messenger()->addStatus($this->t('@title staat nu op je wishlist.',['@title' => $product->label()]));
    }

    return new RedirectResponse($product->toUrl()->toString());
  }

  /**
   * Shows the wishlist of the current user as product cards.
   */
  public function list() {
    $uid = (int) $this->currentUser()->id();

    $rows = $this->database->select('gamestore_wishlist', 'w')
      ->fields('w', ['product_id', 'created'])
      ->condition('uid', $uid)
      ->orderBy('created', 'DESC')
      ->execute()
      ->fetchAll();

    $storage = $this->entityTypeManager()->getStorage('commerce_product');
    $date_formatter = \Drupal::service('date.formatter');
    $currency_formatter = \Drupal::service('commerce_price.currency_formatter');
    $items = [];

    foreach ($rows as $row) {
      $product = $storage->load($row->product_id);
      if (!$product || !$product->access('view')) {
        continue;
      }

      $image = NULL;
      if ($product->hasField('field_cover') && !$product->get('field_cover')->isEmpty()) {
        $cover = $product->get('field_cover')->first();
        if ($cover->entity) {
          $image = [
            '#theme' => 'image_style',
            '#style_name' => 'product_card',
            '#uri' => $cover->entity->getFileUri(),
            '#alt' => $cover->alt ?: $product->label(),
          ];
        }
      }

      $prices = [];
      foreach ($product->getVariations() as $variation) {
        if ($variation->isPublished() && $variation->getPrice()) {
          $prices[] = $variation->getPrice();
        }
      }
      $price = NULL;
      if ($prices) {
        usort($prices, fn($a, $b) => $a->compareTo($b));
        $lowest = reset($prices);
        $formatted = $currency_formatter->format($lowest->getNumber(), $lowest->getCurrencyCode());
        $price = count(array_unique(array_map(fn($p) => (string) $p, $prices))) > 1
          ? $this->t('vanaf @price', ['@price' => $formatted])
          : $formatted;
      }

      $category = NULL;
      if ($product->hasField('field_productcategorie') && !$product->get('field_productcategorie')->isEmpty()) {
        $category = $product->get('field_productcategorie')->entity?->label();
      }

      $items[] = [
        'title' => $product->label(),
        'url' => $product->toUrl()->toString(),
        'image' => $image,
        'category' => $category,
        'price' => $price,
        'added' => $date_formatter->format($row->created, 'custom', 'd/m/Y'),
        'remove_url' => Url::fromRoute('gamestore_wishlist.toggle', ['product_id' => $product->id()], [
          'query' => ['destination' => '/wishlist'],
        ])->toString(),
      ];
    }

    return [
      '#theme' => 'gamestore_wishlist_page',
      '#items' => $items,
      '#products_url' => Url::fromUserInput('/producten')->toString(),
      '#cache' => ['max-age' => 0],
    ];
  }

}
