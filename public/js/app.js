(function () {
  var form = document.getElementById('domain-form');
  if (!form) { return; }
  var input = document.getElementById('domain');
  var message = document.getElementById('message');
  var box = document.getElementById('message-box');
  var title = document.getElementById('message-title');
  var progress = document.getElementById('progress');
  var button = form.querySelector('input[type="submit"]');

  function isValidDomain(value) {
    var domain = value.trim().replace(/\.$/, '');
    return domain.length <= 253 && !/\.(local|localhost|internal|test|invalid|arpa)$/i.test(domain) &&
      /^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+([a-z]{2,63}|xn--[a-z0-9-]{2,59})$/i.test(domain);
  }

  function showMessage(heading, text, kind) {
    title.textContent = heading;
    message.textContent = text;
    box.className = 'alert ' + kind;
    if (progress) { progress.className = kind === 'busy' ? 'card' : 'card hidden'; }
  }

  function runScan(domain) {
    var controller = new AbortController();
    var timer = setTimeout(function () { controller.abort(); }, 60000);
    button.disabled = true;
    input.readOnly = true;
    showMessage('Scanning ' + domain.trim(), 'This can take a few seconds.', 'busy');
    fetch('api/lookup.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ domain: domain }),
      signal: controller.signal
    }).then(function (response) {
      return response.json().then(function (data) {
        if (!data.error) {
          window.location.assign(data.redirect);
          return;
        }
        var headings = { 404: 'Domain not found', 422: 'Check the domain name', 502: 'DNS lookup failed' };
        showMessage(headings[response.status] || 'Scan failed', data.error, 'error');
        button.disabled = false;
      input.readOnly = false;
      });
    }).catch(function (error) {
      if (error.name === 'AbortError') {
        showMessage('The scan timed out', 'Check your connection, then select Scan domain to try again.', 'error');
      } else {
        showMessage('Scan failed', 'The server could not be reached or sent an unreadable reply. Try again.', 'error');
      }
      button.disabled = false;
      input.readOnly = false;
    }).finally(function () { clearTimeout(timer); });
  }

  // Announce status changes to screen readers (XHTML 1.0 has no attribute for this).
  box.setAttribute('role', 'status');
  // Re-enable the button when the browser restores this page with Back.
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) { return; }
    button.disabled = false;
      input.readOnly = false;
    box.className = 'hidden';
    if (progress) { progress.className = 'card hidden'; }
  });

  form.addEventListener('submit', function (event) {
    if (!isValidDomain(input.value)) {
      event.preventDefault();
      showMessage('Check the domain name', 'Enter a domain such as example.com, without http:// or a path.', 'error');
    } else {
      event.preventDefault();
      runScan(input.value);
    }
  });
}());
