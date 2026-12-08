// mantener sincronía entre search-form hidden fields y form principal
        const searchForm = document.querySelector('.search-form');
        if (searchForm) {
            const fields = ['cita_id','examen_id','categoria_id','tipo_muestra','origen_muestra','fecha_recoleccion','observacion'];
            fields.forEach(name => {
                const main = document.querySelector(`[name="${name}"]`);
                const hid = searchForm.querySelector(`[name="${name}"]`);
                if (main && hid) {
                    main.addEventListener('input', () => hid.value = main.value);
                    main.addEventListener('change', () => hid.value = main.value);
                }
            });
        }

        // --- MÍNIMO: botón + que clona el select de implemento y evita duplicados ---
        const addImplementoBtn = document.getElementById('addImplementoBtn');
        const implementosContainer = document.getElementById('implementosContainer');

        function refreshImplementosOptions() {
            const rows = Array.from(document.querySelectorAll('.implemento-row'));
            const selects = rows.map(r => r.querySelector('select[name="implementos[]"]')).filter(Boolean);
            const selected = selects.map(s => s.value).filter(v => v);

            selects.forEach(s => {
                Array.from(s.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.disabled = (selected.includes(opt.value) && s.value !== opt.value);
                });
                // ajustar cantidad máxima y estado del input
                const row = s.closest('.implemento-row');
                const qty = row ? row.querySelector('.implemento-cantidad') : null;
                const selOpt = s.options[s.selectedIndex];
                if (qty) {
                    if (selOpt && selOpt.value) {
                        const stock = parseInt(selOpt.getAttribute('data-stock') || '0', 10);
                        qty.max = stock > 0 ? stock : 1;
                        qty.disabled = false;
                        if (parseInt(qty.value || '0', 10) > qty.max) qty.value = qty.max;
                    } else {
                        qty.disabled = true;
                        qty.value = 1;
                    }
                }
            });
        }

        // delegación: actualizar opciones cuando cambie cualquier select de implementos o cantidad
        implementosContainer && implementosContainer.addEventListener('change', function(e) {
            if (e.target && (e.target.matches('select[name="implementos[]"]') || e.target.matches('.implemento-cantidad'))) {
                refreshImplementosOptions();
                // si cambiamos el select, forzar que cantidad no supere stock
                if (e.target.matches('select[name="implementos[]"]')) {
                    const row = e.target.closest('.implemento-row');
                    const qty = row ? row.querySelector('.implemento-cantidad') : null;
                    const opt = e.target.options[e.target.selectedIndex];
                    if (qty && opt) {
                        const stock = parseInt(opt.getAttribute('data-stock') || '0', 10);
                        qty.max = stock > 0 ? stock : 1;
                        if (parseInt(qty.value || '0', 10) > qty.max) qty.value = qty.max;
                        qty.disabled = !opt.value;
                    }
                }
            }
        });

        if (addImplementoBtn && implementosContainer) {
            addImplementoBtn.addEventListener('click', function() {
                const baseRow = this.closest('.implemento-row');
                if (!baseRow) return;
                const newRow = baseRow.cloneNode(true);
                // limpiar selección y evitar IDs duplicados
                const sel = newRow.querySelector('select');
                if (sel) { sel.value = ''; sel.removeAttribute('id'); }
                // reset cantidad
                const qty = newRow.querySelector('.implemento-cantidad');
                if (qty) { qty.value = 1; qty.removeAttribute('id'); qty.disabled = true; }
                // convertir botón + a - para eliminar (y quitar id si se copió)
                const btn = newRow.querySelector('button');
                if (btn) {
                    btn.textContent = '-';
                    btn.removeAttribute('id');
                    btn.classList.add('btn-remove');
                }
                implementosContainer.appendChild(newRow);
                // refrescar disponibilidad para evitar duplicados
                refreshImplementosOptions();
            });
        }

        // delegación de click para botones de eliminar filas
        implementosContainer && implementosContainer.addEventListener('click', function(e) {
            if (e.target && e.target.matches('button.btn-remove')) {
                const r = e.target.closest('.implemento-row');
                if (r) r.remove();
                refreshImplementosOptions();
            }
        });

        // habilitar/deshabilitar selects de implementos al cambiar categoría
        if (categoriaSel) {
            categoriaSel.addEventListener('change', function() {
                const enabled = this.value && this.value !== '';
                document.querySelectorAll('select[name="implementos[]"]').forEach(s => s.disabled = !enabled);
                // actualizar disponibilidad tras habilitar/deshabilitar
                refreshImplementosOptions();
            });
        }