<?php

namespace Drupal\gamestore_shop\StringTranslation;

use Drupal\Core\StringTranslation\Translator\StaticTranslation;

class DutchShopStrings extends StaticTranslation {

  private const ACCOUNT_ROUTES = [
    'entity.user.canonical',
    'entity.user.edit_form',
    'entity.user.cancel_form',
    'view.commerce_user_orders.order_page',
    'entity.commerce_order.user_view',
    'commerce_checkout.form',
    'user.pass',
  ];

  private const ACCOUNT_ROUTE_PREFIXES = [
    'commerce_order.address_book.',
    'entity.commerce_payment_method.',
  ];

  private const ACCOUNT_STRINGS = [
    'Edit' => 'Bewerken',
    'Delete' => 'Verwijderen',
    'Save' => 'Opslaan',
    'Submit' => 'Versturen',
    'The changes have been saved.' => 'Je wijzigingen zijn opgeslagen.',
    'Set as default' => 'Als standaard instellen',
    'Operations' => 'Acties',
    'There are no @label yet.' => 'Je hebt nog geen bewaarde betaalmethodes.',
    'Cancel account' => 'Account verwijderen',
    'Confirm' => 'Bevestigen',
    'Are you sure you want to cancel your account?' => 'Ben je zeker dat je je account wil verwijderen?',
    'Your account will be blocked and you will no longer be able to log in. All of your content will remain attributed to your username.' => 'Je account wordt geblokkeerd en je kan niet meer inloggen. Je bestellingen blijven bewaard.',
    'Order number' => 'Bestelnummer',
    'Contact email' => 'E-mailadres',
    'Placed' => 'Geplaatst op',
    'State' => 'Status',
    'Draft' => 'Winkelmand',
    'Fulfillment' => 'In behandeling',
    'Completed' => 'Voltooid',
    'Canceled' => 'Geannuleerd',
    'Sort ascending' => 'Oplopend gesorteerd',
    'Sort descending' => 'Aflopend gesorteerd',
    'sort by @s' => 'sorteer op @s',
  ];

  public function getStringTranslation($langcode, $string, $context) {
    if ($langcode === 'en' && $context === '' && isset(self::ACCOUNT_STRINGS[$string]) && $this->onAccountPage()) {
      return self::ACCOUNT_STRINGS[$string];
    }
    return parent::getStringTranslation($langcode, $string, $context);
  }

  private function onAccountPage(): bool {
    $route = \Drupal::routeMatch()->getRouteName();
    if ($route === NULL) {
      return FALSE;
    }
    if (in_array($route, self::ACCOUNT_ROUTES, TRUE)) {
      return TRUE;
    }
    foreach (self::ACCOUNT_ROUTE_PREFIXES as $prefix) {
      if (str_starts_with($route, $prefix)) {
        return TRUE;
      }
    }
    return FALSE;
  }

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
        'Payment instructions' => 'Betaalinstructies',
        'Select an address' => 'Kies een adres',
        '+ Enter a new address' => '+ Nieuw adres invullen',
        'Save to my address book.' => 'Bewaar dit adres in mijn adresboek.',
        'Also update the address in my address book.' => 'Werk het adres ook bij in mijn adresboek.',
        'Address book' => 'Adresboek',
        'Add address' => 'Adres toevoegen',
        'Payment methods' => 'Betaalmethodes',
        'Add payment method' => 'Betaalmethode toevoegen',

        'Credit card' => 'Kredietkaart',
        'Card number' => 'Kaartnummer',
        'Month' => 'Maand',
        'Year' => 'Jaar',
        '@card_type ending in @card_number' => '@card_type eindigend op @card_number',
        'Expires' => 'Vervalt',
        'We encountered an error processing your payment method. Please verify your details and try again.' => 'Er ging iets mis met je betaalmethode. Controleer je gegevens en probeer opnieuw.',
        'We encountered an error processing your payment. Please try again or use a different payment method.' => 'Er ging iets mis met je betaling. Probeer opnieuw of kies een andere betaalmethode.',

        'Create your account' => 'Maak een account aan',
        'Set a password to save your details for next time.' => 'Kies een wachtwoord, dan onthouden we je gegevens voor een volgende keer.',
        'Provide a password for the new account.' => 'Kies een wachtwoord voor je nieuwe account.',
        'Confirm password' => 'Bevestig wachtwoord',
        'Password strength:' => 'Sterkte wachtwoord:',
        'Passwords match:' => 'Wachtwoorden komen overeen:',
        "Several special characters are allowed, including space, period (.), hyphen (-), apostrophe ('), underscore (_), and the @ sign." => "Spaties, punten (.), streepjes (-), apostrofs ('), underscores (_) en het @-teken zijn toegestaan.",

        'Create new account' => 'Account aanmaken',
        'Provide a password for the new account in both fields.' => 'Kies een wachtwoord en typ het twee keer.',
        'The email address is not made public. It will only be used if you need to be contacted about your account or for opted-in notifications.' => 'Je e-mailadres wordt nergens getoond. We gebruiken het enkel voor berichten over je account en je bestellingen.',
        'Registration successful. You are now logged in.' => 'Welkom! Je account is aangemaakt en je bent nu ingelogd.',
        'Reset your password' => 'Wachtwoord vergeten',
        'Username or email address' => 'Gebruikersnaam of e-mailadres',
        'Password reset instructions will be sent to your registered email address.' => 'We sturen je een e-mail met een link om een nieuw wachtwoord te kiezen.',
        'Password reset instructions will be mailed to %email. You must log out to use the password reset link in the email.' => 'We sturen een link naar %email. Log eerst uit voor je de link in de e-mail gebruikt.',
        'If %identifier is a valid account, an email will be sent with instructions to reset your password.' => 'Als %identifier een bestaand account is, ontvang je een e-mail met een link om een nieuw wachtwoord te kiezen.',
        'The username or email address is invalid.' => 'Deze gebruikersnaam of dit e-mailadres is niet geldig.',
        'Too many password recovery requests from your IP address. It is temporarily blocked. Try again later or contact the site administrator.' => 'Je hebt te vaak een nieuw wachtwoord aangevraagd. Probeer het later opnieuw.',
        'Reset password' => 'Nieuw wachtwoord kiezen',
        'Set password' => 'Wachtwoord kiezen',
        '<p>This is a one-time login for %user_name and will expire on %expiration_date.</p><p>Click on this button to log in to the site and change your password.</p>' => '<p>Met deze link kan %user_name één keer inloggen, tot %expiration_date.</p><p>Klik op de knop om in te loggen en een nieuw wachtwoord te kiezen.</p>',
        '<p>This is a one-time login for %user_name.</p><p>Click on this button to log in to the site and change your password.</p>' => '<p>Met deze link kan %user_name één keer inloggen.</p><p>Klik op de knop om in te loggen en een wachtwoord te kiezen.</p>',
        'This login can be used only once.' => 'Deze link werkt maar één keer.',
        'You have used a one-time login link. You can set your new password now.' => 'Je bent ingelogd. Kies nu een nieuw wachtwoord.',
        'The one-time login link you clicked is invalid.' => 'Deze link is niet geldig.',
        'You have tried to use a one-time login link that has expired. Request a new one using the form below.' => 'Deze link is vervallen. Vraag hieronder een nieuwe aan.',
        'You have tried to use a one-time login link that has either been used or is no longer valid. Request a new one using the form below.' => 'Deze link is al gebruikt of niet meer geldig. Vraag hieronder een nieuwe aan.',

        'Skip to main content' => 'Naar de inhoud',
        'Breadcrumb' => 'Kruimelpad',
        'Status message' => 'Melding',
        'Error message' => 'Foutmelding',
        'Warning message' => 'Waarschuwing',

        'Current password' => 'Huidig wachtwoord',
        'To change the current user password, enter the new password in both fields.' => 'Wil je je wachtwoord wijzigen? Typ dan het nieuwe wachtwoord in beide velden.',
        'Required if you want to change the <em>Email address</em> or the <em>Password</em> field below. <a href=":request_new_url" title="Send password reset instructions via email.">Reset your password</a>.' => 'Nodig als je hieronder je <em>e-mailadres</em> of <em>wachtwoord</em> wilt wijzigen. <a href=":request_new_url">Wachtwoord vergeten?</a>',

        'Recommendations to make your password stronger:' => 'Tips voor een sterker wachtwoord:',
        'Make it at least 12 characters' => 'Gebruik minstens 12 tekens',
        'Add lowercase letters' => 'Voeg kleine letters toe',
        'Add uppercase letters' => 'Voeg hoofdletters toe',
        'Add numbers' => 'Voeg cijfers toe',
        'Add punctuation' => 'Voeg leestekens toe',
        'Make it different from your username' => 'Kies iets anders dan je gebruikersnaam',
        'Weak' => 'Zwak',
        'Fair' => 'Redelijk',
        'Good' => 'Goed',
        'Strong' => 'Sterk',
        'yes' => 'ja',
        'no' => 'nee',

        'Pagination' => 'Paginering',
        '« First' => '« Eerste',
        'Last »' => 'Laatste »',
        'First page' => 'Eerste pagina',
        'Previous page' => 'Vorige pagina',
        'Next page' => 'Volgende pagina',
        'Last page' => 'Laatste pagina',
        'Current page' => 'Huidige pagina',
        'Page' => 'Pagina',
        'Go to first page' => 'Ga naar de eerste pagina',
        'Go to previous page' => 'Ga naar de vorige pagina',
        'Go to page @key' => 'Ga naar pagina @key',
        'Go to next page' => 'Ga naar de volgende pagina',
        'Go to last page' => 'Ga naar de laatste pagina',

        'Your name' => 'Je naam',
        'Your email address' => 'Je e-mailadres',
        'Subject' => 'Onderwerp',
        'Message' => 'Bericht',
        'Send message' => 'Bericht versturen',
        'Preview' => 'Voorbeeld',
        'Send yourself a copy' => 'Stuur jezelf een kopie',
        'Are you sure you want to log out?' => 'Ben je zeker dat je wil uitloggen?',
        'Cancel' => 'Annuleren',
        'Page not found' => 'Pagina niet gevonden',
        'The requested page could not be found.' => 'Deze pagina bestaat niet (meer). Ga terug naar de homepagina of bekijk onze producten.',
        'Access denied' => 'Geen toegang',
        'You are not authorized to access this page.' => 'Je hebt geen toegang tot deze pagina.',

        'The specified passwords do not match.' => 'De twee wachtwoorden zijn niet gelijk.',
        'The username %value is already taken.' => 'De gebruikersnaam %value is al in gebruik.',
        'The email address %value is already taken.' => 'Het e-mailadres %value is al in gebruik.',
        '@name field is required.' => '@name is verplicht.',
      ],
      'Address label' => $address,
    ];
  }

}
