(function () {
    const zones = document.querySelectorAll('[data-docx-dropzone]');
    let validationRequest = 0;

    zones.forEach(zone => {
        const input = document.getElementById(zone.dataset.inputId || '');
        const filename = document.getElementById(zone.dataset.filenameTarget || '');
        const status = document.getElementById(zone.dataset.statusTarget || '');
        const markers = document.getElementById(zone.dataset.markersTarget || '');
        if (!input) return;

        const setStatus = (message, state) => {
            if (!status) return;
            status.textContent = message;
            status.dataset.state = state;
        };

        const acceptFile = file => {
            if (!file) return false;
            if (!file.name.toLowerCase().endsWith('.docx')) {
                input.value = '';
                setStatus('Berkas harus berformat DOCX.', 'error');
                if (markers) markers.replaceChildren();
                return false;
            }
            if (filename) filename.textContent = file.name;
            setStatus('DOCX dipilih. Penanda sistem akan diperiksa saat disimpan.', 'pending');
            return true;
        };

        const renderMarkers = (payload, state) => {
            if (!markers) return;
            markers.replaceChildren();
            const markerNames = [
                ...(Array.isArray(payload.markers) ? payload.markers : []),
                ...(Array.isArray(payload.missing) ? payload.missing : []),
            ];
            [...new Set(markerNames)].forEach(marker => {
                const tag = document.createElement('code');
                tag.textContent = marker;
                tag.style.cssText = 'padding:3px 7px;border:1px solid #DDE3EC;border-radius:4px;background:#F8FAFC;color:#0C7D9E;font-size:12px;';
                if (state === 'error' && payload.missing && payload.missing.includes(marker)) {
                    tag.style.borderColor = '#FDBA74';
                    tag.style.background = '#FFF7ED';
                    tag.style.color = '#9A3412';
                }
                markers.appendChild(tag);
            });
        };

        const validateFile = async file => {
            const endpoint = zone.dataset.validationUrl;
            const form = input.closest('form');
            if (!endpoint || !form) return;

            const requestId = ++validationRequest;
            const data = new FormData();
            data.append('template_file', file);
            const csrfInput = form.querySelector('input[name="_csrf_token"]');
            if (csrfInput) data.append('_csrf_token', csrfInput.value);
            ['review_scope', 'flow_choice'].forEach(name => {
                const field = form.querySelector(`[name="${name}"]`);
                if (field) data.append(name, field.value);
            });
            form.querySelectorAll('[name="workflow_steps[]"]').forEach(field => data.append('workflow_steps[]', field.value));
            form.querySelectorAll('[name="workflow_actions[]"]').forEach(field => data.append('workflow_actions[]', field.value));

            setStatus('Membaca isi DOCX dan memeriksa penanda...', 'pending');
            if (markers) markers.replaceChildren();

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    body: data,
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                const payload = await response.json();
                if (requestId !== validationRequest) return;
                setStatus(payload.success ? payload.message : (payload.error || 'Penanda DOCX tidak sesuai alur.'), payload.success ? 'success' : 'error');
                renderMarkers(payload, payload.success ? 'success' : 'error');
            } catch (error) {
                if (requestId !== validationRequest) return;
                setStatus('Penanda akan diperiksa saat disimpan; pemeriksaan langsung gagal.', 'error');
            }
        };

        input.addEventListener('change', () => {
            if (input.files && input.files[0] && acceptFile(input.files[0])) {
                validateFile(input.files[0]);
            }
        });

        const form = input.closest('form');
        if (form && zone.dataset.validationUrl) {
            form.addEventListener('change', event => {
                if (!event.target.matches('[name="review_scope"], [name="flow_choice"], [name="workflow_steps[]"], [name="workflow_actions[]"]')) return;
                if (input.files && input.files[0]) validateFile(input.files[0]);
            });
        }

        zone.addEventListener('click', event => {
            if (event.target instanceof Element && event.target.closest('button, a, input, label')) return;
            input.click();
        });

        zone.addEventListener('keydown', event => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            input.click();
        });

        zone.addEventListener('dragenter', event => {
            event.preventDefault();
            zone.classList.add('is-drag-over');
        });

        zone.addEventListener('dragover', event => {
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
            zone.classList.add('is-drag-over');
        });

        zone.addEventListener('dragleave', event => {
            if (event.relatedTarget && zone.contains(event.relatedTarget)) return;
            zone.classList.remove('is-drag-over');
        });

        zone.addEventListener('drop', event => {
            event.preventDefault();
            zone.classList.remove('is-drag-over');
            const file = event.dataTransfer && event.dataTransfer.files
                ? event.dataTransfer.files[0]
                : null;
            if (!acceptFile(file)) return;

            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
})();
