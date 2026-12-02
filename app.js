document.addEventListener('DOMContentLoaded', () => {
    // Konfirmasi sebelum menjalankan aksi tertentu.
    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            const message = element.dataset.confirm || 'Yakin ingin melanjutkan?';

            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Pencarian sederhana pada tabel.
    document.querySelectorAll('[data-search]').forEach((input) => {
        input.addEventListener('input', () => {
            const target = document.querySelector(input.dataset.search);

            if (!target) {
                return;
            }

            const query = input.value.toLowerCase();

            target.querySelectorAll('tbody tr').forEach((row) => {
                row.style.display = row.innerText.toLowerCase().includes(query)
                    ? ''
                    : 'none';
            });
        });
    });

    // Validasi formulir sebelum dikirim.
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    });
});
