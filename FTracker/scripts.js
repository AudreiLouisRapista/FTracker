document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.querySelector('.sidebar');
  const toggler = document.querySelector('.navbar-toggler');

  if (toggler) {
    toggler.addEventListener('click', function () {
      sidebar.classList.toggle('show');
    });
  }

  // Close sidebar on outside click (mobile only)
  document.addEventListener('click', function (e) {
    if (
      window.innerWidth <= 768 &&
      !sidebar.contains(e.target) &&
      !toggler.contains(e.target)
    ) {
      sidebar.classList.remove('show');
    }
  });
});

function confirmLogout() {
  return confirm('Are you sure you want to log out?');
}
