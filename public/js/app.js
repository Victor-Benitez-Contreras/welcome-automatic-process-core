/**
 * Onboarding App - Dashboard Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    // Ejecutar carga inicial
    refreshDashboard();

    // Configurar el botón de ejecución manual
    const btnRun = document.getElementById('btnRun');
    if (btnRun) {
        btnRun.addEventListener('click', runEmailProcess);
    }
});

/**
 * Función principal para obtener datos de la API y actualizar la UI
 */
async function refreshDashboard() {
    try {
        const response = await fetch('../api/endpoints/get_metrics.php');
        const data = await response.json();

        if (data.status === 'success') {
            updateMetricsCards(data.metrics);
            updateLogsTable(data.logs);
        } else {
            console.error('Error en la respuesta de la API:', data);
        }
    } catch (error) {
        console.error('Error al conectar con la API:', error);
    }
}

/**
 * Actualiza todas las tarjetas de métricas numéricas
 */
function updateMetricsCards(m) {
    // Tarjeta superior y lateral de pendientes
    document.getElementById('count-pendientes').innerText = m.pendientes;
    document.getElementById('metric-pendientes').innerText = m.pendientes;

    // Nueva tarjeta: Enviados Totales
    document.getElementById('metric-enviados').innerText = m.enviados;

    // Engagement: Aperturas
    document.getElementById('metric-open-rate').innerText = m.open_rate;
    document.getElementById('metric-abiertos').innerText = `${m.abiertos} unidades`;

    // Engagement: Clics
    document.getElementById('metric-ctr').innerText = m.ctr;
    document.getElementById('metric-clics').innerText = `${m.clics} clics`;

    // Alertas (Spam + Rebotes)
    const alertasTotales = (parseInt(m.spam) || 0) + (parseInt(m.rebotes) || 0);
    document.getElementById('metric-alertas').innerText = alertasTotales;
}

/**
 * Renderiza las filas de la tabla de logs
 */
function updateLogsTable(logs) {
    const tableBody = document.getElementById('log-table');
    tableBody.innerHTML = ''; // Limpiar tabla

    if (!logs || logs.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="4">No hay registros disponibles</td></tr>';
        return;
    }

    // Mostrar los últimos 10 logs (invertidos para ver lo más reciente primero)
    logs.slice(-10).reverse().forEach(log => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${log.fecha || '-'}</td>
            <td>${log.origen || 'Sistema'}</td>
            <td>${log.enviados || 0}</td>
            <td><span class="badge">${log.estado}</span></td>
        `;
        tableBody.appendChild(row);
    });
}

/**
 * Lógica para disparar el envío manual
 */
async function runEmailProcess() {
    const btn = document.getElementById('btnRun');

    // Feedback visual
    btn.disabled = true;
    btn.innerText = 'Procesando...';

    try {
        const response = await fetch('../api/endpoints/run_process.php', { method: 'POST' });
        const result = await response.json();

        alert(result.message || 'Proceso finalizado');

        // Refrescar datos automáticamente tras el envío
        refreshDashboard();
    } catch (error) {
        alert('Error al ejecutar el proceso manual');
        console.error(error);
    } finally {
        btn.disabled = false;
        btn.innerText = 'Ejecutar envío manual';
    }
}

const loaderModal = document.getElementById('loader-container');
function hideLoader() {
    if (loaderModal) {
        loaderModal.classList.add('fade-out');
        loaderModal.addEventListener('transitionend', function handler() {
            loaderModal.style.display = 'none';
            loaderModal.removeEventListener('transitionend', handler);
            document.body.style.overflow = 'auto';
        });
    } else {
        document.body.style.overflow = 'auto'; // Si no hay loader, asegurarse de que el scroll se habilita
    }
}
window.onload = function () {
    setTimeout(hideLoader, 1500);
    document.body.style.overflow = 'hidden'; // Evitar scroll mientras el loader está activo
};