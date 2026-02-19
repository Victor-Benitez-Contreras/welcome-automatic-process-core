const API_URL = '../api/endpoints/campaign_rules.php';
let authToken = localStorage.getItem('adminToken') || '';

document.addEventListener('DOMContentLoaded', () => {
    if (authToken) {
        loadRules();
    } else {
        document.getElementById('auth-section').style.display = 'flex';
    }
});

function login() {
    const token = document.getElementById('admin-token').value;
    if (token) {
        authToken = token;
        localStorage.setItem('adminToken', token);
        document.getElementById('auth-section').style.display = 'none';
        loadRules();
    }
}

async function loadRules() {
    try {
        const res = await fetch(`${API_URL}?token=${authToken}`);
        if (!res.ok) throw new Error('Token inválido o error de servidor');
        const rules = await res.json();
        renderRules(rules);
        document.getElementById('main-section').style.display = 'block';
    } catch (e) {
        alert(e.message);
        localStorage.removeItem('adminToken');
        location.reload();
    }
}

function renderRules(rules) {
    const tbody = document.getElementById('rules-body');
    tbody.innerHTML = '';

    const segmentoLabels = {
        'todos': 'Todos',
        'residencial': 'Residencial',
        'negocio': 'Negocio',
        'ggcc': 'GGCC'
    };
    const segmentoColors = {
        'todos': 'var(--secondary-medium-gray-2)',
        'residencial': 'var(--primary-verisure-blue)',
        'negocio': 'var(--warning-orange, #e67e22)',
        'ggcc': 'var(--success-green, #27ae60)'
    };

    rules.forEach(rule => {
        const tr = document.createElement('tr');
        const statusClass = rule.active == 1 ? 'success' : 'error';
        const statusText = rule.active == 1 ? 'Activo' : 'Inactivo';
        const seg = rule.segmento || 'todos';
        const segLabel = segmentoLabels[seg] || seg;
        const segColor = segmentoColors[seg] || 'var(--secondary-medium-gray-2)';

        tr.innerHTML = `
            <td><strong style="color:var(--extra-web-black)">${rule.name}</strong></td>
            <td><span style="background:${segColor}; color:#fff; padding:0.2rem 0.6rem; border-radius:12px; font-size:0.75rem; font-weight:600;">${segLabel}</span></td>
            <td>${rule.days_offset} días</td>
            <td style="font-family: monospace; color: var(--secondary-medium-gray-2)">${rule.template_suffix || '<small>N/A</small>'}</td>
            <td><span class="status-tag ${statusClass}">${statusText}</span></td>
            <td>
                <button class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick='editRule(${JSON.stringify(rule)})'>
                    <i class="fa fa-edit"></i>
                </button>
                <button class="btn btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; background: var(--error-bg); color: var(--error-red);" onclick="deleteRule(${rule.id})">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function openModal(rule = null) {
    const modal = document.getElementById('ruleModal');
    const title = document.getElementById('modalTitle');

    if (rule) {
        title.textContent = 'Editar Regla';
        document.getElementById('ruleId').value = rule.id;
        document.getElementById('name').value = rule.name;
        document.getElementById('days_offset').value = rule.days_offset;
        document.getElementById('segmento').value = rule.segmento || 'todos';
        document.getElementById('template_suffix').value = rule.template_suffix;
        document.getElementById('active').value = rule.active;
    } else {
        title.textContent = 'Nueva Regla';
        document.getElementById('ruleForm').reset();
        document.getElementById('ruleId').value = '';
    }

    modal.classList.add('active');
}

function closeModal() {
    document.getElementById('ruleModal').classList.remove('active');
}

function editRule(rule) {
    openModal(rule);
}

async function deleteRule(id) {
    if (!confirm('¿Estás seguro de eliminar esta regla?')) return;

    try {
        await fetch(`${API_URL}?id=${id}&token=${authToken}`, { method: 'DELETE' });
        loadRules();
    } catch (e) {
        console.error(e);
        alert('Error al eliminar');
    }
}

async function saveRule(e) {
    e.preventDefault();
    const id = document.getElementById('ruleId').value;
    const data = {
        id: id,
        name: document.getElementById('name').value,
        days_offset: document.getElementById('days_offset').value,
        segmento: document.getElementById('segmento').value,
        template_suffix: document.getElementById('template_suffix').value,
        active: document.getElementById('active').value
    };

    const method = id ? 'PUT' : 'POST';

    try {
        const res = await fetch(`${API_URL}?token=${authToken}`, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        if (!res.ok) throw new Error('Error al guardar');

        closeModal();
        loadRules();
    } catch (e) {
        alert(e.message);
    }
}
