import { usePage } from '@inertiajs/vue3';

export function formatDate(date) {
    if (!date) return '';

    const page = usePage();
    const format = page.props.settings?.date_format || 'MM/DD/YYYY';

    const d = new Date(date);
    if (isNaN(d.getTime())) return date;

    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();

    if (format === 'DD/MM/YYYY') {
        return `${day}/${month}/${year}`;
    }

    return `${month}/${day}/${year}`;
}
