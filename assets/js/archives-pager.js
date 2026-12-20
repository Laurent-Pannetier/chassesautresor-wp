/**
 * Archives pager: the classic cockpit pager reloads the table page.
 */
document.addEventListener('pager:change', (event) => {
  const pager = event.target;
  if (!pager || !pager.classList || !pager.classList.contains('archives-pager')) {
    return;
  }

  const page = parseInt((event.detail && event.detail.page) || '1', 10);
  try {
    const url = new URL(window.location.href);
    if (page > 1) {
      url.searchParams.set('archives_page', String(page));
    } else {
      url.searchParams.delete('archives_page');
    }
    document.dispatchEvent(
      new CustomEvent('archives-pager:navigate', { detail: { url: url.toString() } })
    );
    window.location.assign(url.toString());
  } catch (error) {
    return;
  }
});
