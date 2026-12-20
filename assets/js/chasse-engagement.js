(function () {
  document.addEventListener('submit', (e) => {
    const form = e.target.closest('.cta-chasse-form');
    if (!form) return;
    e.preventDefault();
    const data = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      redirect: 'follow'
    })
      .then((res) => {
        if (res.url) {
          window.location.assign(res.url);
          return;
        }
        if (res.ok) {
          window.location.reload();
        }
      })
      .catch(() => {
        HTMLFormElement.prototype.submit.call(form);
      });
  });
})();
