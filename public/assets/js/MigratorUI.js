class MigratorUI {

    LANG = {
        status: {
            new: 'Создано',
            exporting: 'В процессе',
            completed: 'Завершено',
            failed: 'Ошибка'
        },
        entity: {
            lead: 'Лиды',
            deal: 'Сделки',
            contact: 'Контакты',
            company: 'Компании',
            timeline_deal: 'Таймлайн сделок',
            timeline_lead: 'Таймлайн лидов',
            timeline_contact: 'Таймлайн контактов',
            timeline_company: 'Таймлайн компаний',
        }
    };

    constructor(domain) {
        this.domain = domain;
        this.exportController = new ExportUIController(domain);
        this.importController = new ImportUIController(domain);

        this.toast = new ToastManager();

        this.createBtn = document.querySelector('#createExportBtn');
        this.startImportBtn = document.querySelector('#startImportBtn');
        this.statusBlock = document.querySelector('#exportStatus');
        this.refreshInterval = null;

        this.exportTable = document.querySelector('#exportTable');
        this.tableRendererExport = new TableRenderer(
            this.exportTable,
            [
                {key: 'migration_key', label: 'Ключ миграции'},
                {key: 'status', label: 'Статус'},
                {key: 'progress', label: 'Прогресс'},
                {key: 'domains', label: 'Разрешённые домены'},
                {key: 'created_at', label: 'Начало'},
                {key: 'finished_at', label: 'Окончание'},
                {key: 'actions', label: 'Действия'}
            ],
            (row) => this.renderExportRow(row)
        );

        this.importTable = document.querySelector('#importTable');
        this.tableRendererImport = new TableRenderer(
            this.importTable,
            [
                {key: 'migration_id', label: 'ID миграции'},
                {key: 'target_domain', label: 'Домен'},
                {key: 'status', label: 'Статус'},
                {key: 'progress', label: 'Прогресс'},
                {key: 'created_at', label: 'Начало'},
                {key: 'finished_at', label: 'Окончание'},
                {key: 'actions', label: 'Действия'}
            ],
            (row) => this.renderImportRow(row)
        );
    }

    init() {
        this.bindEvents();

        this.loadExportList();
        this.loadImportList();

        this.checkActiveStatus();
    }

    bindEvents() {
        this.createBtn.addEventListener('click', () => this.handleCreate());

        this.startImportBtn.addEventListener('click', () => this.handleStartImport());

        this.exportTable.addEventListener('click', (e) => {
            const removeBtn = e.target.closest('.domain-remove');
            const addBtn = e.target.closest('.domain-add-btn');
            const delBtn = e.target.closest('.migration-delete-btn');

            if (removeBtn) {
                this.handleRemoveDomainMigration(removeBtn.dataset.id, removeBtn.dataset.domain);
            }

            if (addBtn) {
                this.handleAddDomainMigration(addBtn.dataset.id);
            }

            if (delBtn) {
                this.handleDeleteMigration(delBtn.dataset.id);
            }
        });

        this.importTable.addEventListener('click', (e) => {
            const delBtn = e.target.closest('.import-delete-btn');

            if (delBtn) {
                this.handleDeleteImport(delBtn.dataset.id);
            }
        });

        document.querySelector('.tabs').addEventListener('click', (e) => {
            const tab = e.target.closest('.tab');
            if (!tab) return;

            const target = tab.dataset.tab;

            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
            document.getElementById(target).classList.remove('hidden');
        });
    }


    async handleAddDomainMigration(id) {
        const domain = prompt('Введите домен:');
        if (!domain) return;

        const result = await this.exportController.addDomain(id, domain);
        this.toast.show('Домен успешно добавлен');

        this.loadExportList();
    }

    async handleRemoveDomainMigration(id, domain) {
        const result = await this.exportController.removeDomain(id, domain);
        this.toast.show(`Домен ${domain} успешно удален`);

        this.loadExportList();
    }

    async handleDeleteMigration(id) {
        if (!confirm('Удалить миграцию?')) return;

        const result = await this.exportController.remove(id);
        this.toast.show('Миграция удалена');

        this.loadExportList();
    }

    async handleDeleteImport(id) {
        if (!confirm('Удалить импорт?')) return;

        const result = await this.importController.remove(id);
        this.toast.show('Импорт удален');

        this.loadImportList();
    }

    async handleCreate() {
        this.createBtn.disabled = true;

        const result = await this.exportController.create();

        this.toast.show('Запуск экспорт миграции');
        this.loadExportList();
        this.checkActiveStatus();
    }

    async loadExportList() {
        const data = await this.exportController.list();
        this.tableRendererExport.render(data.items);
    }

    async loadImportList() {
        const data = await this.importController.list();
        this.tableRendererImport.render(data.items);
    }

    async checkActiveStatus() {
        const data = await this.exportController.active();

        if (data.active) {
            this.statusBlock.textContent = 'Выполняется экспорт';
            this.statusBlock.style.display = 'block';

            this.createBtn.disabled = true;
            this.startAutoRefresh();
        } else {
            this.statusBlock.style.display = 'none';

            this.createBtn.disabled = false;
            this.stopAutoRefresh();
        }
    }

    async handleStartImport() {
        const key = document.querySelector('#migrationKey').value.trim();

        if (!key) {
            this.toast.show('Введите ключ миграции', 'error');
            return;
        }

        try {
            const result = await this.importController.startImport(key);
            this.toast.show(result.message || 'Импорт запущен', 'success');
        } catch (e) {
            this.toast.show(e.message, 'error');
        }
    }

    renderExportRow(row) {
        const domains = JSON.parse(row.target_domains || '[]');

        const domainsTags = domains.map(domain => `
            <span class="domain-tag">
                ${domain}
                <span class="domain-remove" data-id="${row.id}" data-domain="${domain}">×</span>
            </span>
        `).join('');

        const progress = row.total_entities > 0
            ? Math.round((row.exported_entities / row.total_entities) * 100)
            : 0
        ;

        const progressContainer =  `
            <div class="progress-cell">
                <div class="progress-entity">${this.LANG.entity[row.current_entity] ?? ''}</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width:${progress}%"></div>
                </div>
                <div class="progress-numbers">${row.exported_entities} / ${row.total_entities}</div>
            </div>
        `;

        return `
        <tr>
            <td>${row.migration_key}</td>
            <td>${this.LANG.status[row.status] ?? row.status}</td>
            <td>${progressContainer}</td>
            <td>${domainsTags}</td>
            <td>${row.created_at}</td>
            <td>${row.finished_at ?? '-'}</td>
            <td>
                <button class="domain-add-btn" data-id="${row.id}">Добавить домен</button>
                <button class="migration-delete-btn" data-id="${row.id}">Удалить</button>
            </td>
        </tr>
    `;
    }

    renderImportRow(row) {
        const progress = row.total_entities > 0
            ? Math.round((row.exported_entities / row.total_entities) * 100)
            : 0
        ;

        const progressContainer =  `
            <div class="progress-cell">
                <div class="progress-entity">${this.LANG.entity[row.current_entity] ?? ''}</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width:${progress}%"></div>
                </div>
                <div class="progress-numbers">${row.exported_entities} / ${row.total_entities}</div>
            </div>
        `;

        return `
        <tr>
            <td>${row.migration_id}</td>
            <td>${row.target_domain}</td>
            <td>${this.LANG.status[row.status] ?? row.status}</td>
            <td>${progressContainer}</td>
            <td>${row.created_at}</td>
            <td>${row.finished_at ?? '-'}</td>
            <td>
                <button class="import-delete-btn" data-id="${row.id}">Удалить</button>
            </td>
        </tr>
    `;
    }

    startAutoRefresh() {
        if (this.refreshInterval) {
            return;
        }

        this.refreshInterval = setInterval(() => {
            this.loadExportList();
            this.checkActiveStatus();
        }, 3000);
    }

    stopAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }
}