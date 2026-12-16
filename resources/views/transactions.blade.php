<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payments API</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: #f4f5f7; color: #1f2933; }
        main { max-width: 960px; margin: 0 auto; padding: 24px 16px; }
        h1 { font-size: 1.4rem; margin: 0 0 16px; }
        section { background: #fff; border-radius: 8px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h2 { font-size: 1rem; margin: 0 0 12px; }
        form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
        label { display: flex; flex-direction: column; font-size: .8rem; gap: 4px; color: #52606d; }
        input, select, button { font: inherit; padding: 8px; border: 1px solid #cbd2d9; border-radius: 6px; }
        button { cursor: pointer; background: #2563eb; color: #fff; border-color: #2563eb; }
        button.secondary { background: #fff; color: #1f2933; border-color: #cbd2d9; }
        button.danger { background: #fff; color: #b91c1c; border-color: #fca5a5; }
        button:disabled { opacity: .5; cursor: not-allowed; }
        .actions { align-self: end; }
        .filters { display: flex; gap: 10px; align-items: end; margin-bottom: 12px; flex-wrap: wrap; }
        table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e4e7eb; }
        td.row-actions { display: flex; gap: 6px; }
        td.row-actions button { padding: 4px 8px; font-size: .8rem; }
        .badge { padding: 2px 8px; border-radius: 999px; font-size: .75rem; font-weight: 600; }
        .pending { background: #fef3c7; color: #92400e; }
        .processing { background: #dbeafe; color: #1e40af; }
        .paid { background: #d1fae5; color: #065f46; }
        .failed { background: #fee2e2; color: #991b1b; }
        .pager { display: flex; gap: 8px; align-items: center; margin-top: 12px; }
        #toast { position: fixed; bottom: 16px; right: 16px; background: #1f2933; color: #fff; padding: 10px 14px; border-radius: 6px; display: none; max-width: 320px; }
        .empty { text-align: center; color: #7b8794; padding: 20px; }
    </style>
</head>
<body>
<main>
    <h1>Payments API</h1>

    <section>
        <h2>Nova transação</h2>
        <form id="create-form">
            <label>Pagador <input name="payer_name" required></label>
            <label>Documento <input name="payer_document"></label>
            <label>Valor <input name="amount" type="number" step="0.01" min="0.01" required></label>
            <label>Método
                <select name="method">
                    <option value="pix">Pix</option>
                    <option value="boleto">Boleto</option>
                    <option value="credit_card">Cartão de crédito</option>
                    <option value="debit_card">Cartão de débito</option>
                </select>
            </label>
            <label>Descrição <input name="description"></label>
            <label>Referência externa <input name="external_reference"></label>
            <div class="actions"><button type="submit">Criar</button></div>
        </form>
    </section>

    <section>
        <h2>Transações</h2>
        <div class="filters">
            <label>Status
                <select id="filter-status">
                    <option value="">Todos</option>
                    <option value="pending">Pendente</option>
                    <option value="processing">Processando</option>
                    <option value="paid">Pago</option>
                    <option value="failed">Falhou</option>
                </select>
            </label>
            <label>Método
                <select id="filter-method">
                    <option value="">Todos</option>
                    <option value="pix">Pix</option>
                    <option value="boleto">Boleto</option>
                    <option value="credit_card">Cartão de crédito</option>
                    <option value="debit_card">Cartão de débito</option>
                </select>
            </label>
            <button class="secondary" id="refresh" type="button">Atualizar</button>
        </div>

        <table>
            <thead>
                <tr><th>#</th><th>Pagador</th><th>Valor</th><th>Método</th><th>Status</th><th>Criada em</th><th></th></tr>
            </thead>
            <tbody id="rows"></tbody>
        </table>

        <div class="pager">
            <button class="secondary" id="prev" type="button">Anterior</button>
            <span id="page-info"></span>
            <button class="secondary" id="next" type="button">Próxima</button>
        </div>
    </section>
</main>

<div id="toast"></div>

<script>
    const labels = {
        pending: 'Pendente', processing: 'Processando', paid: 'Pago', failed: 'Falhou',
        pix: 'Pix', boleto: 'Boleto', credit_card: 'Crédito', debit_card: 'Débito',
    };
    const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    const state = { page: 1, lastPage: 1 };
    let toastTimer;

    const $ = (selector) => document.querySelector(selector);

    async function api(path, options = {}) {
        const response = await fetch(`/api${path}`, {
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            ...options,
        });
        const body = response.status === 204 ? null : await response.json();

        if (!response.ok) {
            const detail = body?.errors ? Object.values(body.errors).flat().join(' ') : body?.message;
            throw new Error(detail || 'Erro inesperado.');
        }

        return body;
    }

    function notify(message) {
        const toast = $('#toast');
        toast.textContent = message;
        toast.style.display = 'block';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.style.display = 'none', 3500);
    }

    function row(t) {
        const pending = t.status === 'pending';
        const date = new Date(t.created_at).toLocaleString('pt-BR');

        return `
            <tr>
                <td>${t.id}</td>
                <td>${escapeHtml(t.payer_name)}</td>
                <td>${money.format(t.amount)}</td>
                <td>${labels[t.method]}</td>
                <td><span class="badge ${t.status}">${labels[t.status]}</span></td>
                <td>${date}</td>
                <td class="row-actions">
                    <button data-action="process" data-id="${t.id}" ${pending ? '' : 'disabled'}>Processar</button>
                    <button class="danger" data-action="delete" data-id="${t.id}" ${pending ? '' : 'disabled'}>Excluir</button>
                </td>
            </tr>`;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async function load() {
        const params = new URLSearchParams({ page: state.page });
        if ($('#filter-status').value) params.set('status', $('#filter-status').value);
        if ($('#filter-method').value) params.set('method', $('#filter-method').value);

        try {
            const { data, meta } = await api(`/transactions?${params}`);
            state.lastPage = meta.last_page;

            if (state.page > meta.last_page) {
                state.page = Math.max(meta.last_page, 1);
                return load();
            }

            $('#rows').innerHTML = data.length
                ? data.map(row).join('')
                : '<tr><td colspan="7" class="empty">Nenhuma transação encontrada.</td></tr>';
            $('#page-info').textContent = `Página ${meta.current_page} de ${meta.last_page} (${meta.total} no total)`;
            $('#prev').disabled = meta.current_page <= 1;
            $('#next').disabled = meta.current_page >= meta.last_page;
        } catch (error) {
            notify(error.message);
        }
    }

    $('#create-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.target;
        const payload = Object.fromEntries(
            [...new FormData(form)].filter(([, value]) => value !== '')
        );

        try {
            await api('/transactions', { method: 'POST', body: JSON.stringify(payload) });
            form.reset();
            state.page = 1;
            notify('Transação criada.');
            load();
        } catch (error) {
            notify(error.message);
        }
    });

    $('#rows').addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;

        const { action, id } = button.dataset;

        try {
            if (action === 'process') {
                await api(`/transactions/${id}/process`, { method: 'POST' });
                notify('Enviada para processamento.');
            } else if (confirm(`Excluir a transação #${id}?`)) {
                await api(`/transactions/${id}`, { method: 'DELETE' });
                notify('Transação excluída.');
            }
            load();
        } catch (error) {
            notify(error.message);
        }
    });

    ['#filter-status', '#filter-method'].forEach((selector) =>
        $(selector).addEventListener('change', () => { state.page = 1; load(); })
    );
    $('#refresh').addEventListener('click', load);
    $('#prev').addEventListener('click', () => { state.page--; load(); });
    $('#next').addEventListener('click', () => { state.page++; load(); });

    load();
    setInterval(load, 4000);
</script>
</body>
</html>
