// Abre y cierra el menú en pantallas pequeñas
const btnMenu = document.getElementById('btnMenu');
const menu = document.getElementById('menu');

btnMenu.addEventListener('click', function () {
    menu.classList.toggle('abierto');
});
