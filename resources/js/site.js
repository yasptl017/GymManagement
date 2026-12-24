/**
 * Signature pad of the public enrollment form: draws with a finger or mouse and keeps the drawing
 * as a PNG data URL in the hidden "signature" field.
 */
function setUpSignaturePad(form) {
    const canvas = form.querySelector('[data-signature-pad]');
    const input = form.querySelector('[data-signature-input]');
    const missing = form.querySelector('[data-signature-missing]');

    if (!canvas || !input) {
        return;
    }

    const context = canvas.getContext('2d');
    let drawing = false;
    let signed = false;

    context.lineWidth = 2.5;
    context.lineCap = 'round';
    context.lineJoin = 'round';
    context.strokeStyle = '#0f172a';

    if (input.value.startsWith('data:image/png;base64,')) {
        const previous = new Image();
        previous.addEventListener('load', () => context.drawImage(previous, 0, 0));
        previous.src = input.value;
        signed = true;
    }

    const point = (event) => {
        const box = canvas.getBoundingClientRect();

        return [(event.clientX - box.left) * (canvas.width / box.width), (event.clientY - box.top) * (canvas.height / box.height)];
    };

    canvas.addEventListener('pointerdown', (event) => {
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        context.beginPath();
        context.moveTo(...point(event));
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!drawing) {
            return;
        }

        context.lineTo(...point(event));
        context.stroke();
        signed = true;
    });

    const finish = () => {
        if (drawing && signed) {
            input.value = canvas.toDataURL('image/png');
            missing?.classList.add('hidden');
        }

        drawing = false;
    };

    canvas.addEventListener('pointerup', finish);
    canvas.addEventListener('pointercancel', finish);

    form.querySelector('[data-signature-clear]')?.addEventListener('click', () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        input.value = '';
        signed = false;
    });

    form.addEventListener('submit', (event) => {
        if (input.value === '') {
            event.preventDefault();
            missing?.classList.remove('hidden');
            canvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
}

document.querySelectorAll('[data-signature-form]').forEach(setUpSignaturePad);
