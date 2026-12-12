document.addEventListener('DOMContentLoaded', function () {
  var block = document.getElementById('ps-logocustomizer-block');
  if (!block) return;

  var fileInput = document.getElementById('ps_logocustomizer_file');
  var radios = block.querySelectorAll('input[name="ps_logocustomizer_type"]');
  var uploadDiv = block.querySelector('.ps-logocustomizer-upload');

  if (uploadDiv) {
    uploadDiv.style.display = 'none';
    radios.forEach(function (radio) {
      radio.addEventListener('change', function () {
        uploadDiv.style.display = 'block';
      });
    });
  }

  var addToCartForm = block.closest('form');
  if (addToCartForm) {
    addToCartForm.addEventListener('submit', function (e) {
      var selected = block.querySelector('input[name="ps_logocustomizer_type"]:checked');
      if (!selected) {
        alert('Por favor, selecciona un tipo de personalización.');
        e.preventDefault();
        return false;
      }
      if (!fileInput || !fileInput.files.length) {
        alert('Por favor, sube un archivo para el logotipo.');
        e.preventDefault();
        return false;
      }
    });
  }
});
