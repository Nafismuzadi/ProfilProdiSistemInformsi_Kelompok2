import { initOfflineOverlay } from '../offline';

initOfflineOverlay();

// Panel admin memakai navigasi SPA Livewire: isi <body> diganti tanpa reload,
// jadi overlay perlu disiapkan ulang setiap kali halaman berpindah.
document.addEventListener('livewire:navigated', () => initOfflineOverlay());

const HEIC_EXTENSION = /\.(heic|heif)$/i;

function isHeicFile(file) {
    if (!(file instanceof File)) {
        return false;
    }

    return (
        HEIC_EXTENSION.test(file.name) ||
        file.type === 'image/heic' ||
        file.type === 'image/heif'
    );
}

async function convertHeicToJpeg(file) {
    const { default: heic2any } = await import('heic2any');

    const converted = await heic2any({
        blob: file,
        toType: 'image/jpeg',
        quality: 0.9,
    });

    const blob = Array.isArray(converted) ? converted[0] : converted;
    const name = file.name.replace(HEIC_EXTENSION, '.jpg');

    return new File([blob], name, {
        type: 'image/jpeg',
        lastModified: Date.now(),
    });
}

async function convertHeicFiles(fileList) {
    return Promise.all(
        Array.from(fileList).map(async (file) => {
            if (!isHeicFile(file)) {
                return file;
            }

            try {
                return await convertHeicToJpeg(file);
            } catch (error) {
                // Biarkan file asli diteruskan supaya server menolak dengan pesan jelas.
                console.error('Gagal mengonversi foto HEIC:', error);

                return file;
            }
        }),
    );
}

function makeDataTransfer(files) {
    const transfer = new DataTransfer();

    files.forEach((file) => transfer.items.add(file));

    return transfer;
}

/**
 * Foto HEIC/HEIF dari iPhone tidak bisa dibaca GD maupun browser, jadi
 * dikonversi ke JPG di sisi klien sebelum FilePond memprosesnya.
 * FilePond mendengarkan event `change` pada <input type="file"> dan `drop`
 * pada elemen upload, jadi keduanya dicegat di fase capture.
 */
document.addEventListener(
    'change',
    async (event) => {
        const input = event.target;

        if (!(input instanceof HTMLInputElement) || input.type !== 'file') {
            return;
        }

        if (input.dataset.heicHandled === '1') {
            delete input.dataset.heicHandled;

            return;
        }

        if (!input.files || !Array.from(input.files).some(isHeicFile)) {
            return;
        }

        event.stopImmediatePropagation();

        const files = await convertHeicFiles(input.files);

        input.files = makeDataTransfer(files).files;
        input.dataset.heicHandled = '1';
        input.dispatchEvent(new Event('change', { bubbles: true }));
    },
    true,
);

document.addEventListener(
    'drop',
    async (event) => {
        const transfer = event.dataTransfer;

        if (!transfer?.files?.length || !Array.from(transfer.files).some(isHeicFile)) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        const files = await convertHeicFiles(transfer.files);
        const target = event.target instanceof Element ? event.target : document.body;

        target.dispatchEvent(
            new DragEvent('drop', {
                bubbles: true,
                cancelable: true,
                dataTransfer: makeDataTransfer(files),
            }),
        );
    },
    true,
);
