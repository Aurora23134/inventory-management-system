document.querySelectorAll('.nav-toggle').forEach(button => {
  button.addEventListener('click', () => document.querySelector('.nav-links')?.classList.toggle('open'));
});

document.querySelectorAll('[data-confirm-target]').forEach(input => {
  const button = document.getElementById(input.dataset.confirmTarget);
  input.addEventListener('input', () => {
    button.disabled = input.value !== 'DELETE';
  });
});
