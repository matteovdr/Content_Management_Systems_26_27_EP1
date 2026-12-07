<?php

namespace Drupal\gamestore_checkout\EventSubscriber;

use Drupal\commerce_payment\Event\FailedPaymentEvent;
use Drupal\commerce_payment\Event\PaymentEvents;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Url;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Annuleert de order bij een mislukte betaling en stuurt door naar het mandje.
 */
class PaymentFailureSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected MessengerInterface $messenger,
    protected LoggerInterface $logger,
    protected RouteMatchInterface $routeMatch,
  ) {}

  public static function getSubscribedEvents(): array {
    return [
      PaymentEvents::PAYMENT_FAILURE => 'onPaymentFailure',
      KernelEvents::EXCEPTION => ['onException', 100],
    ];
  }

  public function onPaymentFailure(FailedPaymentEvent $event): void {
    $order = $event->getOrder();
    $state = $order->getState();

    if (!$state->isTransitionAllowed('cancel')) {
      return;
    }

    $state->applyTransitionById('cancel');
    $order->save();

    $this->logger->warning('Order @id geannuleerd na mislukte betaling.', [
      '@id' => $order->id(),
    ]);
    $this->messenger->addWarning('Je betaling is mislukt en je bestelling is geannuleerd. Je kunt opnieuw bestellen.');
  }

  public function onException(ExceptionEvent $event): void {
    if (!$event->getThrowable() instanceof AccessDeniedHttpException) {
      return;
    }
    if ($this->routeMatch->getRouteName() !== 'commerce_checkout.form') {
      return;
    }
    $order = $this->routeMatch->getParameter('commerce_order');
    if ($order && $order->getState()->getId() === 'canceled') {
      $event->setResponse(new RedirectResponse(Url::fromRoute('commerce_cart.page')->toString()));
    }
  }

}
