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
                f.required = habilitado && !f.hidden && !('opcional' in f.dataset);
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

    // Llantas 9-12: obligatorias en chassis de 3 ejes (12 llantas) y de solo lectura en los de 2 ejes (8 llantas)
    function aplicarEjesLlantas(ejes) {
        const requeridas = Number(ejes) === 3;
        const soloLectura = Number(ejes) === 2;
        for (let i = 9; i <= 12; i++) {
            [1, 2, 3].forEach(n => {
                const campo = document.querySelector(`input[name="mov_llanta${i}_${n}"]`);
                if (!campo) return;
                campo.required = requeridas;
                campo.readOnly = soloLectura;
                if (soloLectura) campo.value = '';
            });
        }
    }

    // ================= Validación automática de chassis =================

    let chassisTimeout;
    let ultimoChassisValidado = null;
    let versionChassis = 0;

    input.addEventListener('input', function () {

        this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        ultimoChassisValidado = null;
        versionChassis++;

        feedback.textContent = '';
        inputPlaca.value = '';
        inputTipoChassis.value = '';
        inputChassisId.value = '';
        aplicarEjesLlantas(null);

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

        // Equipo de arrastre: prefijo (CH, PL, DL, FU o PI) + 4 dígitos
        if (!/^(CH|PL|DL|FU|PI)[0-9]{4}$/.test(valor)) {
            if (valor.length >= 6) {
                feedback.textContent = '✖ Use el prefijo y 4 dígitos: CH1001, PL0170, DL0021, FU0208 o PI0208';
                feedback.style.color = 'red';
            }
            chassisValido = false;
            actualizarEstadoBotonGuardar();
            return;
        }

        if (valor === ultimoChassisValidado) return;

        ultimoChassisValidado = valor;
        const version = versionChassis;

        fetch(`/ajax/validar-chassis?chass_numero=${encodeURIComponent(valor)}`)
            .then(res => res.json())
            .then(data => {

                if (version !== versionChassis) return;

                switch (data.status) {

                    case 'valido':

                        feedback.textContent = '✔ Equipo válido';
                        feedback.style.color = 'green';

                        inputPlaca.value = data.placa ?? '';
                        inputTipoChassis.value = data.tipo ?? '';
                        inputChassisId.value = data.id ?? '';
                        aplicarEjesLlantas(data.ejes);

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

                        feedback.textContent = '⚠ Equipo en taller';
                        feedback.style.color = 'orange';

                        inputPlaca.value = '';
                        inputTipoChassis.value = '';
                        inputChassisId.value = '';
                        aplicarEjesLlantas(null);

                        chassisValido = false;

                    break;

                    case 'no_existe':

                        feedback.textContent = '✖ Equipo no existe';
                        feedback.style.color = 'red';

                        inputPlaca.value = '';
                        inputTipoChassis.value = '';
                        inputChassisId.value = '';
                        aplicarEjesLlantas(null);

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
            feedback.textContent = '⚠ El equipo de arrastre debe estar disponible y, si tiene movimientos, su último ingreso debe ser en este recinto';
            feedback.style.color = 'red';
            input.focus();
        }
    });

    // ================= Validación automática de cabezal =================

    const inputCabezal = document.getElementById('cabezal');
    const feedbackCabezal = document.getElementById('cabezal-feedback');
    const inputPlacaCabezal = document.getElementById('placa_cabezal');

    let cabezalTimeout;
    let cabezalValido = false;
    let ultimoCabezalValidado = null;
    let versionCabezal = 0;
    // La placa viene de la base de datos (solo lectura) o se escribe a mano (AGREGADO)
    let placaAutomatica = false;

    function mostrarFeedbackCabezal(texto, color) {
        feedbackCabezal.textContent = texto;
        feedbackCabezal.style.color = color;
    }

    function liberarPlacaCabezal() {
        if (placaAutomatica) inputPlacaCabezal.value = '';
        placaAutomatica = false;
        inputPlacaCabezal.readOnly = false;
    }

    // ---- Placa de un AGREGADO: no puede ser la de un cabezal registrado ----

    const feedbackPlacaCabezal = document.getElementById('placa-cabezal-feedback');
    let esAgregado = false;
    let placaEsDeCabezal = false;
    let placaCabezalTimeout;
    let versionPlacaCabezal = 0;

    function limpiarValidacionPlaca() {
        versionPlacaCabezal++;
        placaEsDeCabezal = false;
        feedbackPlacaCabezal.textContent = '';
    }

    function validarPlacaAgregado() {

        clearTimeout(placaCabezalTimeout);
        limpiarValidacionPlaca();
        const version = versionPlacaCabezal;
        const placa = inputPlacaCabezal.value.trim().toUpperCase();

        if (!esAgregado || !/^C-\d{3}[A-Z]{3}$/.test(placa)) return;

        fetch(`/ajax/validar-placa-agregado?placa=${encodeURIComponent(placa)}`)
            .then(res => {
                if (!res.ok) throw new Error('Error al validar la placa');
                return res.json();
            })
            .then(data => {
                if (version !== versionPlacaCabezal) return;

                if (data.status === 'es_cabezal') {
                    placaEsDeCabezal = true;
                    feedbackPlacaCabezal.textContent = `✖ Es la placa del cabezal ${data.codigo}; escríbalo como ${data.codigo}`;
                    feedbackPlacaCabezal.style.color = 'red';
                }
            })
            .catch(() => {
                // Si falla la consulta, el servidor vuelve a validar al guardar
            });
    }

    inputPlacaCabezal.addEventListener('input', function () {
        limpiarValidacionPlaca();
        clearTimeout(placaCabezalTimeout);
        if (esAgregado && this.value.length >= 8) {
            placaCabezalTimeout = setTimeout(validarPlacaAgregado, 300);
        }
    });

    inputPlacaCabezal.addEventListener('blur', validarPlacaAgregado);

    function validarCabezal() {

        clearTimeout(cabezalTimeout);
        const valor = inputCabezal.value.trim();

        if (valor === ultimoCabezalValidado) return;
        ultimoCabezalValidado = valor;
        const version = versionCabezal;

        if (valor === '') {
            cabezalValido = false;
            mostrarFeedbackCabezal('', '');
            return;
        }

        if (valor === 'AGREGADO') {
            cabezalValido = true;
            esAgregado = true;
            liberarPlacaCabezal();
            mostrarFeedbackCabezal('✔ Agregado: escriba la placa', 'green');
            validarPlacaAgregado();
            return;
        }

        if (!/^CA\d{4}$/.test(valor)) {
            cabezalValido = false;
            liberarPlacaCabezal();
            mostrarFeedbackCabezal('✖ Escriba el cabezal como CA0093 o AGREGADO', 'red');
            return;
        }

        fetch(`/ajax/validar-cabezal?cabezal=${encodeURIComponent(valor)}`)
            .then(res => {
                if (!res.ok) throw new Error('Error al validar el cabezal');
                return res.json();
            })
            .then(data => {

                if (version !== versionCabezal) return;

                switch (data.status) {

                    case 'valido':
                        mostrarFeedbackCabezal('✔ Cabezal válido', 'green');
                        inputPlacaCabezal.value = data.placa ?? '';
                        inputPlacaCabezal.readOnly = true;
                        placaAutomatica = true;
                        cabezalValido = true;
                    break;

                    case 'taller':
                        mostrarFeedbackCabezal('⚠ Cabezal en taller', 'orange');
                        liberarPlacaCabezal();
                        cabezalValido = false;
                    break;

                    case 'no_existe':
                        mostrarFeedbackCabezal('✖ Cabezal no existe', 'red');
                        liberarPlacaCabezal();
                        cabezalValido = false;
                    break;

                    default:
                        throw new Error('Respuesta inesperada al validar el cabezal');
                }
            })
            .catch(() => {
                if (version !== versionCabezal) return;
                ultimoCabezalValidado = null;
                cabezalValido = false;
                liberarPlacaCabezal();
                mostrarFeedbackCabezal('⚠ Error al validar el cabezal; inténtalo de nuevo', 'red');
            });
    }

    inputCabezal.addEventListener('input', function () {

        this.value = this.value.toUpperCase();
        ultimoCabezalValidado = null;
        versionCabezal++;
        cabezalValido = false;
        esAgregado = false;
        limpiarValidacionPlaca();
        mostrarFeedbackCabezal('', '');
        liberarPlacaCabezal();

        clearTimeout(cabezalTimeout);
        // El texto parcial (CA00, AGRE...) se valida al terminar de escribir o al salir del campo
        if (/^(AGREGADO|CA\d{4})$/.test(this.value)) {
            cabezalTimeout = setTimeout(validarCabezal, 300);
        }
    });

    inputCabezal.addEventListener('blur', validarCabezal);

    inputCabezal.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            validarCabezal();
        }
    });

    inputCabezal.form.addEventListener('submit', function (e) {
        if (esAgregado && placaEsDeCabezal) {
            e.preventDefault();
            inputPlacaCabezal.focus();
            return;
        }

        if (!cabezalValido) {
            e.preventDefault();
            if (!feedbackCabezal.textContent) {
                validarCabezal();
            }
            if (!feedbackCabezal.textContent) {
                mostrarFeedbackCabezal('⚠ Valida el cabezal antes de guardar', 'red');
            }
            inputCabezal.focus();
        }
    });

    // Al volver con old() tras un error de validación se vuelve a validar el cabezal
    if (inputCabezal.value.trim() !== '') {
        validarCabezal();
    }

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
        campos: { pv: 'gen_pv', fecha_pv: 'gen_fecha_pv', horometro: 'gen_horometro_ingreso', gal_ingreso: 'mov_comb_nivel_ingreso' },
        cargado: false,
        valido: false,
        lastValue: '',
        version: 0
    },
    {
        input: document.getElementById('gen_numero_2'),
        inputId: document.getElementById('gen_id_2'),
        feedback: document.getElementById('genset-feedback-2'),
        campos: { pv: 'gen_pv_2', fecha_pv: 'gen_fecha_pv_2', horometro: 'gen_horometro_ingreso_2', gal_ingreso: 'mov_comb_nivel_ingreso_2' },
        cargado: false,
        valido: true,
        lastValue: '',
        version: 0
    }
];

// ================= Datos del último ingreso del genset =================

function campoGenset(config, clave) {
    return document.querySelector(`input[name="${config.campos[clave]}"]`);
}

// Quita solo lo que se cargó automáticamente; los campos de salida nunca se tocan
function limpiarDatosIngresoGenset(config) {
    if (!config.cargado) return;

    config.cargado = false;
    Object.keys(config.campos).forEach(clave => {
        const campo = campoGenset(config, clave);
        if (!campo) return;
        campo.value = clave === 'fecha_pv' ? new Date().toLocaleDateString('en-CA') : '';
    });
}

function cargarDatosIngresoGenset(config, datos) {
    limpiarDatosIngresoGenset(config);
    if (!datos) return;

    const valores = {
        pv: datos.pv,
        fecha_pv: datos.fecha_pv,
        horometro: datos.horometro,
        gal_ingreso: datos.gal_ingreso
    };

    Object.entries(valores).forEach(([clave, valor]) => {
        const campo = campoGenset(config, clave);
        if (campo && valor !== null && valor !== undefined && valor !== '') {
            campo.value = valor;
            config.cargado = true;
        }
    });
}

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

        limpiarDatosIngresoGenset(config);
        if (config.feedback) config.feedback.textContent = '';
        if (config.inputId) config.inputId.value = '';

        evaluarGensets();
        return;
    }

    // Genset: GS + 4 dígitos. Solo se consulta cuando el formato está completo.
    if (!/^GS[0-9]{4}$/.test(valor)) {
        config.valido = false;
        limpiarDatosIngresoGenset(config);
        if (config.inputId) config.inputId.value = '';
        if (config.feedback) {
            config.feedback.textContent = valor.length >= 6 ? '✖ Use el prefijo y 4 dígitos: GS5362' : '';
            config.feedback.style.color = 'red';
        }
        evaluarGensets();
        return;
    }

    fetch(`/ajax/validar-genset?gen_numero=${encodeURIComponent(valor)}`)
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
                    cargarDatosIngresoGenset(config, data.ultimo_ingreso);
                break;

                case 'taller':
                    config.feedback.textContent = '⚠ Genset en taller';
                    config.feedback.style.color = 'orange';
                    config.valido = false;
                    limpiarDatosIngresoGenset(config);
                    if (config.inputId) config.inputId.value = '';
                break;

                case 'no_existe':
                    config.feedback.textContent = '✖ Genset no existe';
                    config.feedback.style.color = 'red';
                    config.valido = false;
                    limpiarDatosIngresoGenset(config);
                    if (config.inputId) config.inputId.value = '';
                break;

                case 'no_es_ingreso':
                case 'ingreso_otro_recinto':
                    config.feedback.textContent = '✖ ' + data.mensaje;
                    config.feedback.style.color = 'red';
                    config.valido = false;
                    limpiarDatosIngresoGenset(config);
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

        this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');

        if (config.feedback) config.feedback.textContent = '';

        config.valido = false;
        config.lastValue = '';
        config.version++;

        limpiarDatosIngresoGenset(config);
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