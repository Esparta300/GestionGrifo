// user.js - Sistema Interactivo Gasolinera
console.log('🎯 user.js iniciando carga...');
console.log('📍 Ruta del script:', document.currentScript?.src || 'Embedded en HTML');

class GasolineraApp {
    constructor() {
        console.log('🚀 GasolineraApp constructor ejecutado');
        this.isMobileMenuOpen = false;
        this.currentBackgroundIndex = 0;
        this.init();
    }

    init() {
        console.log('🔄 Inicializando aplicación...');
        this.checkRequiredElements();
        this.setupEventListeners();
        this.setupResponsiveBehavior();
        this.initializeRealTimeUpdates();
        this.setupFormValidations();
        this.setupNavigation();
        this.setupBackgroundPreload();
        console.log('✅ Aplicación inicializada correctamente');
        
        // Mostrar indicador visual de carga
        this.showLoadIndicator();
    }

    checkRequiredElements() {
        console.log('🔍 Verificando elementos requeridos...');
        const requiredSelectors = ['.header', '.nav', '.header-content', '.dashboard-container'];
        requiredSelectors.forEach(selector => {
            const element = document.querySelector(selector);
            if (element) {
                console.log(`✅ Elemento encontrado: ${selector}`);
            } else {
                console.warn(`⚠️ Elemento no encontrado: ${selector}`);
            }
        });
    }

    showLoadIndicator() {
        const indicator = document.createElement('div');
        indicator.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #ff7b00, #ff9b2f);
            color: white;
            padding: 12px 18px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            z-index: 10000;
            box-shadow: 0 5px 20px rgba(255, 123, 0, 0.4);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideInRight 0.5s ease-out;
        `;
        
        // Agregar animación CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
        
        indicator.textContent = '✅ JS Cargado Correctamente';
        document.body.appendChild(indicator);
        
        // Remover después de 3 segundos
        setTimeout(() => {
            if (indicator.parentNode) {
                indicator.style.animation = 'slideInRight 0.5s ease-out reverse';
                setTimeout(() => {
                    if (indicator.parentNode) {
                        indicator.parentNode.removeChild(indicator);
                    }
                }, 500);
            }
        }, 3000);
    }

    // Configurar event listeners
    setupEventListeners() {
        console.log('🎮 Configurando event listeners...');
        this.setupMobileNavigation();
        this.setupFormHandlers();
        this.setupUserInteractions();
    }

    // Comportamiento responsive
    setupResponsiveBehavior() {
        console.log('📱 Configurando comportamiento responsive...');
        this.handleResize();
        this.setupBreakpoints();
        
        // Observar cambios de tamaño optimizado
        let resizeTimeout;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                this.handleResize();
            }, 100);
        });
    }

    // Navegación móvil mejorada
    setupMobileNavigation() {
        console.log('📱 Configurando navegación móvil...');
        this.createMobileMenuButton();
        this.createMobileMenuOverlay();
        
        // Cerrar menú al hacer clic fuera
        document.addEventListener('click', (e) => {
            const nav = document.querySelector('.nav');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (this.isMobileMenuOpen && 
                !nav.contains(e.target) && 
                !e.target.closest('.mobile-menu-btn')) {
                this.closeMobileMenu();
            }
        });

        // Cerrar menú con tecla Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isMobileMenuOpen) {
                this.closeMobileMenu();
            }
        });

        console.log('✅ Navegación móvil configurada');
    }

    createMobileMenuButton() {
        const header = document.querySelector('.header');
        const logo = header ? header.querySelector('.logo') : null;
        
        if (!logo) {
            console.warn('⚠️ Logo no encontrado para crear botón móvil');
            return;
        }

        let menuBtn = document.querySelector('.mobile-menu-btn');

        if (!menuBtn) {
            menuBtn = document.createElement('button');
            menuBtn.className = 'mobile-menu-btn';
            menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
            menuBtn.setAttribute('aria-expanded', 'false');
            menuBtn.setAttribute('aria-controls', 'main-nav');
            menuBtn.setAttribute('aria-label', 'Abrir menú de navegación');
            
            menuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleMobileMenu();
            });

            // Insertar botón después del logo
            logo.parentNode.insertBefore(menuBtn, logo.nextSibling);
            console.log('✅ Botón menú móvil creado');
        }
    }

    createMobileMenuOverlay() {
        let overlay = document.querySelector('.mobile-menu-overlay');
        
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'mobile-menu-overlay';
            document.body.appendChild(overlay);
            
            overlay.addEventListener('click', () => {
                this.closeMobileMenu();
            });
            console.log('✅ Overlay menú móvil creado');
        }
    }

    toggleMobileMenu() {
        if (this.isMobileMenuOpen) {
            this.closeMobileMenu();
        } else {
            this.openMobileMenu();
        }
    }

    openMobileMenu() {
        const nav = document.querySelector('.nav');
        const menuBtn = document.querySelector('.mobile-menu-btn');
        const overlay = document.querySelector('.mobile-menu-overlay');
        
        if (!nav || !menuBtn || !overlay) {
            console.error('❌ Elementos de menú móvil no encontrados');
            return;
        }
        
        nav.classList.add('nav-active');
        overlay.classList.add('active');
        menuBtn.setAttribute('aria-expanded', 'true');
        menuBtn.innerHTML = '<i class="fas fa-times"></i>';
        this.isMobileMenuOpen = true;
        
        // Prevenir scroll del body cuando el menú está abierto
        document.body.style.overflow = 'hidden';
        console.log('📱 Menú móvil abierto');
    }

    closeMobileMenu() {
        const nav = document.querySelector('.nav');
        const menuBtn = document.querySelector('.mobile-menu-btn');
        const overlay = document.querySelector('.mobile-menu-overlay');
        
        if (!nav || !menuBtn || !overlay) {
            console.error('❌ Elementos de menú móvil no encontrados');
            return;
        }
        
        nav.classList.remove('nav-active');
        overlay.classList.remove('active');
        menuBtn.setAttribute('aria-expanded', 'false');
        menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        this.isMobileMenuOpen = false;
        
        // Restaurar scroll del body
        document.body.style.overflow = '';
        console.log('📱 Menú móvil cerrado');
    }

    // Manejo de redimensionamiento
    handleResize() {
        const width = window.innerWidth;
        console.log(`🔄 Redimensionando a: ${width}px`);
        
        // Cerrar menú móvil al cambiar a vista desktop
        if (width > 768 && this.isMobileMenuOpen) {
            this.closeMobileMenu();
        }
        
        this.adjustLayout(width);
        this.handleNavigationLayout(width);
        this.optimizeTablesForMobile(width);
    }

    adjustLayout(width) {
        // Ajustar contenedores principales según el tamaño
        const containers = document.querySelectorAll('.container, .dashboard-container');
        containers.forEach(container => {
            if (width <= 768) {
                container.style.padding = '0 1rem';
            } else {
                container.style.padding = '0 2rem';
            }
        });
    }

    // Optimizar tablas para móvil
    optimizeTablesForMobile(width) {
        const tableContainers = document.querySelectorAll('.table-container');
        
        tableContainers.forEach(container => {
            let table = container.querySelector('.historial-table');
            let cardsContainer = container.querySelector('.table-cards-container');

            if (width <= 768) {
                if (table && !cardsContainer) {
                    this.convertTableToCards(table, container);
                }
            } else {
                if (cardsContainer) {
                    this.revertCardsToTable(cardsContainer, container);
                }
            }
        });
    }

    convertTableToCards(table, container) {
        const thead = table.querySelector('thead');
        const tbody = table.querySelector('tbody');
        if (!thead || !tbody) return;

        const headers = Array.from(thead.querySelectorAll('th')).map(th => th.textContent.trim());
        const rows = tbody.querySelectorAll('tr');

        // Crear contenedor de cards
        const cardsContainer = document.createElement('div');
        cardsContainer.className = 'table-cards-container';

        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            const card = document.createElement('div');
            card.className = 'table-card';

            headers.forEach((header, index) => {
                if (cells[index]) {
                    const item = document.createElement('div');
                    item.className = 'table-card-item';
                    item.innerHTML = `
                        <span class="table-card-label">${header}:</span>
                        <span class="table-card-value">${cells[index].innerHTML}</span>
                    `;
                    card.appendChild(item);
                }
            });

            cardsContainer.appendChild(card);
        });

        // Ocultar tabla y agregar cards
        table.style.display = 'none';
        container.appendChild(cardsContainer);
        console.log('📊 Tabla convertida a cards para móvil');
    }

    revertCardsToTable(cardsContainer, container) {
        const table = container.querySelector('.historial-table');
        if (table) {
            table.style.display = 'table';
            cardsContainer.remove();
            console.log('📊 Cards revertidas a tabla para desktop');
        }
    }

    // Configurar puntos de ruptura
    setupBreakpoints() {
        const breakpoints = {
            mobile: 768,
            tablet: 1024,
            desktop: 1200
        };

        window.addEventListener('resize', () => {
            const width = window.innerWidth;
            
            document.body.classList.toggle('mobile-view', width <= breakpoints.mobile);
            document.body.classList.toggle('tablet-view', width > breakpoints.mobile && width <= breakpoints.tablet);
            document.body.classList.toggle('desktop-view', width > breakpoints.tablet);
        });
    }

    // Navegación mejorada
    setupNavigation() {
        console.log('🧭 Configurando navegación...');
        const navLinks = document.querySelectorAll('.nav-link');
        const nav = document.querySelector('.nav');
        
        navLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                // Efecto visual al hacer clic
                this.addClickEffect(e.target);
                
                // Cerrar menú móvil al hacer clic en un enlace
                if (window.innerWidth <= 768 && nav) {
                    this.closeMobileMenu();
                }
                
                // Navegación suave para anchors
                const href = link.getAttribute('href');
                if (href && href.startsWith('#')) {
                    e.preventDefault();
                    this.smoothScrollTo(href.substring(1));
                }
            });
        });
    }

    addClickEffect(element) {
        element.style.transform = 'scale(0.95)';
        setTimeout(() => {
            element.style.transform = 'scale(1)';
        }, 150);
    }

    smoothScrollTo(targetId) {
        const target = document.getElementById(targetId);
        if (target) {
            const headerHeight = document.querySelector('.header')?.offsetHeight || 0;
            const targetPosition = target.getBoundingClientRect().top + window.scrollY - headerHeight;

            window.scrollTo({
                top: targetPosition,
                behavior: 'smooth'
            });
            console.log(`🎯 Desplazándose a: ${targetId}`);
        }
    }

    // Precarga de fondos para mejor performance
    setupBackgroundPreload() {
        console.log('🖼️ Precargando imágenes de fondo...');
        const images = ['01.jpg', '02.jpg', '03.jpg', '04.jpg'];
        
        images.forEach((image, index) => {
            const img = new Image();
            img.src = `../img/${image}`;
            img.onload = () => {
                console.log(`✅ Imagen precargada: ${image}`);
            };
            img.onerror = () => {
                console.warn(`⚠️ Error al cargar imagen: ${image}`);
            };
        });
    }

    // Validaciones de formularios
    setupFormValidations() {
        console.log('📝 Configurando validaciones de formularios...');
        this.setupTurnoFormValidation();
        this.setupNumberInputValidation();
    }

    setupTurnoFormValidation() {
        const forms = document.querySelectorAll('#formAbrirTurno, #formCerrarTurno');
        
        forms.forEach(form => {
            if (!form) return;

            form.addEventListener('submit', (e) => {
                if (!this.validateTurnoForm(form)) {
                    e.preventDefault();
                    this.showFormError('Por favor, complete todos los campos requeridos correctamente.');
                } else {
                    console.log('✅ Formulario validado correctamente');
                }
            });

            // Validación en tiempo real
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            inputs.forEach(input => {
                input.addEventListener('blur', () => this.validateField(input));
                input.addEventListener('input', () => this.clearFieldError(input));
            });
        });
    }

    validateTurnoForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });

        return isValid;
    }

    validateField(field) {
        const value = field.value.trim();
        let isValid = true;

        // Limpiar errores previos
        this.clearFieldError(field);

        if (!value) {
            this.showFieldError(field, 'Este campo es requerido');
            isValid = false;
        } else if (field.type === 'number') {
            const numValue = parseFloat(value);
            if (isNaN(numValue) || numValue < 0) {
                this.showFieldError(field, 'El valor debe ser un número válido mayor o igual a 0');
                isValid = false;
            }
        }

        if (isValid) {
            field.classList.remove('field-error');
        }

        return isValid;
    }

    showFieldError(field, message) {
        field.classList.add('field-error');
        
        let errorElement = field.parentNode.querySelector('.field-error-message');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'field-error-message';
            field.parentNode.appendChild(errorElement);
        }
        
        errorElement.textContent = message;
        console.warn(`❌ Error en campo ${field.name}: ${message}`);
    }

    clearFieldError(field) {
        field.classList.remove('field-error');
        const errorElement = field.parentNode.querySelector('.field-error-message');
        if (errorElement) {
            errorElement.remove();
        }
    }

    showFormError(message) {
        // Crear o actualizar notificación de error
        let errorDiv = document.querySelector('.form-global-error');
        const form = document.querySelector('form');
        if (!form) return;

        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'form-global-error alert error';
            form.prepend(errorDiv);
        }
        
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        
        console.error(`❌ Error de formulario: ${message}`);
        
        // Auto-ocultar después de 5 segundos
        setTimeout(() => {
            if (errorDiv) {
                errorDiv.remove();
            }
        }, 5000);
    }

    // Validación de inputs numéricos mejorada
    setupNumberInputValidation() {
        const numberInputs = document.querySelectorAll('input[type="number"]');
        
        numberInputs.forEach(input => {
            input.addEventListener('input', (e) => {
                let value = e.target.value;
                
                // Permitir solo números y un punto decimal
                value = value.replace(/[^\d.]/g, '');
                
                // Permitir solo un punto decimal
                const parts = value.split('.');
                if (parts.length > 2) {
                    value = parts[0] + '.' + parts.slice(1).join('');
                }
                
                e.target.value = value;
            });
        });
    }

    // Actualizaciones en tiempo real
    initializeRealTimeUpdates() {
        console.log('⏰ Inicializando actualizaciones en tiempo real...');
        this.updateRealTimeClock();
        this.setupAutoSave();
    }

    updateRealTimeClock() {
        const timeElement = document.getElementById('currentTime');
        if (timeElement) {
            // Ejecutar inmediatamente para evitar el retraso de 1s
            const updateTime = () => {
                const now = new Date();
                timeElement.textContent = now.toLocaleTimeString('es-ES', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
                
                // Actualizar fecha si es necesario
                const dateElements = document.querySelectorAll('.current-date');
                dateElements.forEach(element => {
                    element.textContent = now.toLocaleDateString('es-ES', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                });
            };
            
            updateTime();
            setInterval(updateTime, 1000);
            console.log('✅ Reloj en tiempo real iniciado');
        }
    }

    // Auto-guardado para formularios largos
    setupAutoSave() {
        const forms = document.querySelectorAll('.turno-form');
        
        forms.forEach(form => {
            const inputs = form.querySelectorAll('input, select, textarea');
            const formId = form.id || `unsaved-form-${Date.now()}`;
            
            inputs.forEach(input => {
                input.addEventListener('input', this.debounce(() => {
                    this.saveFormState(form, formId);
                }, 1000));
            });
            
            // Cargar estado guardado al iniciar
            this.loadFormState(form, formId);
        });
        
        console.log('💾 Auto-guardado configurado');
    }

    saveFormState(form, formId) {
        const formData = {};
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            if (input.name) {
                formData[input.name] = input.value;
            }
        });
        
        localStorage.setItem(`form_autosave_${formId}`, JSON.stringify(formData));
        
        // Mostrar indicador de guardado
        this.showSaveIndicator();
    }

    loadFormState(form, formId) {
        const saved = localStorage.getItem(`form_autosave_${formId}`);
        if (saved) {
            const formData = JSON.parse(saved);
            Object.keys(formData).forEach(name => {
                const input = form.querySelector(`[name="${name}"]`);
                // Solo cargar si el input está vacío para evitar sobrescribir valores de backend
                if (input && !input.value) { 
                    input.value = formData[name];
                }
            });
        }
    }

    showSaveIndicator() {
        let indicator = document.querySelector('.auto-save-indicator');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.className = 'auto-save-indicator';
            document.body.appendChild(indicator);
        }
        
        indicator.textContent = '💾 Guardado automáticamente';
        indicator.classList.add('show');
        
        // Limpiar timeout existente antes de establecer uno nuevo
        clearTimeout(indicator.timeout);
        indicator.timeout = setTimeout(() => {
            indicator.classList.remove('show');
        }, 2000);
    }

    // Utilidad debounce para optimizar eventos
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func.apply(this, args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Manejo de layouts de navegación
    handleNavigationLayout(width) {
        const userInfo = document.querySelector('.user-info');
        const nav = document.querySelector('.nav');
        
        if (!userInfo || !nav) return;

        let mobileUserInfo = document.querySelector('.user-info-mobile');
        
        if (width <= 768) {
            // Mover user-info dentro del nav en móvil
            if (!mobileUserInfo) {
                mobileUserInfo = userInfo.cloneNode(true);
                mobileUserInfo.className = 'user-info-mobile';
                nav.appendChild(mobileUserInfo);
            }
            userInfo.style.display = 'none';
        } else {
            // Restaurar user-info en escritorio
            if (mobileUserInfo) {
                mobileUserInfo.remove();
            }
            userInfo.style.display = 'flex';
        }
    }

    // Handlers de formularios
    setupFormHandlers() {
        this.setupAbrirTurnoHandler();
        this.setupCerrarTurnoHandler();
    }

    setupAbrirTurnoHandler() {
        const form = document.getElementById('formAbrirTurno');
        if (!form) return;

        form.addEventListener('submit', this.handleAbrirTurno.bind(this));
    }

    setupCerrarTurnoHandler() {
        const form = document.getElementById('formCerrarTurno');
        if (!form) return;

        form.addEventListener('submit', this.handleCerrarTurno.bind(this));
    }

    async handleAbrirTurno(e) {
        e.preventDefault();
        console.log('📝 Procesando apertura de turno...');
        
        if (!this.validateTurnoForm(e.target)) {
            return;
        }

        await this.submitTurnoForm(e.target, 'abriendo', 'abierto');
    }

    async handleCerrarTurno(e) {
        e.preventDefault();
        console.log('📝 Procesando cierre de turno...');
        
        if (!this.validateTurnoForm(e.target)) {
            return;
        }

        await this.submitTurnoForm(e.target, 'cerrando', 'cerrado');
    }

    async submitTurnoForm(form, action, actionPast) {
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Mostrar loading
        submitBtn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${action.charAt(0).toUpperCase() + action.slice(1)} turno...`;
        submitBtn.disabled = true;
        
        try {
            // Simulación de fetch
            console.log(`🔄 ${action.charAt(0).toUpperCase() + action.slice(1)} turno...`);
            await new Promise(resolve => setTimeout(resolve, 1500));
            const data = { success: true };

            if (data.success) {
                this.showSuccessMessage(`✅ Turno ${actionPast} exitosamente`);
                console.log(`✅ Turno ${actionPast} correctamente`);
                
                // Limpiar formulario y autosave si es éxito
                form.reset();
                localStorage.removeItem(`form_autosave_${form.id}`);
                
                // Redirigir después de éxito
                setTimeout(() => {
                    console.log(`🔄 Redireccionando a dashboard...`);
                    // window.location.href = 'dashboard.php'; // Descomentar en producción
                }, 2000);
                
            } else {
                throw new Error(data.message || `Error al ${action} turno`);
            }
            
        } catch (error) {
            this.showErrorMessage(`❌ ${error.message}`);
            console.error('Error:', error);
            
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }

    // Sistema de notificaciones mejorado
    showSuccessMessage(message) {
        this.showNotification(message, 'success');
    }

    showErrorMessage(message) {
        this.showNotification(message, 'error');
    }

    showNotification(message, type = 'info') {
        // Crear elemento de notificación
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        // Agregar al DOM
        document.body.appendChild(notification);
        
        // Mostrar con animación
        setTimeout(() => notification.classList.add('show'), 100);
        
        // Auto-remover después de 5 segundos
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 5000);
        
        // Permitir cerrar con clic
        notification.addEventListener('click', () => {
            notification.classList.remove('show');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        });
        
        console.log(`📢 Notificación ${type}: ${message}`);
    }

    // Interacciones de usuario
    setupUserInteractions() {
        console.log('👤 Configurando interacciones de usuario...');
        this.setupHoverEffects();
        this.setupFocusManagement();
        this.setupKeyboardNavigation();
    }

    setupHoverEffects() {
        const interactiveElements = document.querySelectorAll('.btn-primary, .btn-secondary, .nav-link, .resumen-item');
        
        interactiveElements.forEach(element => {
            element.addEventListener('mouseenter', () => {
                element.style.transform = 'translateY(-2px)';
                element.style.transition = 'transform 0.2s ease, box-shadow 0.2s ease';
            });
            
            element.addEventListener('mouseleave', () => {
                element.style.transform = 'translateY(0)';
            });
        });
    }

    setupFocusManagement() {
        const focusableElements = document.querySelectorAll('button, a, input, select, textarea');
        
        focusableElements.forEach(element => {
            element.addEventListener('focus', () => {
                element.classList.add('focused');
            });
            
            element.addEventListener('blur', () => {
                element.classList.remove('focused');
            });
        });
    }

    setupKeyboardNavigation() {
        document.addEventListener('keydown', (e) => {
            // Escape para cerrar modales o menús
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
            
            // Ctrl + Enter en formularios para enviar
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                const form = e.target.closest('form');
                if (form) {
                    const submitButton = form.querySelector('button[type="submit"]');
                    if (submitButton) {
                        e.preventDefault();
                        submitButton.click(); 
                    }
                }
            }
        });
    }

    closeAllModals() {
        const modals = document.querySelectorAll('.modal.active');
        modals.forEach(modal => {
            modal.classList.remove('active');
        });
        
        // Cerrar menú móvil
        if (this.isMobileMenuOpen) {
            this.closeMobileMenu();
        }
    }
}

// Inicializar la aplicación cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    console.log('📄 DOM completamente cargado');
    console.log('🎯 Inicializando aplicación Gasolinera...');
    
    try {
        window.gasolineraApp = new GasolineraApp();
        console.log('🎉 Aplicación Gasolinera lista y funcionando!');
        
        // Verificar que todo funciona
        setTimeout(() => {
            console.log('🔍 Estado de la aplicación:');
            console.log('   - Navegación móvil:', !!document.querySelector('.mobile-menu-btn'));
            console.log('   - Menú principal:', !!document.querySelector('.nav'));
            console.log('   - Fondos rotativos:', 'Configurados via CSS');
            console.log('   - Formularios:', document.querySelectorAll('form').length);
        }, 1000);
        
    } catch (error) {
        console.error('💥 Error fatal al inicializar la aplicación:', error);
    }
});

// Verificar cuando toda la página ha cargado
window.addEventListener('load', () => {
    console.log('🖼️ Página completamente cargada');
    console.log('🏁 Todos los recursos cargados correctamente');
});

// Manejar errores globales
window.addEventListener('error', (e) => {
    console.error('❌ Error global capturado:', e.error);
    console.error('📄 En archivo:', e.filename);
    console.error('📍 En línea:', e.lineno);
});

console.log('📦 user.js carga completada - Esperando DOM...');