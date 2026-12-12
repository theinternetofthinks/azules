/**
 * Contact Spam Guard - inyecta token, honeypot y contador de tiempo
 * en cualquier formulario que contenga el botón "submitMessage" (contactform).
 */
(function () {
  'use strict';

  var start = Date.now();

  function hidden(form, name, value) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
    return input;
  }

  function protect(form) {
    if (form.getAttribute('data-csg')) {
      return;
    }
    form.setAttribute('data-csg', '1');

    // Honeypot: fuera de pantalla, invisible para humanos y lectores de pantalla
    var trap = document.createElement('div');
    trap.setAttribute('aria-hidden', 'true');
    trap.style.cssText = 'position:absolute!important;left:-10000px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important;';
    trap.innerHTML = '<label for="csg_website">Website</label>' +
      '<input type="text" id="csg_website" name="csg_website" value="" tabindex="-1" autocomplete="off">';
    form.appendChild(trap);

    hidden(form, 'csg_token', typeof csg_token !== 'undefined' ? csg_token : '');
    var elapsed = hidden(form, 'csg_elapsed', '0');

    var update = function () {
      elapsed.value = String(Math.round((Date.now() - start) / 1000));
    };
    form.addEventListener('submit', update);
    window.setInterval(update, 1000);
  }

  function scan() {
    var forms = document.querySelectorAll('form');
    for (var i = 0; i < forms.length; i++) {
      if (forms[i].querySelector('[name="submitMessage"]')) {
        protect(forms[i]);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scan);
  } else {
    scan();
  }
})();
