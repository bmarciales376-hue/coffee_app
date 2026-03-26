// assets/js/main.js

/**
 * Coffee Experience Assistant - JavaScript Principal
 * Módulo de Gestión de Usuarios e Inicio de Sesión
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ==========================================
    // VALIDACIÓN DE FORMULARIOS
    // ==========================================
    
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // ==========================================
    // VALIDACIÓN EN TIEMPO REAL - REGISTRO
    // ==========================================
    
    const passwordInput = document.querySelector('input[name="password"]');
    const passwordConfirmInput = document.querySelector('input[name="password_confirm"]');
    
    if (passwordInput && passwordConfirmInput) {
        // Validar fortaleza de contraseña
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrengthIndicator(strength);
        });
        
        // Validar coincidencia de contraseñas
        passwordConfirmInput.addEventListener('input', function() {
            validatePasswordMatch();
        });
    }

    function checkPasswordStrength(password) {
        let strength = 0;
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/\d/)) strength++;
        if (password.match(/[^a-zA-Z\d]/)) strength++;
        return strength;
    }

    function updatePasswordStrengthIndicator(strength) {
        let indicator = document.getElementById('password-strength');
        
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.id = 'password-strength';
            indicator.className = 'mt-2';
            passwordInput.parentNode.appendChild(indicator);
        }
        
        const levels = ['Muy débil', 'Débil', 'Media', 'Fuerte', 'Muy fuerte'];
        const colors = ['danger', 'danger', 'warning', 'info', 'success'];
        
        indicator.innerHTML = `
            <div class="progress" style="height: 5px;">
                <div class="progress-bar bg-${colors[strength]}" 
                     style="width: ${(strength + 1) * 20}%"></div>
            </div>
            <small class="text-${colors[strength]}">${levels[strength]}</small>
        `;
    }

    function validatePasswordMatch() {
        const password = passwordInput.value;
        const confirm = passwordConfirmInput.value;
        
        if (confirm === '') return;
        
        if (password !== confirm) {
            passwordConfirmInput.setCustomValidity('Las contraseñas no coinciden');
            showFieldError(passwordConfirmInput, 'Las contraseñas no coinciden');
        } else {
            passwordConfirmInput.setCustomValidity('');
            clearFieldError(passwordConfirmInput);
        }
    }

    // ==========================================
    // VALIDACIÓN DE EMAIL EN TIEMPO REAL
    // ==========================================
    
    const emailInput = document.querySelector('input[type="email"]');
    
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            const email = this.value;
            if (email && !validateEmail(email)) {
                showFieldError(this, 'Por favor ingresa un email válido');
            } else {
                clearFieldError(this);
            }
        });
    }

    function validateEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    // ==========================================
    // UTILIDADES DE UI
    // ==========================================
    
    function showFieldError(input, message) {
        clearFieldError(input);
        
        input.classList.add('is-invalid');
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback d-block';
        errorDiv.textContent = message;
        
        input.parentNode.appendChild(errorDiv);
    }

    function clearFieldError(input) {
        input.classList.remove('is-invalid');
        const error = input.parentNode.querySelector('.invalid-feedback');
        if (error) error.remove();
    }

    // ==========================================
    // ANIMACIONES Y EFECTOS
    // ==========================================
    
    // Fade out para alertas automáticamente
    const alerts = document.querySelectorAll('.alert-dismissible');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Efecto hover para cards
    const cards = document.querySelectorAll('.card-coffee');
    
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // ==========================================
    // CONFIRMACIÓN PARA ACCIONES CRÍTICAS
    // ==========================================
    
    const dangerForms = document.querySelectorAll('form[data-confirm]');
    
    dangerForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Confirmación para desactivar usuario
    const deactivateButtons = document.querySelectorAll('form[action*="toggle_status"] button');
    
    deactivateButtons.forEach(btn => {
        if (btn.textContent.includes('Desactivar')) {
            btn.addEventListener('click', function(e) {
                if (!confirm('¿Estás seguro de desactivar este usuario?')) {
                    e.preventDefault();
                }
            });
        }
    });

    // ==========================================
    // PREVISUALIZACIÓN DE AVATAR (para futuro)
    // ==========================================
    
    const avatarInput = document.getElementById('avatar-upload');
    
    if (avatarInput) {
        avatarInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatar-preview');
                    if (preview) {
                        preview.src = e.target.result;
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // ==========================================
    // UTILIDADES DE COOKIES
    // ==========================================
    
    window.CookieUtil = {
        set: function(name, value, days) {
            let expires = '';
            if (days) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = '; expires=' + date.toUTCString();
            }
            document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/; Secure; SameSite=Strict';
        },
        
        get: function(name) {
            const nameEQ = name + '=';
            const ca = document.cookie.split(';');
            for (let i = 0; i < ca.length; i++) {
                let c = ca[i].trim();
                if (c.indexOf(nameEQ) === 0) {
                    return decodeURIComponent(c.substring(nameEQ.length));
                }
            }
            return null;
        },
        
        delete: function(name) {
            this.set(name, '', -1);
        }
    };

    // ==========================================
    // MANEJO DE SESIÓN
    // ==========================================
    
    // Detectar inactividad (30 minutos)
    let inactivityTime = 0;
    const inactivityLimit = 30 * 60 * 1000; // 30 minutos
    let inactivityTimer;

    function resetInactivityTimer() {
        inactivityTime = 0;
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(showInactivityWarning, inactivityLimit);
    }

    function showInactivityWarning() {
        if (confirm('Tu sesión está por expirar por inactividad. ¿Deseas continuar?')) {
            // Renovar sesión con AJAX
            fetch('/api/renew_session.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        resetInactivityTimer();
                    }
                });
        }
    }

    // Solo activar en páginas autenticadas
    if (document.querySelector('.navbar .dropdown')) {
        ['mousedown', 'keydown', 'touchstart', 'scroll'].forEach(event => {
            document.addEventListener(event, resetInactivityTimer, true);
        });
        resetInactivityTimer();
    }

    // ==========================================
    // AJAX HELPERS
    // ==========================================
    
    window.ajax = {
        post: function(url, data) {
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }
            
            return fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(response => response.json());
        },
        
        get: function(url) {
            return fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(response => response.json());
        }
    };

    // ==========================================
    // TOOLTIPS Y POPOVERS (Bootstrap)
    // ==========================================
    
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // ==========================================
    // MÁSCARAS DE INPUT
    // ==========================================
    
    const phoneInput = document.querySelector('input[type="tel"]');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) value = value.slice(0, 10);
            
            // Formato: (XXX) XXX-XXXX
            if (value.length >= 6) {
                value = `(${value.slice(0,3)}) ${value.slice(3,6)}-${value.slice(6)}`;
            } else if (value.length >= 3) {
                value = `(${value.slice(0,3)}) ${value.slice(3)}`;
            }
            
            e.target.value = value;
        });
    }

    console.log('☕ Coffee Experience Assistant - Módulo de Usuarios Cargado');
});