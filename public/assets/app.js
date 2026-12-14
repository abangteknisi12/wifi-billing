(function () {
    'use strict';

    const onReady = (callback) => {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback);
        } else {
            callback();
        }
    };

    const rupiah = (value) => {
        const number = Number(value || 0);
        return 'Rp ' + number.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    };

    onReady(() => {
        // Navigasi mobile situs publik.
        const siteNav = document.querySelector('[data-site-nav]');
        const navToggle = document.querySelector('[data-nav-toggle]');

        if (siteNav && navToggle) {
            navToggle.addEventListener('click', () => {
                siteNav.classList.toggle('is-open');
                navToggle.setAttribute('aria-expanded', siteNav.classList.contains('is-open') ? 'true' : 'false');
            });

            siteNav.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => siteNav.classList.remove('is-open'));
            });
        }

        // Sidebar aplikasi.
        const sidebar = document.querySelector('[data-sidebar]');
        const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');
        const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

        const closeSidebar = () => {
            if (!sidebar) return;
            sidebar.classList.remove('is-open');
            sidebarOverlay?.classList.remove('is-open');
            sidebarToggle?.setAttribute('aria-expanded', 'false');
        };

        if (sidebar && sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                const open = !sidebar.classList.contains('is-open');
                sidebar.classList.toggle('is-open', open);
                sidebarOverlay?.classList.toggle('is-open', open);
                sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        sidebarOverlay?.addEventListener('click', closeSidebar);

        // Tutup flash message.
        document.querySelectorAll('[data-dismiss]').forEach((button) => {
            button.addEventListener('click', () => {
                const alert = button.closest('.alert');
                alert?.remove();
            });
        });

        // Konfirmasi aksi berbahaya.
        document.querySelectorAll('[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.getAttribute('data-confirm') || 'Lanjutkan aksi ini?')) {
                    event.preventDefault();
                }
            });
        });

        // Tombol cetak.
        document.querySelectorAll('[data-print]').forEach((button) => {
            button.addEventListener('click', () => window.print());
        });

        // Salin teks (nomor rekening/nominal).
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                const value = button.getAttribute('data-copy') || '';
                const original = button.textContent;

                try {
                    await navigator.clipboard.writeText(value);
                    button.textContent = 'Tersalin';
                } catch {
                    const input = document.createElement('textarea');
                    input.value = value;
                    input.style.position = 'fixed';
                    input.style.opacity = '0';
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    input.remove();
                    button.textContent = 'Tersalin';
                }

                window.setTimeout(() => {
                    button.textContent = original;
                }, 1500);
            });
        });

        // Ringkasan paket pada halaman pendaftaran.
        const packageInputs = document.querySelectorAll('[data-package-input]');
        if (packageInputs.length > 0) {
            const updateSummary = () => {
                const selected = document.querySelector('[data-package-input]:checked');
                if (!selected) return;

                const price = Number(selected.getAttribute('data-price') || 0);
                const installation = Number(selected.getAttribute('data-installation') || 0);
                const name = selected.getAttribute('data-name') || '-';
                const speed = selected.getAttribute('data-speed') || '0';

                const nameTarget = document.querySelector('[data-summary-package]');
                const speedTarget = document.querySelector('[data-summary-speed]');
                const monthlyTarget = document.querySelector('[data-summary-monthly]');
                const installationTarget = document.querySelector('[data-summary-installation]');
                const totalTarget = document.querySelector('[data-summary-total]');

                if (nameTarget) nameTarget.textContent = name;
                if (speedTarget) speedTarget.textContent = speed + ' Mbps';
                if (monthlyTarget) monthlyTarget.textContent = rupiah(price);
                if (installationTarget) installationTarget.textContent = rupiah(installation);
                if (totalTarget) totalTarget.textContent = rupiah(price + installation);
            };

            packageInputs.forEach((input) => input.addEventListener('change', updateSummary));
            updateSummary();
        }

        // Nama file yang dipilih.
        document.querySelectorAll('[data-file-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const label = document.querySelector('[data-file-label]');
                if (!label) return;
                const file = input.files && input.files[0];
                label.textContent = file ? file.name + ' (' + Math.ceil(file.size / 1024) + ' KB)' : 'Belum ada berkas dipilih';
            });
        });

        // Tombol lihat password.
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const target = document.getElementById(button.getAttribute('data-toggle-password') || '');
                if (!target) return;
                const show = target.type === 'password';
                target.type = show ? 'text' : 'password';
                button.textContent = show ? 'Sembunyikan' : 'Lihat';
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Lihat password');
            });
        });

        // Auto-submit filter saat berubah.
        document.querySelectorAll('[data-auto-submit]').forEach((field) => {
            field.addEventListener('change', () => field.form?.submit());
        });

        // Pratinjau kartu paket pada formulir admin.
        const preview = document.querySelector('[data-package-preview]');
        if (preview) {
            const bind = (inputId, targetName, fallback, format) => {
                const input = document.getElementById(inputId);
                const target = preview.querySelector('[data-preview="' + targetName + '"]');
                if (!input || !target) return;

                const sync = () => {
                    target.textContent = format ? format(input.value) : (input.value || fallback);
                };

                input.addEventListener('input', sync);
                sync();
            };

            bind('name', 'name', 'Nama Paket');
            bind('speed_mbps', 'speed', '20');
            bind('description', 'description', 'Deskripsi paket akan tampil di sini.');
            bind('price', 'price', '0', (value) => rupiah(value));
        }
    });
})();
