// Arma el enlace de WhatsApp con el nombre del producto
const NUMERO_WA = '50661809890';

function crearEnlaceWhatsApp(producto) {
    let mensaje = MENSAJE_WA;
    if (producto != '') {
        mensaje = mensaje + ': ' + producto;
    }
    return 'https://wa.me/' + NUMERO_WA + '?text=' + encodeURIComponent(mensaje);
}

document.querySelectorAll('.js-whatsapp').forEach(function (boton) {
    boton.href = crearEnlaceWhatsApp(boton.dataset.producto);
    boton.target = '_blank';
});
