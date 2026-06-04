(function () {
    'use strict';

    const notice = document.getElementById('processing-notice');
    if (!notice) {
        return;
    }

    window.setTimeout(function () {
        window.location.reload();
    }, 5000);
})();
