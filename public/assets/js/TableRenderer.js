class TableRenderer {
    constructor(container, columns, rowRenderer) {
        this.container = container;
        this.columns = columns;
        this.rowRenderer = rowRenderer;
    }

    render(list) {
        this.container.innerHTML = `
            <table class="styled-table">
                <thead>
                    <tr>
                        ${this.columns.map(col => `<th>${col.label}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    ${list.map(row => this.rowRenderer(row)).join('')}
                </tbody>
            </table>
        `;
    }
}
