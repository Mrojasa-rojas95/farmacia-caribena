// Validación del formulario de contacto
const formulario = document.getElementById('formContacto');
const campos = ['nombre', 'correo', 'telefono', 'mensaje'];

function validarCampo(id) {
    const valor = document.getElementById(id).value.trim();
    let valido = true;

    if (id == 'correo') {
        valido = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);
    } else if (id == 'telefono') {
        valido = /^[0-9]{4}-?[0-9]{4}$/.test(valor);
    } else {
        valido = valor != '';
    }

    const error = document.getElementById('error-' + id);
    if (valido) {
        error.textContent = '';
        document.getElementById(id).classList.remove('campo-error');
    } else {
        error.textContent = ERRORES[id];
        document.getElementById(id).classList.add('campo-error');
    }
    return valido;
}

// Validación en tiempo real: al salir del campo y mientras se corrige
campos.forEach(function (id) {
    const input = document.getElementById(id);
    input.addEventListener('blur', function () {
        validarCampo(id);
    });
    input.addEventListener('input', function () {
        if (input.classList.contains('campo-error')) {
            validarCampo(id);
        }
    });
});

// Al enviar se revisan todos los campos
formulario.addEventListener('submit', function (evento) {
    let todoBien = true;
    campos.forEach(function (id) {
        if (!validarCampo(id)) {
            todoBien = false;
        }
    });
    if (!todoBien) {
        evento.preventDefault();
    }
});
