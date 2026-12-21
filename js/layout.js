// Shared layout: loads partials/header.html and partials/footer.html into
// <div id="site-header"> and <div id="site-footer"> on every page.
// Edit the header or footer in the partials folder only.
// Note: browsers block this when a page is opened straight from disk (file://);
// view the site through a web server (Laragon, or the live host).
(function () {
    var page = location.pathname.split('/').pop() || 'index.html';

    function load(slotId, url, done) {
        var slot = document.getElementById(slotId);
        if (!slot) return;
        fetch(url, { cache: 'no-cache' })
            .then(function (r) {
                if (!r.ok) throw new Error(url + ' returned ' + r.status);
                return r.text();
            })
            .then(function (html) {
                slot.outerHTML = html;
                if (done) done();
            })
            .catch(function (err) {
                console.error('Could not load ' + url + ':', err);
            });
    }

    load('site-header', 'partials/header.html', function () {
        document.querySelectorAll('.ve-nav a, .ve-mobile-menu a').forEach(function (a) {
            if (a.getAttribute('href') === page) {
                a.setAttribute('aria-current', 'page');
                if (a.closest('.ve-nav')) a.classList.add('active');
            }
        });
    });

    load('site-footer', 'partials/footer.html', function () {
        document.querySelectorAll('[data-year]').forEach(function (el) {
            el.textContent = new Date().getFullYear();
        });
    });
})();
