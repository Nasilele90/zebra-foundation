/**
 * Footer newsletter form handler — shared across all public pages.
 * Submits the email to subscribe.php via fetch and shows an inline
 * success/error message below the form (footer is dark navy, so the
 * message colors are light teal / soft red).
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.newsletter-form').forEach(function (form) {
        var msg = document.createElement('p');
        msg.className = 'newsletter-msg';
        msg.style.cssText = 'margin:10px 0 0;font-size:0.85rem;line-height:1.4;display:none;';
        form.insertAdjacentElement('afterend', msg);

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var emailInput = form.querySelector('input[type="email"]');
            var button = form.querySelector('button[type="submit"]');
            var data = new FormData();
            data.append('email', emailInput.value.trim());

            button.disabled = true;
            button.style.opacity = '0.6';

            fetch('subscribe.php', { method: 'POST', body: data })
                .then(function (res) { return res.json(); })
                .then(function (res) {
                    msg.textContent = res.message;
                    msg.style.color = res.ok ? '#8FE0AB' : '#FFB4A9';
                    msg.style.display = 'block';
                    if (res.ok) form.reset();
                })
                .catch(function () {
                    msg.textContent = 'Something went wrong. Please try again later.';
                    msg.style.color = '#FFB4A9';
                    msg.style.display = 'block';
                })
                .finally(function () {
                    button.disabled = false;
                    button.style.opacity = '';
                });
        });
    });
});
