// Formulario de ingreso: busca la salida por boleta y rellena el formulario con sus datos
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form-entrada');
    const campo = nombre => form.elements[nombre];
    const cabeceras = { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };

    const hoy = new Date();
    const fechaHoy = hoy.getFullYear() + '-'
        + String(hoy.getMonth() + 1).padStart(2, '0') + '-'
        + String(hoy.getDate()).padStart(2, '0');

    // ================= Mayúsculas en campos de texto =================
    form.querySelectorAll('input[type="text"], input:not([type]), textarea').forEach(function (input) {
        input.addEventListener('input', function () {
            this.value = this.value.toUpperCase();
        });
    });

    // ================= Hora HH:mm =================
    const inputHora = document.getElementById('hora');
    inputHora.addEventListener('input', function () {
        let valor = inputHora.value.replace(/\D/g, '');
        if (valor.length >= 3) {
            valor = valor.substring(0, 2) + ':' + valor.substring(2, 4);
        }
        inputHora.value = valor;
    });

    // ================= Contenedor: habilita los campos dependientes =================
    const contenedor = campo('mov_contenedor');
    const dependientes = ['previaje', 'fecha_pv', 'naviera', 'setpoint', 'damper', 'sello_plastico']
        .map(id => document.getElementById(id));

    function actualizarContenedor() {
        const valido = /^[A-Za-z]{4}[0-9]{7}$/.test(contenedor.value.trim());
        dependientes.forEach(function (input) {
            input.disabled = !valido;
            input.required = valido;
            if (!valido) input.value = '';
        });
        if (valido && !document.getElementById('fecha_pv').value) {
            document.getElementById('fecha_pv').value = fechaHoy;
        }
    }

    contenedor.addEventListener('input', actualizarContenedor);

    // ================= Llantas 9-12: obligatorias con 3 ejes, de solo lectura con 2 =================
    function aplicarEjes(ejes) {
        const tres = Number(ejes) === 3;
        const dos = Number(ejes) === 2;
        campo('chass_ejes').value = ejes ? String(ejes) : '';
        for (let i = 9; i <= 12; i++) {
            [1, 2, 3].forEach(function (n) {
                const input = campo(`mov_llanta${i}_${n}`);
                input.required = tres;
                input.readOnly = dos;
                if (dos) input.value = '';
            });
        }
    }

    // ================= Validación de gensets (editables) =================
    const gensets = [
        {
            visible: document.getElementById('gen_numero'),
            id: document.getElementById('gen_id_1'),
            feedback: document.getElementById('genset-feedback'),
            salida: {
                pv: 'gen_pv', fecha_pv: 'gen_fecha_pv', horometro: 'gen_horometro_salida', galones: 'mov_comb_galones_salida',
                abastecimiento: 'mov_comb_carga', tanque: 'mov_comb_tanque', puerta: 'mov_comb_puerta',
                panel_1: 'mov_comb_panel_1', panel_2: 'mov_comb_panel_2',
            },
        },
        {
            visible: document.getElementById('gen_numero_2'),
            id: document.getElementById('gen_id_2'),
            feedback: document.getElementById('genset-feedback-2'),
            salida: {
                pv: 'gen_pv_2', fecha_pv: 'gen_fecha_pv_2', horometro: 'gen_horometro_salida_2', galones: 'mov_comb_galones_salida_2',
                abastecimiento: 'mov_comb_carga_2', tanque: 'mov_comb_tanque_2', puerta: 'mov_comb_puerta_2',
                panel_1: 'mov_comb_panel_1_2', panel_2: 'mov_comb_panel_2_2',
            },
        },
    ];

    // Solo estos vienen siempre de la salida del genset; el resto se puede corregir en el ingreso
    const soloLecturaSalida = ['horometro', 'galones'];

    gensets.forEach(function (g) {
        g.version = 0;
        g.valido = g.id.value !== '';
        g.ultimo = g.visible.value.trim();
    });

    function marcarGenset(g, texto, color) {
        g.feedback.textContent = texto;
        g.feedback.style.color = color;
    }

    // Datos con los que el genset salió la última vez (aunque fuera en otro chassis); sin salida previa quedan vacíos
    function cargarUltimaSalida(g, ultima) {
        Object.entries(g.salida).forEach(function ([clave, nombre]) {
            const input = campo(nombre);
            input.value = ultima ? ultima[clave] : '';
            if (input.type === 'date' && input.value === '') input.value = fechaHoy;
            // Sin salida previa no hay de dónde tomarlos: se dejan editables para no bloquear el ingreso
            if (soloLecturaSalida.includes(clave)) input.readOnly = ultima !== null;
        });
    }

    function reiniciarGenset(g) {
        g.version++;
        g.valido = false;
        g.ultimo = '';
        g.id.value = '';
        g.feedback.textContent = '';
        // Esos datos pertenecían al genset anterior
        cargarUltimaSalida(g, null);
        soloLecturaSalida.forEach(clave => campo(g.salida[clave]).readOnly = true);
    }

    function gensetsDuplicados() {
        const a = gensets[0].visible.value.trim();
        const b = gensets[1].visible.value.trim();
        return !gensets[1].visible.disabled && a !== '' && a === b;
    }

    function validarGenset(g) {
        const valor = g.visible.value.trim();

        if (valor === '') {
            reiniciarGenset(g);
            return;
        }
        if (g.valido && valor === g.ultimo) return;

        // Genset: GS + 4 dígitos. Solo se consulta cuando el formato está completo.
        if (!/^GS[0-9]{4}$/.test(valor)) {
            reiniciarGenset(g);
            if (valor.length >= 6) marcarGenset(g, '✖ Use el prefijo y 4 dígitos: GS5362', 'red');
            return;
        }

        g.ultimo = valor;
        const version = g.version;

        fetch(`${form.dataset.urlGenset}?gen_numero=${encodeURIComponent(valor)}`, cabeceras)
            .then(res => {
                if (!res.ok) throw new Error('Error al validar el genset');
                return res.json();
            })
            .then(function (data) {
                if (version !== g.version || g.visible.disabled) return;

                if (data.status === 'valido') {
                    g.id.value = data.id ?? '';
                    g.valido = true;
                    if (gensetsDuplicados()) {
                        g.id.value = '';
                        g.valido = false;
                        marcarGenset(g, '✖ Genset duplicado', 'red');
                        return;
                    }
                    cargarUltimaSalida(g, data.ultima_salida);
                    if (data.ultima_salida) {
                        marcarGenset(g, '✔ Genset válido (datos de su última salida, boleta ' + data.ultima_salida.boleta + ')', 'green');
                    } else {
                        marcarGenset(g, '⚠ Genset válido, pero no tiene salidas registradas: ingrese el horómetro y los galones de salida', 'orange');
                    }
                    return;
                }

                g.id.value = '';
                g.valido = false;
                if (data.status === 'taller') {
                    marcarGenset(g, '⚠ Genset en taller', 'orange');
                } else {
                    marcarGenset(g, '✖ Genset no existe', 'red');
                }
            })
            .catch(function () {
                if (version !== g.version) return;
                g.ultimo = '';
                g.valido = false;
                g.id.value = '';
                marcarGenset(g, '⚠ Error al validar el genset; inténtalo de nuevo', 'red');
            });
    }

    gensets.forEach(function (g) {
        g.visible.addEventListener('input', function () {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            reiniciarGenset(g);
        });
        g.visible.addEventListener('blur', () => validarGenset(g));
        g.visible.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                validarGenset(g);
            }
        });
    });

    // ================= Ingreso sin motor / segundo Genset =================
    const sinMotor = campo('sin_motor');
    const toggleGenset2 = campo('toggle_genset_2');
    const genset2 = document.getElementById('genset_2_section');
    const gensetContenedor = document.getElementById('genset_container');
    const combustible2 = document.getElementById('combustible_2_section');
    const combustibleContenedor = document.getElementById('combustible_container');

    function configurar(selector, habilitado) {
        document.querySelectorAll(selector).forEach(function (input) {
            input.disabled = !habilitado;
            input.required = habilitado && !('opcional' in input.dataset);
        });
    }

    function vaciarSeccion(selector) {
        document.querySelectorAll(selector).forEach(function (input) {
            input.value = input.type === 'date' ? fechaHoy : '';
        });
    }

    function mostrarSegundo() {
        const visible = toggleGenset2.checked;
        genset2.style.display = visible ? 'block' : 'none';
        combustible2.style.display = visible ? 'block' : 'none';
        gensetContenedor.classList.toggle('dual-genset', visible);
        combustibleContenedor.classList.toggle('dual-genset', visible);
    }

    function actualizarMotor() {
        const sin = sinMotor.checked;
        const segundo = !sin && toggleGenset2.checked;

        toggleGenset2.disabled = sin;

        configurar('#genset_1_section input, #combustible_1_section input', !sin);
        configurar('#genset_2_section input, #combustible_2_section input', segundo);

        if (sin) {
            vaciarSeccion('#genset_1_section input, #combustible_1_section input');
            reiniciarGenset(gensets[0]);
        }
        if (!segundo) {
            reiniciarGenset(gensets[1]);
        }

        document.querySelectorAll('#revision_genset input[type="radio"]').forEach(function (radio) {
            radio.disabled = sin;
            radio.required = !sin && radio.value === 'bueno';
            if (sin) radio.checked = false;
        });
    }

    toggleGenset2.addEventListener('change', function () {
        if (!this.checked) vaciarSeccion('#genset_2_section input, #combustible_2_section input');
        mostrarSegundo();
        actualizarMotor();
    });

    sinMotor.addEventListener('change', function () {
        if (this.checked && toggleGenset2.checked) {
            toggleGenset2.checked = false;
            vaciarSeccion('#genset_2_section input, #combustible_2_section input');
            mostrarSegundo();
        }
        actualizarMotor();
    });

    // ================= Boleta: buscar la salida y rellenar el formulario =================
    const boleta = campo('mov_boleta');
    const boletaFeedback = document.getElementById('boleta-feedback');
    // Boleta cuyos datos están cargados actualmente en el formulario
    let boletaCargada = campo('mov_chassis').value !== '' ? boleta.value.trim() : '';
    let boletaEnCurso = '';
    let versionBusqueda = 0;

    // Campos que no dependen de la salida y se conservan al vaciar el formulario
    const conservar = ['mov_boleta', 'mov_recinto', 'mov_condicionista', 'mov_digitador', 'mov_movimiento', 'mov_fecha', 'mov_hora', 'firma_piloto', '_token'];

    function marcarBoleta(texto, color) {
        boletaFeedback.textContent = texto;
        boletaFeedback.style.color = color;
    }

    // Sin una boleta válida cargada no se puede escribir en el resto del formulario
    const bloqueos = document.querySelectorAll('fieldset.bloqueo-boleta');
    const btnGuardar = document.getElementById('btn-guardar');

    function actualizarBloqueo() {
        const habilitado = boletaCargada !== '' && boletaCargada === boleta.value.trim();
        bloqueos.forEach(fieldset => fieldset.disabled = !habilitado);
        btnGuardar.disabled = !habilitado;
        if (!habilitado && boletaFeedback.textContent === '') {
            marcarBoleta(' Habilitar formulario', 'gray');
        }
    }

    function asignar(nombre, valor) {
        const elemento = campo(nombre);
        if (!elemento) return;

        if (elemento instanceof RadioNodeList) {
            Array.from(elemento).forEach(radio => radio.checked = radio.value === valor);
            return;
        }
        elemento.value = valor === '' && elemento.type === 'date' ? fechaHoy : valor;
    }

    function vaciar() {
        Array.from(form.elements).forEach(function (el) {
            if (!el.name || conservar.includes(el.name)) return;
            if (el.type === 'radio' || el.type === 'checkbox') {
                el.checked = false;
            } else if (el.tagName === 'SELECT') {
                el.value = '';
            } else if (el.tagName === 'TEXTAREA' || ['text', 'number', 'hidden', 'date'].includes(el.type)) {
                el.value = el.type === 'date' ? fechaHoy : '';
            }
        });

        mostrarSegundo();
        actualizarMotor();
        actualizarContenedor();
        aplicarEjes(0);
        gensets.forEach(reiniciarGenset);
    }

    function llenar(data) {
        const datos = data.campos;

        // Primero el estado del motor y el contenedor, que habilitan o deshabilitan otros campos
        sinMotor.checked = !!datos.sin_motor;
        toggleGenset2.checked = !!datos.toggle_genset_2;
        mostrarSegundo();
        actualizarMotor();

        asignar('mov_contenedor', datos.mov_contenedor);
        actualizarContenedor();

        Object.entries(datos).forEach(function ([nombre, valor]) {
            if (typeof valor !== 'boolean') asignar(nombre, valor);
        });

        aplicarEjes(data.ejes);

        gensets.forEach(function (g) {
            g.version++;
            g.valido = g.id.value !== '';
            g.ultimo = g.visible.value.trim();
            marcarGenset(g, g.valido ? '✔ Genset de la salida' : '', 'green');
        });
    }

    function buscarSalida() {
        const valor = boleta.value.trim();

        if (valor === '') {
            marcarBoleta('', '');
            return;
        }
        if (!/^\d{4}-\d{7}$/.test(valor)) {
            marcarBoleta('⚠ Formato de boleta: AAAA-0000000', 'orange');
            return;
        }
        if (valor === boletaCargada || valor === boletaEnCurso) return;

        boletaEnCurso = valor;
        const version = ++versionBusqueda;
        marcarBoleta('Buscando salida...', 'gray');

        fetch(`${form.dataset.urlBuscar}?boleta=${encodeURIComponent(valor)}`, cabeceras)
            .then(res => {
                if (!res.ok) throw new Error('Error al buscar la salida');
                return res.json();
            })
            .then(function (data) {
                if (version !== versionBusqueda) return;
                boletaEnCurso = '';

                if (data.status === 'valido') {
                    llenar(data);
                    boletaCargada = valor;
                    marcarBoleta('✔ Salida encontrada', 'green');
                    actualizarBloqueo();
                    campo('mov_cabezal').focus();
                    mostrarMensaje('Se cargaron los datos de la salida. Actualiza lo que haya cambiado antes de guardar.', 'success');
                } else {
                    vaciar();
                    boletaCargada = '';
                    marcarBoleta('✖ ' + data.mensaje, 'red');
                    actualizarBloqueo();
                }
            })
            .catch(function () {
                if (version !== versionBusqueda) return;
                boletaEnCurso = '';
                marcarBoleta('⚠ Error al buscar la boleta; inténtalo de nuevo', 'red');
            });
    }

    boleta.addEventListener('input', function () {
        const digitos = this.value.replace(/\D/g, '').slice(0, 11);
        this.value = digitos.length > 4 ? digitos.slice(0, 4) + '-' + digitos.slice(4) : digitos;
        versionBusqueda++;
        boletaEnCurso = '';
        marcarBoleta('', '');
        actualizarBloqueo();
    });
    boleta.addEventListener('blur', buscarSalida);
    boleta.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarSalida();
        }
    });

    // ================= Inspecciones: abre el modal si falla un campo dentro =================
    const llantasModal = document.getElementById('llantasModal');
    let primerCampoInvalido = null;

    form.addEventListener('invalid', function (e) {
        if (!primerCampoInvalido) {
            primerCampoInvalido = e.target;
            setTimeout(function () {
                const invalido = primerCampoInvalido;
                primerCampoInvalido = null;
                if (llantasModal.contains(invalido) && !llantasModal.classList.contains('show')) {
                    $(llantasModal).one('shown.bs.modal', () => invalido.reportValidity());
                    $(llantasModal).modal('show');
                }
            }, 0);
        }

        if (!llantasModal.classList.contains('show')
            && (llantasModal.contains(e.target) || llantasModal.contains(primerCampoInvalido))) {
            e.preventDefault();
        }
    }, true);

    // ================= Guardar =================
    form.addEventListener('submit', function (e) {
        // La firma (firma-salida.js) ya detuvo el envío si falta
        if (e.defaultPrevented) return;

        if (boletaCargada === '' || boletaCargada !== boleta.value.trim() || campo('mov_chassis').value === '') {
            e.preventDefault();
            marcarBoleta('⚠ Busque la boleta de salida antes de guardar', 'red');
            boleta.focus();
            return;
        }

        if (gensetsDuplicados()) {
            e.preventDefault();
            marcarGenset(gensets[1], '✖ Genset duplicado', 'red');
            gensets[1].visible.focus();
            return;
        }

        const invalido = gensets.find(g => !g.visible.disabled && !g.valido);
        if (invalido) {
            e.preventDefault();
            validarGenset(invalido);
            if (!invalido.feedback.textContent) {
                marcarGenset(invalido, '⚠ Valida el genset antes de guardar', 'red');
            }
            invalido.visible.focus();
        }
    });

    function mostrarMensaje(texto, tipo) {
        const encabezado = document.querySelector('.card-header');
        const alerta = document.createElement('div');
        alerta.className = 'mensaje-alert ' + tipo;
        alerta.textContent = texto;
        encabezado.parentNode.insertBefore(alerta, encabezado.nextSibling);
        setTimeout(() => alerta.remove(), 5000);
    }

    // ================= Estado inicial (también al volver con old() tras un error de validación) =================
    mostrarSegundo();
    actualizarMotor();
    actualizarContenedor();
    aplicarEjes(campo('chass_ejes').value);
    actualizarBloqueo();
});
