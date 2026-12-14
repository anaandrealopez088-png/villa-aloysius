document.addEventListener("DOMContentLoaded", function () {
    const bienvenida = document.getElementById("bienvenida");
    const cargando = document.getElementById("cargando");
    const seleccionAcceso =
        document.getElementById("seleccionAcceso");
    const btnComenzar =
        document.getElementById("btnComenzar");
    const progreso =
        document.getElementById("progreso");

    const porcentaje =
        document.getElementById("porcentaje");
    function mostrarPantalla(pantalla) {

        bienvenida.classList.remove("activa");
        cargando.classList.remove("activa");
        seleccionAcceso.classList.remove("activa");

        pantalla.classList.add("activa");
    }
    btnComenzar.addEventListener("click", function () {
        mostrarPantalla(cargando);
        let progresoActual = 0;
        const intervalo = setInterval(function () {
            progresoActual++;
            progreso.style.width =
                progresoActual + "%";

            porcentaje.textContent =
                progresoActual + "%";
            if (progresoActual >= 100) {
                clearInterval(intervalo);

                setTimeout(function () {

                    mostrarPantalla(
                        seleccionAcceso
                    );
                }, 400);

            }

        }, 25);

    });

});
