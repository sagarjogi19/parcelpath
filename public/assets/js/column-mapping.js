(function () {
    'use strict';

    const config = window.bulkUploadMapping || {};
    const form = document.getElementById('mapping-form');
    const previewBtn = document.getElementById('preview-mapping-btn');
    const previewSection = document.getElementById('preview-section');
    const previewContent = document.getElementById('preview-content');
    const previewLoading = document.getElementById('preview-loading');
    const profileSelect = document.getElementById('profile-select');
    const saveProfileCheckbox = document.getElementById('save_profile');
    const profileNameGroup = document.getElementById('profile-name-group');
    const profileDefaultGroup = document.getElementById('profile-default-group');

    if (!form) {
        return;
    }

    function getMappingPayload() {
        const mapping = {};
        document.querySelectorAll('.mapping-select').forEach(function (select) {
            const field = select.dataset.field;
            mapping[field] = select.value;
        });
        return mapping;
    }

    function applyProfile(mapping) {
        Object.keys(mapping).forEach(function (field) {
            const select = document.getElementById('mapping_' + field);
            if (select) {
                select.value = mapping[field] || '';
            }
        });
    }

    if (profileSelect) {
        profileSelect.addEventListener('change', function () {
            const option = profileSelect.selectedOptions[0];
            if (!option || !option.dataset.mapping) {
                return;
            }
            try {
                const mapping = JSON.parse(option.dataset.mapping);
                applyProfile(mapping);
            } catch (e) {
                console.error('Invalid profile mapping JSON', e);
            }
        });
    }

    if (saveProfileCheckbox) {
        saveProfileCheckbox.addEventListener('change', function () {
            const show = saveProfileCheckbox.checked;
            profileNameGroup.style.display = show ? 'block' : 'none';
            profileDefaultGroup.style.display = show ? 'block' : 'none';
        });
    }

    if (previewBtn) {
        previewBtn.addEventListener('click', function () {
            previewSection.style.display = 'block';
            previewLoading.style.display = 'block';
            previewContent.innerHTML = '';

            fetch(config.previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                body: JSON.stringify({ mapping: getMappingPayload() }),
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Preview request failed');
                    }
                    return response.json();
                })
                .then(function (data) {
                    previewLoading.style.display = 'none';
                    previewContent.innerHTML = buildPreviewTable(data.preview || []);
                })
                .catch(function () {
                    previewLoading.style.display = 'none';
                    previewContent.innerHTML = '<p class="text-muted">Unable to load preview. Check required mappings.</p>';
                });
        });
    }

    function buildPreviewTable(rows) {
        if (!rows.length) {
            return '<p class="text-muted">No preview rows available.</p>';
        }

        const fields = Object.keys(rows[0].parsed || {});
        let html = '<table class="data-table"><thead><tr><th>Row</th>';

        fields.forEach(function (field) {
            html += '<th>' + escapeHtml(field) + '</th>';
        });
        html += '</tr></thead><tbody>';

        rows.forEach(function (row) {
            html += '<tr><td>' + row.row_number + '</td>';
            fields.forEach(function (field) {
                const value = row.parsed[field];
                html += '<td>' + escapeHtml(value === null || value === undefined ? '' : String(value)) + '</td>';
            });
            html += '</tr>';
        });

        html += '</tbody></table>';
        return html;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
})();
