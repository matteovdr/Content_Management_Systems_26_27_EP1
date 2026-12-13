<?php

namespace Drupal\gamestore_shop\Breadcrumb;

use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\taxonomy\TermInterface;

class ShopBreadcrumbBuilder implements BreadcrumbBuilderInterface {

  use StringTranslationTrait;

  protected const PRODUCTS_ROUTE = 'view.producten_zoeken.page_1';

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $cacheable_metadata?->addCacheContexts(['route']);

    return match ($route_match->getRouteName()) {
      self::PRODUCTS_ROUTE, 'commerce_checkout.form' => TRUE,
      'entity.commerce_product.canonical' => $route_match->getParameter('commerce_product') instanceof ProductInterface,
      'entity.taxonomy_term.canonical' => $route_match->getParameter('taxonomy_term') instanceof TermInterface,
      default => FALSE,
    };
  }

  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    $breadcrumb->addCacheContexts(['route']);

    if ($route_match->getRouteName() === 'commerce_checkout.form') {
      return $breadcrumb->setLinks([
        Link::createFromRoute($this->t('Home'), '<front>'),
        Link::createFromRoute($this->t('Winkelmand'), 'commerce_cart.page'),
        Link::createFromRoute($this->t('Afrekenen'), '<none>'),
      ]);
    }

    $on_products_page = $route_match->getRouteName() === self::PRODUCTS_ROUTE;
    $links = [
      Link::createFromRoute($this->t('Home'), '<front>'),
      Link::createFromRoute($this->t('Producten'), $on_products_page ? '<none>' : self::PRODUCTS_ROUTE),
    ];

    $product = $route_match->getParameter('commerce_product');
    if ($product instanceof ProductInterface) {
      $breadcrumb->addCacheableDependency($product);
      if ($product->hasField('field_productcategorie') && !$product->get('field_productcategorie')->isEmpty()) {
        $category = $product->get('field_productcategorie')->entity;
        if ($category instanceof TermInterface) {
          $links = array_merge($links, $this->termTrail($category, $breadcrumb, TRUE));
        }
      }
      $links[] = Link::createFromRoute($product->label(), '<none>');
    }

    $term = $route_match->getParameter('taxonomy_term');
    if ($term instanceof TermInterface) {
      $links = array_merge($links, $this->termTrail($term, $breadcrumb, FALSE));
    }

    return $breadcrumb->setLinks($links);
  }

  protected function termTrail(TermInterface $term, Breadcrumb $breadcrumb, bool $link_last): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $trail = array_reverse($storage->loadAllParents($term->id()));

    $links = [];
    foreach ($trail as $item) {
      $breadcrumb->addCacheableDependency($item);
      $is_current = !$link_last && $item->id() === $term->id();
      if ($is_current) {
        $links[] = Link::createFromRoute($item->label(), '<none>');
      }
      elseif ($item->bundle() === 'productcategorie') {
        $links[] = Link::createFromRoute($item->label(), self::PRODUCTS_ROUTE, [], [
          'query' => ['f' => ['productcategorie:' . $item->id()]],
        ]);
      }
      else {
        $links[] = $item->toLink();
      }
    }
    return $links;
  }

}
