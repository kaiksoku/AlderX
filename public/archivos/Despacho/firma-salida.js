document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('firmaCanvas');
    const context = canvas.getContext('2d');
    const input = document.getElementById('firmaPiloto');
    const preview = document.getElementById('firmaVistaPrevia');
    const error = document.getElementById('firmaError');
    const modalError = document.getElementById('firmaModalError');
    const accept = document.getElementById('firmaAceptar');
    let drawing = false;
    let hasDrawing = false;
    let loading = false;
    let imageVersion = 0;

    function updatePreview() {
        preview.hidden = !input.value;
        if (input.value) {
            preview.src = input.value;
        } else {
            preview.removeAttribute('src');
        }
    }

    function point(event) {
        const bounds = canvas.getBoundingClientRect();
        return {
            x: (event.clientX - bounds.left) * canvas.width / bounds.width,
            y: (event.clientY - bounds.top) * canvas.height / bounds.height,
        };
    }

    function resetCanvas() {
        context.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawing = false;
        drawing = false;
        modalError.textContent = '';
    }

    updatePreview();

    $('#firmaModal').on('shown.bs.modal', function () {
        const version = ++imageVersion;
        resetCanvas();
        loading = Boolean(input.value);
        accept.disabled = loading;
        if (!input.value) return;

        const image = new Image();
        image.onload = function () {
            if (version !== imageVersion) return;
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            hasDrawing = true;
            loading = false;
            accept.disabled = false;
        };
        image.onerror = function () {
            if (version !== imageVersion) return;
            loading = false;
            accept.disabled = false;
            modalError.textContent = 'No se pudo cargar la firma anterior. Dibújela de nuevo.';
        };
        image.src = input.value;
    }).on('hidden.bs.modal', function () {
        imageVersion++;
        drawing = false;
    });

    canvas.addEventListener('pointerdown', function (event) {
        if (loading || event.button !== 0) return;
        event.preventDefault();
        canvas.setPointerCapture(event.pointerId);
        const p = point(event);
        context.strokeStyle = '#000';
        context.fillStyle = '#000';
        context.lineWidth = 3;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.beginPath();
        context.arc(p.x, p.y, 1.5, 0, 2 * Math.PI);
        context.fill();
        context.beginPath();
        context.moveTo(p.x, p.y);
        drawing = true;
        hasDrawing = true;
        modalError.textContent = '';
    });

    canvas.addEventListener('pointermove', function (event) {
        if (!drawing) return;
        event.preventDefault();
        const p = point(event);
        context.lineTo(p.x, p.y);
        context.stroke();
    });

    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (name) {
        canvas.addEventListener(name, function () {
            drawing = false;
        });
    });

    document.getElementById('firmaReiniciar').addEventListener('click', function () {
        imageVersion++;
        loading = false;
        accept.disabled = false;
        resetCanvas();
    });

    accept.addEventListener('click', function () {
        if (!hasDrawing) {
            modalError.textContent = 'Debe dibujar la firma del piloto.';
            return;
        }
        input.value = canvas.toDataURL('image/png');
        error.textContent = '';
        updatePreview();
        $('#firmaModal').modal('hide');
    });

    input.form.addEventListener('submit', function (event) {
        if (!input.value) {
            event.preventDefault();
            error.textContent = 'La firma del piloto es requerida.';
            $('#firmaModal').modal('show');
        }
    });
});
