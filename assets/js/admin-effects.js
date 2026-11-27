/* ReBrandino sidebar shortcut. Configuration is supplied through the enqueue API. */
(function () {
    'use strict';
    function rebrandinoApplySidebar() {
        var link = document.querySelector('#toplevel_page_rebrandino-brand-link > a');
        var config = window.rebrandino_sidebar;
        if (link && config && config.url) { link.href = config.url; }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', rebrandinoApplySidebar);
    } else { rebrandinoApplySidebar(); }
}());
