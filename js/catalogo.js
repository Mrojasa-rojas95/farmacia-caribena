// Filtro por categoría y buscador del catálogo
const botonesFiltro = document.querySelectorAll('.filtro');
const buscador = document.getElementById('buscador');
const tarjetas = document.querySelectorAll('.tarjeta-producto');
const sinResultados = document.getElementById('sinResultados');

let categoriaActual = 'todas';

function mostrarProductos() {
    const texto = buscador.value.toLowerCase().trim();
    let visibles = 0;

    tarjetas.forEach(function (tarjeta) {
        const nombre = tarjeta.dataset.nombre.toLowerCase();
        const categoria = tarjeta.dataset.categoria;

        let coincideCategoria;
        if (categoriaActual == 'todas') {
            coincideCategoria = true;
        } else {
            coincideCategoria = categoria == categoriaActual;
        }
        const coincideTexto = nombre.includes(texto);

        if (coincideCategoria && coincideTexto) {
            tarjeta.style.display = '';
            visibles++;
        } else {
            tarjeta.style.display = 'none';
        }
    });

    if (visibles == 0) {
        sinResultados.classList.remove('oculto');
    } else {
        sinResultados.classList.add('oculto');
    }
}

botonesFiltro.forEach(function (boton) {
    boton.addEventListener('click', function () {
        botonesFiltro.forEach(b => b.classList.remove('activo'));
        boton.classList.add('activo');
        categoriaActual = boton.dataset.categoria;
        mostrarProductos();
    });
});

buscador.addEventListener('input', mostrarProductos);
