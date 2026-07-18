// Dejo este log para saber que el archivo bien.
console.log("scriptsP2.js cargado");


document.addEventListener("DOMContentLoaded", function () {
    // Al cargar la pagina engancho cada encabezado para que ordene la tabla.
    var headers = document.querySelectorAll(".user-table th");
    for (var i = 0; i < headers.length; i++) {
        headers[i].addEventListener("click", function (event) {
            ordenarTabla(event.currentTarget);
        });
    }

    function ordenarTabla(header) {
        var table = buscarTabla(header);
        if (!table) {
            return;
        }

        var body = table.querySelector("tbody");
        if (!body) {
            return;
        }

        var columnIndex = buscarIndice(header);
        header.asc = !header.asc;

        var rows = body.querySelectorAll("tr");
        var lista = [];
        for (var i = 0; i < rows.length; i++) {
            lista.push(rows[i]);
        }

        lista.sort(function (filaA, filaB) {
            var valorA = obtenerValor(filaA, columnIndex);
            var valorB = obtenerValor(filaB, columnIndex);
            return compararValores(valorA, valorB, header.asc);
        });

        for (var j = 0; j < lista.length; j++) {
            body.appendChild(lista[j]);
        }
    }

    function buscarTabla(elemento) {
        var actual = elemento;
        while (actual && actual.tagName !== "TABLE") {
            actual = actual.parentNode;
        }
        return actual;
    }

    function buscarIndice(header) {
        var hermanos = header.parentNode ? header.parentNode.children : [];
        for (var i = 0; i < hermanos.length; i++) {
            if (hermanos[i] === header) {
                return i;
            }
        }
        return 0;
    }

    function obtenerValor(fila, indice) {
        var celda = fila.children[indice];
        if (!celda) {
            return "";
        }
        var texto = celda.innerText || celda.textContent || "";
        return texto.trim();
    }

    function compararValores(a, b, asc) {
        var numeroA = parseFloat(a);
        var numeroB = parseFloat(b);

        if (!isNaN(numeroA) && !isNaN(numeroB)) {
            return asc ? numeroA - numeroB : numeroB - numeroA;
        }

        a = a.toLowerCase();
        b = b.toLowerCase();

        if (a === b) {
            return 0;
        }
        if (asc) {
            return a > b ? 1 : -1;
        }
        return a < b ? 1 : -1;
    }

    var botonExportarAuditoria = document.getElementById("exportAuditoriaBtn");
    if (botonExportarAuditoria) {
        botonExportarAuditoria.addEventListener("click", function () {
            var tablaAuditoria = document.getElementById("auditoria");
            if (!tablaAuditoria) {
                return;
            }

            var contenidoTabla = "\ufeff" + tablaAuditoria.outerHTML;
            var archivoExcel = new Blob([contenidoTabla], { type: "application/vnd.ms-excel" });
            var urlDescarga = URL.createObjectURL(archivoExcel);
            var enlaceTemporal = document.createElement("a");
            var fechaActual = new Date().toISOString().slice(0, 10);

            enlaceTemporal.href = urlDescarga;
            enlaceTemporal.download = "auditoria_" + fechaActual + ".xls";
            document.body.appendChild(enlaceTemporal);
            enlaceTemporal.click();
            document.body.removeChild(enlaceTemporal);
            URL.revokeObjectURL(urlDescarga);
        });
    }


    var camposSoloLetras = document.querySelectorAll('input[data-letters-only="true"]');
    for (var k = 0; k < camposSoloLetras.length; k++) {
        (function (campo) {
            campo.addEventListener("keypress", function (event) {
                if (event.key && /\d/.test(event.key)) {
                    event.preventDefault();
                }
            });

            campo.addEventListener("input", function () {
                var textoSinNumeros = campo.value.replace(/\d+/g, "");
                if (textoSinNumeros !== campo.value) {
                    campo.value = textoSinNumeros;
                }
            });
        })(camposSoloLetras[k]);
    }

    var camposSoloDigitos = document.querySelectorAll('input[data-digits-only="true"]');
    for (var m = 0; m < camposSoloDigitos.length; m++) {
        (function (campoNumero) {
            campoNumero.addEventListener("keypress", function (event) {
                if (event.key && /\D/.test(event.key)) {
                    event.preventDefault();
                }
            });

            campoNumero.addEventListener("input", function () {
                var textoSoloNumeros = campoNumero.value.replace(/\D+/g, "");
                if (textoSoloNumeros !== campoNumero.value) {
                    campoNumero.value = textoSoloNumeros;
                }
            });
        })(camposSoloDigitos[m]);
    }
});

function exportarExcel(tablaId, nombreArchivo) {
    if (!nombreArchivo) {
        nombreArchivo = "tabla_exportada.xlsx";
    }

    // Busco la tabla y aviso si me mandan un id raro.
    var tabla = document.getElementById(tablaId);
    if (!tabla) {
        alert("No se encontro la tabla con id: " + tablaId);
        return;
    }

    // Por si se olvidaron de incluir la libreria.
    if (!window.XLSX || !XLSX.utils || !XLSX.writeFile) {
        alert("La libreria XLSX no esta disponible.");
        return;
    }

    var libro = XLSX.utils.table_to_book(tabla, { sheet: "Usuarios" });
    XLSX.writeFile(libro, nombreArchivo); //agarra la tabla lo manda al excel

}

function filtrarTabla(idTabla, idUsuario) {
    var tabla = document.getElementById(idTabla);
    if (!tabla) {
        return;
    }

    var cuerpo = tabla.querySelector("tbody");
    if (!cuerpo) {
        return;
    }

    var filas = cuerpo.querySelectorAll("tr");
    for (var i = 0; i < filas.length; i++) {
        var fila = filas[i];
        var celda = fila.cells[1];
        var textoCelda = celda ? celda.textContent.trim() : "";
        if (idUsuario === "" || textoCelda.indexOf(idUsuario) !== -1) {
            fila.style.display = "";
        } else {
            fila.style.display = "none";
        }
    }
}

function buscarMarcas(tipo) {
    // Dependiendo del tipo agarro el input y la tabla correspondiente.
    var idUsuario = "";
    var idTabla = "";

    if (tipo === "no-validadas") {
        var inputNoValidadas = document.getElementById("buscar-id-no-validadas");
        idUsuario = inputNoValidadas ? inputNoValidadas.value.trim() : "";
        idTabla = "tabla-no-validadas";
    } else if (tipo === "validadas") {
        var inputValidadas = document.getElementById("buscar-id-validadas");
        idUsuario = inputValidadas ? inputValidadas.value.trim() : "";
        idTabla = "tabla-validadas";
    }

    filtrarTabla(idTabla, idUsuario);
}

   function bloquearSoloDigitos(input) {
        var soloDigitos = /\D+/g;

        input.addEventListener("keydown", function (event) {
            // Permitimos teclas de control, flechas, etc.
            var teclasPermitidas = ["Backspace", "Delete", "Tab", "ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown", "Home", "End"];
            if (teclasPermitidas.indexOf(event.key) !== -1 || (event.ctrlKey || event.metaKey)) {
                return;
            }

            if (!/^\d$/.test(event.key)) {
                event.preventDefault();
            }
        });

        input.addEventListener("paste", function (event) {
            event.preventDefault();
            var textoPegado = (event.clipboardData || window.clipboardData).getData("text") || "";
            var soloNumeros = textoPegado.replace(soloDigitos, "");
            var inicio = input.selectionStart;
            var fin = input.selectionEnd;
            input.value = input.value.slice(0, inicio) + soloNumeros + input.value.slice(fin);
            input.setSelectionRange(inicio + soloNumeros.length, inicio + soloNumeros.length);
        });

        input.addEventListener("input", function () {
            var filtrado = input.value.replace(soloDigitos, "");
            if (filtrado !== input.value) {
                input.value = filtrado;
            }
        });
    }

    var camposCedula = document.querySelectorAll('input[name="ci"], input[name="modcedula"]');
    for (var n = 0; n < camposCedula.length; n++) {
        bloquearSoloDigitos(camposCedula[n]);
    }

