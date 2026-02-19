let allUsers = [];

async function fetchUsers() {
    try {
        const response = await fetch('../api/endpoints/get_users.php');
        const result = await response.json();

        if (result.status === 'success') {
            allUsers = result.data;
            renderTable(allUsers);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (err) {
        console.error(err);
        alert('Fallo al conectar con la API');
    }
}

function renderTable(users) {
    const tbody = document.getElementById('userTableBody');
    const emptyState = document.getElementById('emptyState');
    tbody.innerHTML = '';

    if (users.length === 0) {
        emptyState.style.display = 'block';
        return;
    }

    emptyState.style.display = 'none';

    users.forEach(user => {
        const tr = document.createElement('tr');
        const campaigns = user.campaigns_sent ? user.campaigns_sent.split(',') : [];
        let campaignHtml = '';

        if (campaigns.length > 0) {
            campaigns.forEach(c => {
                campaignHtml += `<span class="status-tag success" style="margin-right:4px; margin-bottom:4px;">${c}</span>`;
            });
        } else {
            campaignHtml = `<span class="status-tag warning">En espera</span>`;
        }

        tr.innerHTML = `
                    <td style="font-weight: 500; color: var(--extra-web-black)">${user.email}</td>
                    <td>${user.nombre || '-'}</td>
                    <td style="font-family: monospace; font-size: 0.75rem;">${user.id_instalacion || '-'}</td>
                    <td>${user.fecha_alta}</td>
                    <td style="font-family: monospace;">${user.segmento}</td>
                    <td>${campaignHtml}</td>
                    <td>${user.fecha_envio_real || '-'}</td>
                `;
        tbody.appendChild(tr);
    });
}

document.getElementById('searchInput').addEventListener('input', (e) => {
    const term = e.target.value.toLowerCase();
    const filtered = allUsers.filter(u =>
        u.email.toLowerCase().includes(term) ||
        (u.nombre && u.nombre.toLowerCase().includes(term)) ||
        (u.id_instalacion && u.id_instalacion.toLowerCase().includes(term))
    );
    renderTable(filtered);
});

// Loader logic
window.onload = () => {
    setTimeout(() => {
        document.getElementById('loader-container').classList.add('fade-out');
        setTimeout(() => {
            document.getElementById('loader-container').style.display = 'none';
        }, 500);
    }, 1000);
};

fetchUsers();