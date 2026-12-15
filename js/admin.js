// Pide confirmación antes de eliminar un registro
document.querySelectorAll('.js-confirmar').forEach(function (enlace) {
    enlace.addEventListener('click', function (evento) {
        if (!confirm(TEXTO_CONFIRMAR)) {
            evento.preventDefault();
        }
    });
});

// Vista previa de la foto antes de subirla
const inputImagen = document.getElementById('imagen');
if (inputImagen) {
    inputImagen.addEventListener('change', function () {
        const vista = document.getElementById('vistaPrevia');
        if (inputImagen.files.length > 0) {
            vista.src = URL.createObjectURL(inputImagen.files[0]);
            vista.classList.remove('oculto');
        }
    });
}
