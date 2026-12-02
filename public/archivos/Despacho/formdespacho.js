// ================== Lógica trasladada desde salidascreate.blade.php ==================
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('chass_numero');
    const feedback = document.getElementById('chassis-feedback');
    const btnGuardar = document.getElementById('btn-guardar');
    const inputPlaca = document.getElementById('placa');
    const inputTipoChassis = document.getElementById('tipo_chassis');
    const inputChassisId = document.getElementById('mov_chassis_id');

    let chassisValido = false;
    let chassisPermiteSalida = false;
    let gensetValido = false;
    let sinMotor = false;

    function actualizarEstadoBotonGuardar() {
        // El botón guardar siempre está activo.
        // Las validaciones se harán cuando se envíe el formulario.
        btnGuardar.disabled = false;
    }

    // ================= Checkbox despacho sin motor =================

    const sinMotorCheckbox = document.getElementById('sin_motor');

    // Habilita/deshabilita y marca como required los campos de motor y combustible
    // según "Despacho sin motor" y "Agregar segundo Genset/Motor".
    function actualizarEstadoMotor() {

        const toggle2 = document.getElementById('toggle_genset_2');

        sinMotor = !!(sinMotorCheckbox && sinMotorCheckbox.checked);

        if (toggle2) {
            if (sinMotor && toggle2.checked) {
                toggle2.checked = false;
                toggle2.dispatchEvent(new Event('change'));
            }
            toggle2.disabled = sinMotor;
        }

        const segundoActivo = !sinMotor && !!(toggle2 && toggle2.checked);

        const configurar = (selector, habilitado) => {
            document.querySelectorAll(selector).forEach(f => {
                f.disabled = !habilitado;
                // El id oculto del genset se envía pero no lo valida el navegador
                f.required = habilitado && !f.hidden;
                if (sinMotor) f.value = '';
            });
        };

        configurar('#genset_1_section input, #combustible_1_section input', !sinMotor);
        configurar('#genset_2_section input, #combustible_2_section input', segundoActivo);

        document.querySelectorAll('#revision_genset input[type="radio"]').forEach(radio => {
            radio.disabled = sinMotor;
            radio.required = !sinMotor && radio.value === 'bueno';
            if (sinMotor) radio.checked = false;
        });

        gensetConfig.forEach((config, index) => {
            if (sinMotor || (index === 1 && !segundoActivo)) {
                config.version++;
                config.valido = false;
                config.lastValue = '';
            }
        });

        if (sinMotor) {
            ['genset-feedback', 'genset-feedback-2'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = '';
            });
        }

        gensetValido = sinMotor;

        actualizarEstadoBotonGuardar();
    }

    if (sinMotorCheckbox) {
        sinMotorCheckbox.addEventListener('change', actualizarEstadoMotor);
    }

    // ================= Validación automática de chassis =================

    let chassisTimeout;
    let ultimoChassisValidado = null;
    let versionChassis = 0;

    input.addEventListener('input', function () {

        this.value = this.value.replace(/\D/g, '');
        ultimoChassisValidado = null;
        versionChassis++;

        feedback.textContent = '';
        inputPlaca.value = '';
        inputTipoChassis.value = '';
        inputChassisId.value = '';

        chassisValido = false;
        chassisPermiteSalida = false;

        actualizarEstadoBotonGuardar();

        clearTimeout(chassisTimeout);

        chassisTimeout = setTimeout(validarChassis, 500);
    });

    function validarChassis() {

        clearTimeout(chassisTimeout);
        const valor = input.value.trim();

        if (valor === '') {
            chassisValido = false;
            actualizarEstadoBotonGuardar();
            return;
        }

        if (valor === ultimoChassisValidado) return;

        ultimoChassisValidado = valor;
        const version = versionChassis;

        fetch(`/ajax/validar-chassis?chass_numero=${valor}`)
            .then(res => res.json())
            .then(data => {

                if (version !== versionChassis) return;

                switch (data.status) {

                    case 'valido':

                        feedback.textContent = '✔ Chassis válido';
                        feedback.style.color = 'green';

                        inputPlaca.value = data.placa ?? '';
                        inputTipoChassis.value = data.tipo ?? '';
                        inputChassisId.value = data.id ?? '';

                        chassisValido = true;

                        // 🔥 NUEVO: Obtener último ingreso cuando el chassis es válido
                        if (typeof obtenerUltimoIngresoChassis === 'function') {
                            obtenerUltimoIngresoChassis(valor, () => version === versionChassis)
                                .then(puedeSalir => {
                                    if (version === versionChassis) {
                                        chassisPermiteSalida = puedeSalir === true;
                                        if (puedeSalir === null) ultimoChassisValidado = null;
                                    }
                                });
                        }

                    break;

                    case 'taller':

                        feedback.textContent = '⚠ Chassis en taller';
                        feedback.style.color = 'orange';

                        inputPlaca.value = '';
                        inputTipoChassis.value = '';
                        inputChassisId.value = '';

                        chassisValido = false;

                    break;

                    case 'no_existe':

                        feedback.textContent = '✖ Chassis no existe';
                        feedback.style.color = 'red';

                        inputPlaca.value = '';
                        inputTipoChassis.value = '';
                        inputChassisId.value = '';

                        chassisValido = false;

                    break;
                }

                actualizarEstadoBotonGuardar();
            })
            .catch(() => {

                if (version !== versionChassis) return;
                ultimoChassisValidado = null;
                feedback.textContent = '';

                chassisValido = false;

                actualizarEstadoBotonGuardar();
            });
    }

    input.addEventListener('blur', validarChassis);

    input.addEventListener('keydown', function (e) {

        if (e.key === 'Enter') {
            e.preventDefault();
            validarChassis();
        }

    });

    input.form.addEventListener('submit', function (e) {
        if (!chassisValido || !chassisPermiteSalida) {
            e.preventDefault();
            feedback.textContent = '⚠ El chassis debe estar disponible y, si tiene movimientos, su último ingreso debe ser en este recinto';
            feedback.style.color = 'red';
            input.focus();
        }
    });

    const llantasModal = document.getElementById('llantasModal');
    let primerCampoInvalido = null;

    input.form.addEventListener('invalid', function (e) {
        if (!primerCampoInvalido) {
            primerCampoInvalido = e.target;
            setTimeout(() => {
                const campo = primerCampoInvalido;
                primerCampoInvalido = null;
                if (llantasModal.contains(campo) && !llantasModal.classList.contains('show')) {
                    $(llantasModal).one('shown.bs.modal', () => campo.reportValidity());
                    $(llantasModal).modal('show');
                }
            }, 0);
        }

        if (!llantasModal.classList.contains('show')
            && (llantasModal.contains(e.target) || llantasModal.contains(primerCampoInvalido))) {
            e.preventDefault();
        }
    }, true);

// ================= Validación Genset PRO =================

const gensetConfig = [
    {
        input: document.getElementById('gen_numero'),
        inputId: document.getElementById('gen_id_1'),
        feedback: document.getElementById('genset-feedback'),
        valido: false,
        lastValue: '',
        version: 0
    },
    {
        input: document.getElementById('gen_numero_2'),
        inputId: document.getElementById('gen_id_2'),
        feedback: document.getElementById('genset-feedback-2'),
        valido: true,
        lastValue: '',
        version: 0
    }
];

// 🔥 NUEVO: saber cuál fue el último editado
let ultimoEditado = null;


// ================= Validar Genset =================

function validarDuplicados() {

    const g1 = gensetConfig[0];
    const g2 = gensetConfig[1];

    if (!g1?.input || !g2?.input) return true;

    const val1 = g1.input.value.trim();
    const val2 = g2.input.value.trim();

    if (val1 !== '' && val2 !== '' && val1 === val2) {

        // 🔥 SOLO marcar error en el último editado
        if (ultimoEditado) {

            if (ultimoEditado.feedback) {
                ultimoEditado.feedback.textContent = '✖ Genset duplicado';
                ultimoEditado.feedback.style.color = 'red';
            }

        }

        return false;
    }

    gensetConfig.forEach(config => {
        if (config.feedback && config.feedback.textContent === '✖ Genset duplicado') {
            config.feedback.textContent = config.valido ? '✔ Genset válido' : '';
            config.feedback.style.color = config.valido ? 'green' : '';
        }
    });

    return true;
}


// Evalúa estado global
function evaluarGensets() {

    const g1 = gensetConfig[0];
    const g2 = gensetConfig[1];

    if (!validarDuplicados()) {
        gensetValido = false;
        actualizarEstadoBotonGuardar();
        return;
    }

    let gensetValidoFinal;

    if (g2.input && g2.input.value.trim() !== '') {
        gensetValidoFinal = g1.valido && g2.valido;
    } else {
        gensetValidoFinal = g1.valido;
    }

    gensetValido = gensetValidoFinal;

    actualizarEstadoBotonGuardar();
}


// Función reutilizable de validación
function validarGensetItem(config) {

    const valor = config.input.value.trim();

    if (valor === config.lastValue) return;

    config.lastValue = valor;
    const version = config.version;

    if (valor === '') {

        config.valido = (config === gensetConfig[1]);

        if (config.feedback) config.feedback.textContent = '';
        if (config.inputId) config.inputId.value = '';

        evaluarGensets();
        return;
    }

    fetch(`/ajax/validar-genset?gen_numero=${valor}`)
        .then(res => {
            if (!res.ok) throw new Error('Error al validar el genset');
            return res.json();
        })
        .then(data => {

            if (version !== config.version || config.input.disabled) return;

            switch (data.status) {

                case 'valido':
                    config.feedback.textContent = data.sin_movimientos
                        ? '✔ Sin movimientos: se permite la primera salida'
                        : '✔ Genset válido';
                    config.feedback.style.color = 'green';
                    config.inputId.value = data.id ?? '';
                    config.valido = true;
                break;

                case 'taller':
                    config.feedback.textContent = '⚠ Genset en taller';
                    config.feedback.style.color = 'orange';
                    config.valido = false;
                    if (config.inputId) config.inputId.value = '';
                break;

                case 'no_existe':
                    config.feedback.textContent = '✖ Genset no existe';
                    config.feedback.style.color = 'red';
                    config.valido = false;
                    if (config.inputId) config.inputId.value = '';
                break;

                case 'no_es_ingreso':
                case 'ingreso_otro_recinto':
                    config.feedback.textContent = '✖ ' + data.mensaje;
                    config.feedback.style.color = 'red';
                    config.valido = false;
                    if (config.inputId) config.inputId.value = '';
                    mostrarMensajeError((config === gensetConfig[0] ? 'Genset 1: ' : 'Genset 2: ') + data.mensaje);
                break;

                default:
                    throw new Error('Respuesta inesperada al validar el genset');
            }

            evaluarGensets();
        })
        .catch(error => {
            if (version !== config.version || config.input.disabled) return;
            console.error('Error al validar el genset:', error);
            config.lastValue = '';
            if (config.feedback) {
                config.feedback.textContent = '⚠ Error al validar el genset; inténtalo de nuevo';
                config.feedback.style.color = 'red';
            }
            config.valido = false;
            if (config.inputId) config.inputId.value = '';
            evaluarGensets();
        });
}


// ================= EVENTOS =================

gensetConfig.forEach(config => {

    if (!config.input) return;

    config.input.addEventListener('input', function () {

        // 🔥 CLAVE: guardar quién fue el último
        ultimoEditado = config;

        this.value = this.value.replace(/\D/g, '');

        if (config.feedback) config.feedback.textContent = '';

        config.valido = false;
        config.lastValue = '';
        config.version++;

        if (config.inputId) config.inputId.value = '';

        evaluarGensets();
    });

    input.form.addEventListener('submit', function (e) {
        if (e.defaultPrevented || sinMotor) return;

        if (!validarDuplicados()) {
            e.preventDefault();
            if (ultimoEditado) ultimoEditado.input.focus();
            return;
        }

        const invalido = gensetConfig.find(config => !config.input.disabled && !config.valido);
        if (invalido) {
            e.preventDefault();
            validarGensetItem(invalido);
            if (!invalido.feedback.textContent) {
                invalido.feedback.textContent = '⚠ Valida el genset antes de guardar';
                invalido.feedback.style.color = 'red';
            }
            invalido.input.focus();
        }
    });

    config.input.addEventListener('blur', () => validarGensetItem(config));

    config.input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            validarGensetItem(config);
        }
    });

});
    // ================= Segundo Genset =================

    const toggleGenset2 = document.getElementById('toggle_genset_2');
    const genset2Section = document.getElementById('genset_2_section');
    const gensetContainer = document.getElementById('genset_container');
    const combustible2Section = document.getElementById('combustible_2_section');
    const combustibleContainer = document.getElementById('combustible_container');

    if (toggleGenset2) {

        toggleGenset2.addEventListener('change', function () {

            if (this.checked) {

                genset2Section.style.display = 'block';
                gensetContainer.classList.add('dual-genset');

                combustible2Section.style.display = 'block';
                combustibleContainer.classList.add('dual-genset');

            } else {
                genset2Section.style.display = 'none';
                gensetContainer.classList.remove('dual-genset');
                combustible2Section.style.display = 'none';
                combustibleContainer.classList.remove('dual-genset');

                // Limpiar campos de segundo motor
                document.querySelectorAll('#genset_2_section input, #genset_2_section select, #genset_2_section textarea').forEach(input => {
                    if (input.type === 'checkbox' || input.type === 'radio') {
                        input.checked = false;
                    } else {
                        input.value = '';
                    }
                });
                // Limpiar campos de combustible motor 2
                document.querySelectorAll('#combustible_2_section input, #combustible_2_section select, #combustible_2_section textarea').forEach(input => {
                    if (input.type === 'checkbox' || input.type === 'radio') {
                        input.checked = false;
                    } else {
                        input.value = '';
                    }
                });
                // Limpiar campos de marchamos motor 2 (si existe sección específica)
                var marchamos2 = document.getElementById('marchamos_2_section');
                if (marchamos2) {
                    marchamos2.querySelectorAll('input, select, textarea').forEach(input => {
                        if (input.type === 'checkbox' || input.type === 'radio') {
                            input.checked = false;
                        } else {
                            input.value = '';
                        }
                    });
                }
            }

            actualizarEstadoMotor();
        });
    }

    // Aplicar estado inicial (también al volver con old() tras un error de validación)
    if (toggleGenset2 && toggleGenset2.checked) {
        genset2Section.style.display = 'block';
        gensetContainer.classList.add('dual-genset');
        combustible2Section.style.display = 'block';
        combustibleContainer.classList.add('dual-genset');
    }
    actualizarEstadoMotor();

});


// ---------------- Contenedor ----------------

document.addEventListener("DOMContentLoaded", function () {

    const contenedor = document.getElementById("contenedor");

    const dependientes = [
        "previaje",
        "fecha_pv",
        "naviera",
        "setpoint",
        "damper",
        "sello_plastico",
    ].map(id => document.getElementById(id));


        function contenedorValido(valor) {
            const regex = /^[A-Za-z]{4}[0-9]{7}$/;
            return regex.test(valor);
        }

        function actualizarEstado() {
            const valor = contenedor.value.trim();
            const esValido = contenedorValido(valor);
            dependientes.forEach(campo => {
                if (!campo) return;
                campo.disabled = !esValido;
                campo.required = esValido;
                if (!esValido) {
                    campo.value = "";
                }
            });
        }

    contenedor.addEventListener("input", function () {

        this.value = this.value.toUpperCase();

        actualizarEstado();
    });

    actualizarEstado();
});


// ---------------- Hora automática ----------------

// Lógica de hora removida - se llena desde el backend