(function () {
    'use strict';

    const form = document.getElementById('bulk-upload-form');
    if (!form) {
        return;
    }

    const fileInput = document.getElementById('file');
    const submitBtn = document.getElementById('upload-submit');
    const maxBytes = 5 * 1024 * 1024;
    const allowedExtensions = ['csv', 'xlsx'];

    form.addEventListener('submit', function (event) {
        const file = fileInput.files[0];

        if (!file) {
            return;
        }

        const extension = file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(extension)) {
            event.preventDefault();
            alert('Only .csv and .xlsx files are supported.');
            return;
        }

        if (file.size > maxBytes) {
            event.preventDefault();
            alert('File size must not exceed 5 MB.');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Uploading…';
    });
})();
