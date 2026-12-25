async function downloadReport(link) {
    try {
        const response = await fetch(link.href);
        if (!response.ok || !response.headers.get('content-type')?.startsWith('text/csv')) {
            throw new Error('Unexpected report response');
        }

        const download = document.createElement('a');
        download.href = URL.createObjectURL(await response.blob());
        const disposition = response.headers.get('content-disposition') || '';
        download.download = disposition.match(/filename="?([^";]+)/i)?.[1] || 'kanivu-report.csv';
        download.click();
        setTimeout(() => URL.revokeObjectURL(download.href), 1000);
    } catch {
        window.alert('Could not download the report. Please refresh the page and try again.');
    } finally {
        clearLoading(link);
    }
}

function clearLoading(control) {
    control.removeAttribute('aria-busy');
    control.removeAttribute('aria-disabled');
}

function startLoading(control, event) {
    if (control.getAttribute('aria-busy') === 'true') {
        event.preventDefault();
        return false;
    }

    control.setAttribute('aria-busy', 'true');
    control.setAttribute('aria-disabled', 'true');
    return true;
}

export default function loadingActions() {
    if (document.readyState !== 'complete') {
        document.documentElement.classList.add('page-loading');
        window.addEventListener('load', () => document.documentElement.classList.remove('page-loading'), { once: true });
    }

    document.addEventListener('submit', event => {
        if (event.defaultPrevented || event.target.method === 'dialog' || event.target.target === '_blank') return;

        if (event.target.querySelector('button[aria-busy="true"]')) {
            event.preventDefault();
            return;
        }

        const button = event.submitter || event.target.querySelector('button[type="submit"]');
        if (button) startLoading(button, event);
    });

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.origin !== location.origin) return;
        if (link.hasAttribute('download')) return;
        if (link.href.includes('#') && link.pathname === location.pathname && link.search === location.search) return;

        if (startLoading(link, event) && link.hasAttribute('data-csv')) {
            event.preventDefault();
            downloadReport(link);
        }
    });

    const reset = () => document.querySelectorAll(':is(button, a:not([data-csv]))[aria-busy="true"]').forEach(clearLoading);
    window.addEventListener('pageshow', event => {
        if (event.persisted) reset();
    });
    window.navigation?.addEventListener('navigateerror', reset);
}
