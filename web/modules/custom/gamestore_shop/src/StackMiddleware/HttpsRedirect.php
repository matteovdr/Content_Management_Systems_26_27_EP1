<?php

namespace Drupal\gamestore_shop\StackMiddleware;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class HttpsRedirect implements HttpKernelInterface {

  public function __construct(
    private readonly HttpKernelInterface $httpKernel,
    private readonly string $domain,
  ) {}

  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    $host = $request->getHost();
    $on_live_domain = in_array($host, [$this->domain, 'www.' . $this->domain], TRUE);
    $is_canonical = $request->isSecure() && $host === $this->domain;
    if ($on_live_domain && !$is_canonical && $request->isMethodCacheable()) {
      return new RedirectResponse('https://' . $this->domain . $request->getRequestUri(), 301);
    }
    return $this->httpKernel->handle($request, $type, $catch);
  }

}
