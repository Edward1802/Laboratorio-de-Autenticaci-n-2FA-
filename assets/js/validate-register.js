/**
 * Validación AJAX en tiempo real para formulario de registro
 * Ubicación: /assets/js/validate-register.js
 */

document.addEventListener('DOMContentLoaded', function() {
    const usuarioInput = document.getElementById('usuario');
    const correoInput = document.getElementById('correo');
    
    // Crear elementos de feedback
    const usuarioFeedback = crearElementoFeedback('usuario-feedback');
    const correoFeedback = crearElementoFeedback('correo-feedback');
    
    if (usuarioInput) {
        usuarioInput.parentElement.appendChild(usuarioFeedback);
        usuarioInput.addEventListener('blur', () => validarCampo('usuario', usuarioInput.value));
        usuarioInput.addEventListener('keyup', debounce(() => {
            if (usuarioInput.value.length >= 3) {
                validarCampo('usuario', usuarioInput.value);
            }
        }, 500));
    }
    
    if (correoInput) {
        correoInput.parentElement.appendChild(correoFeedback);
        correoInput.addEventListener('blur', () => validarCampo('correo', correoInput.value));
        correoInput.addEventListener('keyup', debounce(() => {
            if (correoInput.value.includes('@')) {
                validarCampo('correo', correoInput.value);
            }
        }, 500));
    }
});

/**
 * Debounce para evitar múltiples llamadas AJAX
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Crear elemento para mostrar feedback
 */
function crearElementoFeedback(id) {
    const div = document.createElement('div');
    div.id = id;
    div.style.marginTop = '0.5rem';
    div.style.fontSize = '0.85rem';
    div.style.minHeight = '1.2rem';
    return div;
}

/**
 * Validar campo mediante AJAX
 */
function validarCampo(tipo, valor) {
    if (valor.trim() === '') {
        limpiarFeedback(tipo);
        return;
    }

    const feedback = document.getElementById(tipo + '-feedback');
    feedback.innerHTML = '<span style="color:var(--muted);">⏳ Verificando...</span>';
    feedback.style.color = 'var(--muted)';

    // Crear FormData
    const formData = new FormData();
    formData.append('tipo', tipo);
    formData.append('valor', valor);

    // Enviar AJAX
    fetch('api/check_availability.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Error en la solicitud');
        }
        return response.json();
    })
    .then(data => {
        const feedback = document.getElementById(tipo + '-feedback');
        
        if (data.disponible) {
            feedback.innerHTML = '<span style="color:var(--success);">✅ ' + data.mensaje + '</span>';
            feedback.style.color = 'var(--success)';
            // Marcar como válido
            document.getElementById(tipo).dataset.valido = 'true';
        } else {
            feedback.innerHTML = '<span style="color:var(--danger);">❌ ' + data.mensaje + '</span>';
            feedback.style.color = 'var(--danger)';
            // Marcar como inválido
            document.getElementById(tipo).dataset.valido = 'false';
        }
    })
    .catch(error => {
        console.error('Error AJAX:', error);
        const feedback = document.getElementById(tipo + '-feedback');
        feedback.innerHTML = '<span style="color:var(--danger);">❌ Error al validar</span>';
        feedback.style.color = 'var(--danger)';
    });
}

/**
 * Limpiar feedback
 */
function limpiarFeedback(tipo) {
    const feedback = document.getElementById(tipo + '-feedback');
    if (feedback) {
        feedback.innerHTML = '';
    }
    document.getElementById(tipo).dataset.valido = '';
}

/**
 * Validar formulario antes de enviar
 */
document.addEventListener('DOMContentLoaded', function() {
    const formRegistro = document.getElementById('formRegistro');
    if (formRegistro) {
        formRegistro.addEventListener('submit', function(e) {
            const usuario = document.getElementById('usuario');
            const correo = document.getElementById('correo');
            
            // Validar que usuario y correo hayan sido verificados
            if (usuario && usuario.dataset.valido !== 'true') {
                e.preventDefault();
                alert('Por favor verifica la disponibilidad del usuario');
                return false;
            }
            
            if (correo && correo.dataset.valido !== 'true') {
                e.preventDefault();
                alert('Por favor verifica la disponibilidad del correo');
                return false;
            }
        });
    }
});
