/** Descarga una lista que Excel abre directo, con acentos. */
export const downloadCsv = (name: string, rows: (string | number | null)[][]): void => {
    const cell = (value: string | number | null) => {
        const text = String(value ?? '');

        // Los nombres los escribe el público: con un apóstrofo, Excel no los ejecuta como fórmula.
        return `"${(/^[=+\-@\t\r]/.test(text) ? `'${text}` : text).replaceAll('"', '""')}"`;
    };
    const url = URL.createObjectURL(new Blob([`\uFEFF${rows.map((row) => row.map(cell).join(',')).join('\r\n')}`], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `${name.replace(/[\\/:*?"<>|]+/g, ' ').trim()}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
};
