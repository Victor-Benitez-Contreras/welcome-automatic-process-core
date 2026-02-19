
const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('csv_file');
const fileNameDisplay = document.getElementById('file-name');

// Drag & Drop visual feedback
['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, e => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    }, false);
});

['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, e => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
    }, false);
});

dropZone.addEventListener('drop', e => {
    const dt = e.dataTransfer;
    const files = dt.files;
    fileInput.files = files;
    updateFileName(files[0]);
});

dropZone.addEventListener('click', () => fileInput.click());

fileInput.addEventListener('change', () => {
    if (fileInput.files.length > 0) {
        updateFileName(fileInput.files[0]);
    }
});

function updateFileName(file) {
    fileNameDisplay.textContent = file.name;
    fileNameDisplay.style.color = 'var(--main-color-red)';
}

document.getElementById('uploadForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const messageDiv = document.getElementById('message');
    const submitBtn = document.getElementById('submitBtn');
    const loadingDiv = document.getElementById('loading');

    messageDiv.style.display = 'none';
    messageDiv.className = '';
    submitBtn.disabled = true;
    loadingDiv.style.display = 'block';

    const file = fileInput.files[0];
    const token = document.getElementById('token').value;

    try {
        let fileToSend = file;

        if (file.name.endsWith('.xlsx') || file.name.endsWith('.xls')) {
            fileToSend = await convertExcelToCsv(file);
        }

        const formData = new FormData();
        formData.append('token', token);
        formData.append('csv_file', fileToSend, 'data.csv');

        const response = await fetch('../api/endpoints/upload_handler.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        messageDiv.style.display = 'block';
        if (response.ok) {
            messageDiv.innerHTML = `<i class="fa fa-check-circle"></i> ${result.message}`;
            messageDiv.style.background = 'var(--success-bg)';
            messageDiv.style.color = 'var(--success-green)';
            e.target.reset();
            fileNameDisplay.textContent = 'Haz clic para seleccionar o arrastra el archivo aquí';
            fileNameDisplay.style.color = 'inherit';
        } else {
            messageDiv.innerHTML = `<i class="fa fa-exclamation-circle"></i> Error: ${result.error || 'Ocurrió un error'}`;
            messageDiv.style.background = 'var(--error-bg)';
            messageDiv.style.color = 'var(--error-red)';
        }
    } catch (err) {
        console.error(err);
        messageDiv.style.display = 'block';
        messageDiv.innerHTML = `<i class="fa fa-times-circle"></i> Error: ${err.message}`;
        messageDiv.style.background = 'var(--error-bg)';
        messageDiv.style.color = 'var(--error-red)';
    } finally {
        submitBtn.disabled = false;
        loadingDiv.style.display = 'none';
    }
});

function convertExcelToCsv(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                const csvContent = XLSX.utils.sheet_to_csv(worksheet);
                const blob = new Blob([csvContent], { type: 'text/csv' });
                resolve(blob);
            } catch (err) {
                reject(new Error("No se pudo procesar el archivo Excel: " + err.message));
            }
        };
        reader.onerror = () => reject(new Error("Error al leer el archivo"));
        reader.readAsArrayBuffer(file);
    });
}

// Loader logic
window.onload = () => {
    setTimeout(() => {
        document.getElementById('loader-container').classList.add('fade-out');
        setTimeout(() => {
            document.getElementById('loader-container').style.display = 'none';
        }, 500);
    }, 1000);
};