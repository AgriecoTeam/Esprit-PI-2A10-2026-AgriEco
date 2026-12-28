try {
  if (localStorage.getItem('bo-collapsed') === '1') {
    var app = document.getElementById('app');
    if (app) app.classList.add('collapsed');
  }
} catch (e) {}
