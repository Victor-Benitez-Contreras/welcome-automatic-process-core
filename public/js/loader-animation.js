const loaderModal = document.getElementById('loader-container');
function hideLoader() {
    if (loaderModal) {
        loaderModal.classList.add('fade-out');
        loaderModal.addEventListener('transitionend', function handler() {
            loaderModal.style.display = 'none';
            loaderModal.removeEventListener('transitionend', handler);
            document.body.style.overflow = 'auto';
        });
    } else {
        document.body.style.overflow = 'auto'; // Si no hay loader, asegurarse de que el scroll se habilita
    }
}
window.onload = function () {
    setTimeout(hideLoader, 1500);
    document.body.style.overflow = 'hidden'; // Evitar scroll mientras el loader está activo
};