/**
 * /admin/termine: shows an uploaded Fahrzeugschein (image or PDF) in a modal
 * <dialog> instead of downloading it. Buttons carry data-registration-* attributes.
 */
const dialog = document.querySelector<HTMLDialogElement>('#registration-viewer');

if (dialog) {
    const body = dialog.querySelector<HTMLElement>('[data-viewer-body]')!;
    const title = dialog.querySelector<HTMLElement>('.admin-viewer__title')!;
    const download = dialog.querySelector<HTMLAnchorElement>('[data-viewer-download]')!;
    const openTab = dialog.querySelector<HTMLAnchorElement>('[data-viewer-open]')!;
    let opener: HTMLElement | null = null;

    function show(button: HTMLElement): void {
        const { registrationView: url = '', registrationKind: kind, registrationTitle: label = 'Fahrzeugschein', registrationDownload: downloadUrl = url } =
            button.dataset;

        title.textContent = label;
        download.href = downloadUrl;
        openTab.href = url;

        const media = kind === 'pdf' ? document.createElement('iframe') : document.createElement('img');
        media.className = kind === 'pdf' ? 'admin-viewer__pdf' : 'admin-viewer__image';
        media.src = url;
        if (media instanceof HTMLImageElement) {
            media.alt = label;
            media.addEventListener('error', () => {
                body.textContent = 'Die Datei kann nicht angezeigt werden. Bitte laden Sie sie herunter.';
            });
        } else {
            media.title = label;
        }
        body.replaceChildren(media);

        opener = button;
        dialog!.showModal();
    }

    document.addEventListener('click', (event) => {
        const button = (event.target as HTMLElement).closest<HTMLElement>('[data-registration-view]');
        if (button) {
            show(button);
        }
    });

    dialog.querySelector('[data-viewer-close]')?.addEventListener('click', () => dialog.close());

    // Click on the backdrop (outside the box) closes the dialog.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener('close', () => {
        body.replaceChildren(); // stop loading / free the PDF viewer
        opener?.focus();
    });
}
