// Sends the form on contact.html to send-request.php and shows the result on the page.
(function () {
    var form = document.getElementById('request-form');
    var status = document.getElementById('request-status');
    if (!form || !status) return;
    var button = form.querySelector('button[type="submit"]');
    var messages = {
        sent: 'Thank you. We have received your request and will reply within one business day.',
        invalid: 'Please check the form. Full name, organisation, phone and details are required, and the email address must be valid if you give one.',
        failed: 'Your request was not sent. Please call or WhatsApp +255 715 757272, or email info@exolute.co.tz.'
    };

    function show(result) {
        if (!messages[result]) result = 'failed';
        status.textContent = messages[result];
        status.className = 'ex-form-status ' + (result === 'sent' ? 'is-ok' : 'is-error');
        status.hidden = false;
    }

    // Result passed back in the address when the form was sent without JavaScript
    var earlier = /[?&]result=(sent|invalid|failed)\b/.exec(location.search);
    if (earlier) show(earlier[1]);

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        status.hidden = true;
        fetch(form.getAttribute('action'), {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: new FormData(form)
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                show(data.result);
                if (data.result === 'sent') form.reset(); // keep what was typed if it was not sent
            })
            .catch(function () { show('failed'); })
            .then(function () { button.disabled = false; });
    });
})();
