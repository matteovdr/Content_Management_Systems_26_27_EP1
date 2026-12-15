<?php

namespace Drupal\gamestore_shop\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\Core\Routing\RoutingEvents;
use Symfony\Component\Routing\RouteCollection;

class RouteSubscriber extends RouteSubscriberBase {

  public static function getSubscribedEvents(): array {
    $events[RoutingEvents::ALTER] = ['onAlterRoutes', -200];
    return $events;
  }

  protected function alterRoutes(RouteCollection $collection) {
    if ($route = $collection->get('view.commerce_user_orders.order_page')) {
      $defaults = $route->getDefaults();
      unset($defaults['_title_callback']);
      $defaults['_title'] = 'Mijn bestellingen';
      $route->setDefaults($defaults);
    }
  }

}
