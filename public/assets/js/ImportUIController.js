class ImportUIController {
    constructor(domain) {
        this.domain = domain;
        this.baseUrl = '/import';
    }

    async list() {
        const response = await fetch(`${this.baseUrl}/list?domain=${encodeURIComponent(this.domain)}`);
        return response.json();
    }

    async active() {
        const response = await fetch(`${this.baseUrl}/active?domain=${encodeURIComponent(this.domain)}`);
        return response.json();
    }

    async remove(id) {
        const response = await fetch(`${this.baseUrl}/${id}/remove`, {
            method: 'POST'
        });
        return response.json();
    }
    async startImport(migrationKey) {
        const response = await fetch(`${this.baseUrl}/start`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                migration_key: migrationKey,
                domain: encodeURIComponent(this.domain)
            })
        });

        if (!response.ok) {
            const error = await response.json().catch(() => ({ message: 'Неизвестная ошибка' }));
            throw new Error(error.message || 'Ошибка запуска импорта');
        }

        return response.json();
    }
}
