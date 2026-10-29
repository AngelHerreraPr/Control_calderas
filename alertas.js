/* ====================================
   SISTEMA DE ALERTAS PERSONALIZADAS
   ==================================== */

/**
 * Mostrar alerta personalizada
 * @param {string} mensaje - El mensaje a mostrar
 * @param {string} tipo - 'success', 'danger', 'warning', 'info'
 * @param {number} duracion - Milisegundos antes de desaparecer (0 = manual)
 */
function mostrarAlerta(mensaje, tipo = 'info', duracion = 5000) {
    // Crear contenedor si no existe
    if (!document.getElementById('alertas-container')) {
        const container = document.createElement('div');
        container.id = 'alertas-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        `;
        document.body.appendChild(container);
    }

    const container = document.getElementById('alertas-container');
    
    // Crear alerta
    const alerta = document.createElement('div');
    alerta.className = `alert alert-${tipo}`;
    
    // Iconos para cada tipo
    const iconos = {
        'success': '✓',
        'danger': '✕',
        'warning': '⚠',
        'info': 'ℹ'
    };

    alerta.innerHTML = `
        <span class="alert-icon">${iconos[tipo] || 'ℹ'}</span>
        <span>${mensaje}</span>
        <span class="alert-close" onclick="this.parentElement.remove();">✕</span>
    `;

    container.appendChild(alerta);

    // Auto-remover después de la duración
    if (duracion > 0) {
        setTimeout(() => {
            alerta.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => alerta.remove(), 300);
        }, duracion);
    }
}

/**
 * Alerta de confirmación modal
 * @param {string} titulo - Título del modal
 * @param {string} mensaje - Mensaje a mostrar
 * @param {function} onConfirm - Función a ejecutar si confirma
 * @param {function} onCancel - Función a ejecutar si cancela
 */
function confirmarAccion(titulo, mensaje, onConfirm, onCancel) {
    // Crear modal
    const modal = document.createElement('div');
    modal.className = 'modal-custom';
    modal.id = 'modal-confirmacion';
    modal.style.display = 'block';

    modal.innerHTML = `
        <div class="modal-content-custom">
            <div class="modal-header-custom">
                <h2>${titulo}</h2>
                <span class="close-modal-custom" onclick="cerrarConfirmacion();">&times;</span>
            </div>
            <div class="modal-body-custom">
                <p>${mensaje}</p>
            </div>
            <div class="modal-footer-custom">
                <button class="btn btn-secondary btn-sm" onclick="cerrarConfirmacion();">Cancelar</button>
                <button class="btn btn-primary btn-sm" onclick="confirmarAccionFinal();">Confirmar</button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Guardar función para confirmar
    window.confirmarAccionFinal = () => {
        modal.remove();
        if (onConfirm) onConfirm();
    };

    window.cerrarConfirmacion = () => {
        modal.remove();
        if (onCancel) onCancel();
    };

    // Cerrar al hacer clic fuera del modal
    modal.onclick = (event) => {
        if (event.target === modal) {
            cerrarConfirmacion();
        }
    };
}

/**
 * Alerta simple estilo alert() pero bonita
 * @param {string} titulo - Título
 * @param {string} mensaje - Mensaje
 * @param {function} onClose - Función al cerrar
 */
function alertaModal(titulo, mensaje, onClose) {
    const modal = document.createElement('div');
    modal.className = 'modal-custom';
    modal.id = 'modal-alerta';
    modal.style.display = 'block';

    modal.innerHTML = `
        <div class="modal-content-custom">
            <div class="modal-header-custom">
                <h2>${titulo}</h2>
                <span class="close-modal-custom" onclick="cerrarAlertaModal();">&times;</span>
            </div>
            <div class="modal-body-custom">
                <p>${mensaje}</p>
            </div>
            <div class="modal-footer-custom">
                <button class="btn btn-primary btn-sm" onclick="cerrarAlertaModal();">Aceptar</button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    window.cerrarAlertaModal = () => {
        modal.remove();
        if (onClose) onClose();
    };

    modal.onclick = (event) => {
        if (event.target === modal) {
            cerrarAlertaModal();
        }
    };
}

/**
 * Alerta de éxito
 */
function exito(mensaje, duracion = 4000) {
    mostrarAlerta(mensaje, 'success', duracion);
}

/**
 * Alerta de error
 */
function error(mensaje, duracion = 0) {
    mostrarAlerta(mensaje, 'danger', duracion);
}

/**
 * Alerta de advertencia
 */
function advertencia(mensaje, duracion = 5000) {
    mostrarAlerta(mensaje, 'warning', duracion);
}

/**
 * Alerta de información
 */
function informacion(mensaje, duracion = 4000) {
    mostrarAlerta(mensaje, 'info', duracion);
}

// Agregar estilos de animación
if (!document.getElementById('alertas-styles')) {
    const style = document.createElement('style');
    style.id = 'alertas-styles';
    style.innerHTML = `
        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(400px);
            }
        }
    `;
    document.head.appendChild(style);
}
