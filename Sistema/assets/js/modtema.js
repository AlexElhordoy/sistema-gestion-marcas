(function () {
    function obtenerTextosTema(interruptor) {
        var etiquetas = [];

        if (interruptor) {
            var contenedor = interruptor.closest(".theme-toggle");
            if (contenedor) {
                var dentro = contenedor.querySelectorAll("[data-theme-toggle-text]");
                for (var i = 0; i < dentro.length; i++) {
                    etiquetas.push(dentro[i]);
                }
            }
        }

        if (etiquetas.length === 0) {
            var encontradas = document.querySelectorAll("[data-theme-toggle-text]");
            for (var j = 0; j < encontradas.length; j++) {
                etiquetas.push(encontradas[j]);
            }
        }

        return etiquetas;
    }

    function iniciarTema() {
        var interruptorTema = document.getElementById("toggle-tema");
        var textosTema = obtenerTextosTema(interruptorTema);
        var cuerpo = document.body;
        var temaGuardado = null;

        try {
            temaGuardado = localStorage.getItem("temaPreferido");
        } catch (error) {
            console.warn("No pude leer localStorage, sigo con oscuro por defecto.", error);
            temaGuardado = null;
        }

        if (temaGuardado === "claro") {
            aplicarModoClaro(false);
        } else {
            aplicarModoOscuro(false);
        }

        if (!interruptorTema) {
            return;
        }

        if (interruptorTema.type === "checkbox") {
            interruptorTema.checked = cuerpo.classList.contains("modo-claro");
            interruptorTema.addEventListener("change", function () {
                if (interruptorTema.checked) {
                    aplicarModoClaro(true);
                } else {
                    aplicarModoOscuro(true);
                }
            });
        } else {
            interruptorTema.addEventListener("click", function () {
                if (cuerpo.classList.contains("modo-claro")) {
                    aplicarModoOscuro(true);
                } else {
                    aplicarModoClaro(true);
                }
            });
        }

        function aplicarModoClaro(guardar) {
            cuerpo.classList.add("modo-claro");
            cuerpo.dataset.tema = "claro";
            actualizarTextos(true);
            if (guardar) {
                try {
                    localStorage.setItem("temaPreferido", "claro");
                } catch (error) {
                    console.warn("No pude guardar el tema claro, pero no pasa nada.", error);
                }
            }
        }

        function aplicarModoOscuro(guardar) {
            cuerpo.classList.remove("modo-claro");
            cuerpo.dataset.tema = "oscuro";
            actualizarTextos(false);
            if (guardar) {
                try {
                    localStorage.setItem("temaPreferido", "oscuro");
                } catch (error) {
                    console.warn("No pude guardar el tema oscuro, no me preocupa.", error);
                }
            }
        }

        function actualizarTextos(esClaro) {
            if (interruptorTema) {
                if (interruptorTema.type === "checkbox") {
                    interruptorTema.checked = esClaro;
                } else {
                    interruptorTema.textContent = esClaro ? "Modo oscuro" : "Modo claro";
                }
            }

            for (var t = 0; t < textosTema.length; t++) {
                textosTema[t].textContent = esClaro ? "Modo oscuro" : "Modo claro";
            }
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", iniciarTema);
    } else {
        iniciarTema();
    }
})();
