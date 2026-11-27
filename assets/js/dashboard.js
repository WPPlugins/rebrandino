/* ReBrandino dashboard heading. Text is assigned without interpreting HTML. */
(function () {
    'use strict';
    function rebrandinoApplyHeading() {
        var heading = document.querySelector('.index-php #wpbody-content .wrap h1');
        var config = window.rebrandino_dashboard;
        if (!heading || !config) { return; }
        heading.textContent = config.heading;
        if (config.icon) {
            var icon = document.createElement('img');
            icon.src = config.icon;
            icon.alt = '';
            icon.className = 'rebrandino-dashboard-icon';
            heading.prepend(icon);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', rebrandinoApplyHeading);
    } else { rebrandinoApplyHeading(); }
}());
