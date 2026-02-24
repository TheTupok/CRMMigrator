class ExportUIController {
    constructor(domain) {
        this.domain = domain;
        this.baseUrl = '/export';
    }

    async list() {
        const response = await fetch(`${this.baseUrl}/list?domain=${encodeURIComponent(this.domain)}`);
        return response.json();
    }

    async active() {
        const response = await fetch(`${this.baseUrl}/active?domain=${encodeURIComponent(this.domain)}`);
        return response.json();
    }

    async create() {
        const response = await fetch(`${this.baseUrl}/create?domain=${encodeURIComponent(this.domain)}`, {
            method: 'POST'
        });
        return response.json();
    }

    async remove(id) {
        const response = await fetch(`${this.baseUrl}/${id}/remove`, {
            method: 'POST'
        });
        return response.json();
    }

    async addDomain(id, domain) {
        const response = await fetch(`${this.baseUrl}/${id}/add-domain`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                domain: domain
            })
        });
        return response.json();
    }

    async removeDomain(id, domain) {
        const response = await fetch(`${this.baseUrl}/${id}/remove-domain`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                domain: domain
            })
        });
        return response.json();
    }
}
