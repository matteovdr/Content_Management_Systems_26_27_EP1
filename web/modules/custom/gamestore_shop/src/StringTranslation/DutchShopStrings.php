<?php

namespace Drupal\gamestore_shop\StringTranslation;

use Drupal\Core\StringTranslation\Translator\StaticTranslation;

class DutchShopStrings extends StaticTranslation {

  protected function getLanguage($langcode) {
    if ($langcode !== 'en') {
      return [];
    }

    $address = [
      'Country' => 'Land',
      'Company' => 'Bedrijf',
      'First name' => 'Voornaam',
      'Last name' => 'Achternaam',
      'Street address' => 'Straat en huisnummer',
      'Street address line 2' => 'Adresregel 2',
      'Postal code' => 'Postcode',
      'City' => 'Gemeente',
    ];

    return [
      '' => $address + [
        'Add to cart' => 'In winkelmand',
        '@entity added to <a href=":url">your cart</a>.' => '@entity zit nu in <a href=":url">je winkelmand</a>.',
        'Shopping cart' => 'Winkelmand',
        'Your shopping cart is empty.' => 'Je winkelmand is leeg.',
        'Update cart' => 'Winkelmand bijwerken',
        'Checkout' => 'Afrekenen',
        'Remove' => 'Verwijderen',
        'Price' => 'Prijs',
        'Quantity' => 'Aantal',
        'Subtotal' => 'Subtotaal',
        'Total' => 'Totaal',
        "@count item\x03@count items" => "@count artikel\x03@count artikelen",

        'Log in' => 'Inloggen',
        'Log out' => 'Uitloggen',
        'My account' => 'Mijn account',
        'Username' => 'Gebruikersnaam',
        'Password' => 'Wachtwoord',
        'Forgot password?' => 'Wachtwoord vergeten?',

        'Returning Customer' => 'Bestaande klant',
        'Guest Checkout' => 'Bestellen als gast',
        'Proceed to checkout. You can optionally create an account at the end.' => 'Bestel zonder account. Na je bestelling kan je er eventueel nog een aanmaken.',
        'Continue as Guest' => 'Doorgaan als gast',
        'New Customer' => 'Nieuwe klant',
        'Create new account and continue' => 'Account aanmaken en doorgaan',
        'Email address' => 'E-mailadres',

        'Order information' => 'Bestelgegevens',
        'Contact information' => 'Contactgegevens',
        'Email' => 'E-mail',
        'Confirm email' => 'Bevestig e-mail',
        'Payment information' => 'Betaalgegevens',
        'Payment method' => 'Betaalmethode',
        'Billing information' => 'Factuurgegevens',
        'Order summary' => 'Overzicht bestelling',
        'Review' => 'Overzicht',
        'Continue to review' => 'Verder naar overzicht',
        'Go back' => 'Terug',
        'Payment' => 'Betaling',
        'Pay and complete purchase' => 'Betalen en bestelling plaatsen',
        'Complete checkout' => 'Bestelling plaatsen',
        'Complete' => 'Voltooid',
      ],
      'Address label' => $address,
    ];
  }

}
