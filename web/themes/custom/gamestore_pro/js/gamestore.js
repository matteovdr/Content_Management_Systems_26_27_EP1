(function (Drupal, once) {
  'use strict';

  function bindToggle(button, panel, openClass) {
    button.addEventListener('click', function () {
      var open = button.getAttribute('aria-expanded') !== 'true';
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      panel.classList.toggle(openClass, open);
    });
  }

  Drupal.behaviors.gamestoreMobile = {
    attach: function (context) {
      once('gs-menu-toggle', '.gs-menu-toggle', context).forEach(function (button) {
        var header = button.closest('.gs-header');
        if (header) {
          bindToggle(button, header, 'is-menu-open');
        }
      });

      once('gs-filter-toggle', '.gs-filter-toggle', context).forEach(function (button) {
        var sidebar = button.closest('.gs-sidebar');
        if (sidebar) {
          bindToggle(button, sidebar, 'is-open');
        }
      });
    }
  };
})(Drupal, once);
