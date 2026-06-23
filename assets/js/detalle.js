document.addEventListener('DOMContentLoaded', () => {

    const panel = document.getElementById('detalle-anime');
    if (!panel) return;

    const titulos = document.querySelectorAll('.anime-titulo');

    // -------------------------------
    // Mensaje por defecto
    // -------------------------------
    function resetPanel() {
        panel.innerHTML = `
            <p class="mensaje-vacio">
                ℹ️ Haz clic en el <strong>título</strong> de cualquier anime para ver
                imagen, sinopsis, géneros, puntuación y episodios.
            </p>
        `;
    }

    resetPanel();

    // -------------------------------
    // Botón de cerrar
    // -------------------------------
    function activarBotonCerrar() {
        const btn = document.getElementById('cerrarDetalle');
        if (btn) btn.addEventListener('click', resetPanel);
    }

    // -------------------------------
    // Click sobre título del anime
    // -------------------------------
    titulos.forEach(tituloEl => {

        tituloEl.style.cursor = "pointer";

        tituloEl.addEventListener('click', () => {

            const titulo = tituloEl.dataset.titulo;
            if (!titulo) return;

            // Cargando...
            panel.innerHTML = `
                <p class="mensaje-vacio">
                    Buscando información para <strong>${titulo}</strong>...
                </p>
            `;

            fetch('detalle.php?titulo=' + encodeURIComponent(titulo))
                .then(res => res.json())
                .then(data => {

                    if (!data || data.error) {
                        resetPanel();
                        return;
                    }

                    // -------------------------------
                    // Imagen
                    // -------------------------------
                    const imgHtml = data.imagen
                        ? `<img src="${data.imagen}" class="detalle-img" alt="Portada de ${data.titulo}">`
                        : '';

                    // -------------------------------
                    // Meta info
                    // -------------------------------
                    const metaHtml = `
                        <div class="detalle-meta">
                            ${data.tipo ? `<span>${data.tipo}</span>` : ''}
                            ${data.episodios ? `<span>${data.episodios} eps</span>` : ''}
                            ${data.year ? `<span>${data.year}</span>` : ''}
                            ${data.score ? `<span>⭐ ${data.score}</span>` : ''}
                        </div>
                    `;

                    // Título japonés
                    const tituloJP = data.titulo_jp
                        ? `<div class="detalle-titulo-jp">${data.titulo_jp}</div>`
                        : '';

                    // -------------------------------
                    // Géneros
                    // -------------------------------
                    let generosHtml = "";
                    if (Array.isArray(data.generos)) {
                        generosHtml = `
                            <div class="detalle-generos">
                                ${data.generos.map(g => `<span class="badge-genero">${g}</span>`).join('')}
                            </div>
                        `;
                    }

                    // -------------------------------
                    // EPISODIOS CON CHECKBOX (AQUÍ ESTÁ TODO LO NUEVO)
                    // -------------------------------
                   // ⭐ LISTA DE EPISODIOS (solo visual)
let episodiosHtml = "";

if (Array.isArray(data.episodios_lista) && data.episodios_lista.length > 0) {

    episodiosHtml = `
    <details class="eps-desplegable">
        <summary>📂 Ver episodios</summary>
        <ul class="lista-episodios">
            ${data.episodios_lista.map((ep, i) => `
                <li class="episodio-item">
                    <strong>${i + 1}.</strong> ${ep.title ?? "Sin título"}
                </li>
            `).join("")}
        </ul>
    </details>
    `;
}


                    // -------------------------------
                    // Enlace AniList
                    // -------------------------------
                    const enlaceHtml = data.url
                        ? `<p class="detalle-link">
                               <a href="${data.url}" target="_blank">Ver más info</a>
                           </p>`
                        : "";

                    // -------------------------------
                    // Botón cerrar
                    // -------------------------------
                    const botonCerrar = `
                        <button id="cerrarDetalle" class="cerrar-detalle">✖</button>
                    `;

                    // -------------------------------
                    // Render final
                    // -------------------------------
                    panel.innerHTML = `
                        ${botonCerrar}
                        <div class="detalle-inner">
                            ${imgHtml}

                            <div class="detalle-texto">
                                <h3>${data.titulo}</h3>

                                ${tituloJP}
                                ${metaHtml}
                                ${generosHtml}

                                <p class="detalle-sinopsis">${data.sinopsis}</p>

                                ${episodiosHtml}

                                ${enlaceHtml}
                            </div>
                        </div>
                    `;

                    activarBotonCerrar();
                })
                .catch(() => resetPanel());
        });

    });

});
