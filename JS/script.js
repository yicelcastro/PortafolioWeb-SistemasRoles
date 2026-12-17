function mostrarApartado(idVista) {
    const vistas = document.querySelectorAll('.vista-pantalla');
    vistas.forEach(function (v) {
        v.classList.remove('activa');
        v.style.setProperty('display', 'none', 'important');
    });

    const destino = document.getElementById(idVista);
    if (destino) {
        destino.classList.add('activa');
        const modoDisplay = (idVista === 'Inicio') ? 'flex' : 'block';
        destino.style.setProperty('display', modoDisplay, 'important');
    }

    // Mostrar el pie de página ÚNICAMENTE en "Sobre mí"
    const footer = document.querySelector('.footer-principal');
    if (footer) {
        if (idVista === 'SobreMi') {
            footer.style.setProperty('display', 'block', 'important');
        } else {
            footer.style.setProperty('display', 'none', 'important');
        }
    }

    document.querySelectorAll('.navmenu .nav-link').forEach(function (link) {
        link.classList.toggle('enlace-activo', link.getAttribute('data-vista') === idVista);
    });

    if (idVista === 'Habilidades') {
        document.querySelectorAll('.item-habilidad-dos').forEach(function (item) {
            const barra = item.querySelector('.linea-progreso');
            const texto = item.querySelector('.porcentaje-texto');
            if (barra && texto) {
                const objetivo = parseInt(barra.getAttribute('data-porcentaje'), 10);
                barra.style.transition = 'none';
                barra.style.width = '0%';
                texto.textContent = '0%';

                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        barra.style.transition = 'width 1.4s cubic-bezier(0.22, 1, 0.36, 1)';
                        barra.style.width = objetivo + '%';
                    });
                });

                let actual = 0;
                const pasoTiempo = Math.max(Math.floor(1400 / objetivo), 15);
                const timer = setInterval(function () {
                    actual++;
                    if (actual >= objetivo) {
                        actual = objetivo;
                        clearInterval(timer);
                    }
                    texto.textContent = actual + '%';
                }, pasoTiempo);
            }
        });
    }

    const navMenu = document.getElementById('nav-menu');
    const btnHambur = document.getElementById('btn-hambur');
    if (navMenu && btnHambur && navMenu.classList.contains('activo')) {
        navMenu.classList.remove('activo');
        btnHambur.classList.remove('abierto');
        btnHambur.textContent = '☰';
    }

    window.scrollTo({ top: 0, behavior: 'instant' });
    history.replaceState(null, '', '#' + idVista);
}

document.addEventListener('DOMContentLoaded', function () {
    const btnHambur = document.getElementById('btn-hambur');
    const navMenu = document.getElementById('nav-menu');

    if (btnHambur && navMenu) {
        btnHambur.addEventListener('click', function () {
            navMenu.classList.toggle('activo');
            btnHambur.classList.toggle('abierto');
            btnHambur.textContent = navMenu.classList.contains('activo') ? '✕' : '☰';
        });
    }

    const hash = window.location.hash.replace('#', '');
    const vistaDefecto = document.body.dataset.vista || 'Inicio';
    const inicial = (hash && document.getElementById(hash)) ? hash : vistaDefecto;
    mostrarApartado(inicial);
});