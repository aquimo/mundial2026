/**
 * Mundial 2026 - Admin Dashboard JavaScript
 * Funcionalidades interativas do painel administrativo
 */

// ===== VARIÁVEIS GLOBAIS =====
const MundialAdmin = {
    sidebar: null,
    mainContent: null,
    notifications: [],
    
    init() {
        this.sidebar = document.querySelector('.sidebar');
        this.mainContent = document.querySelector('.main-content');
        this.setupEventListeners();
        this.initializeComponents();
        this.checkSystemStatus();
    },
    
    // ===== EVENT LISTENERS =====
    setupEventListeners() {
        // Toggle sidebar
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => this.toggleSidebar());
        }
        
        // Mobile sidebar close
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && 
                !this.sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target)) {
                this.sidebar.classList.remove('active');
            }
        });
        
        // Window resize
        window.addEventListener('resize', () => this.handleResize());
        
        // Form submissions
        document.addEventListener('submit', (e) => this.handleFormSubmit(e));
        
        // Dynamic content loading
        document.addEventListener('click', (e) => this.handleDynamicClick(e));
    },
    
    // ===== COMPONENTES =====
    initializeComponents() {
        this.initializeTooltips();
        this.initializeModals();
        this.initializeConfirmations();
        this.initializeDatePickers();
        this.initializeRichEditors();
    },
    
    // ===== SIDEBAR =====
    toggleSidebar() {
        if (window.innerWidth <= 768) {
            this.sidebar.classList.toggle('active');
        } else {
            this.sidebar.classList.toggle('collapsed');
        }
    },
    
    handleResize() {
        if (window.innerWidth > 768) {
            this.sidebar.classList.remove('active');
        }
    },
    
    // ===== TOOLTIPS =====
    initializeTooltips() {
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', (e) => this.showTooltip(e));
            element.addEventListener('mouseleave', () => this.hideTooltip());
        });
    },
    
    showTooltip(e) {
        const text = e.target.dataset.tooltip;
        if (!text) return;
        
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        tooltip.style.cssText = `
            position: absolute;
            background: var(--bg-dark);
            color: var(--text-light);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            z-index: 9999;
            pointer-events: none;
            white-space: nowrap;
        `;
        
        document.body.appendChild(tooltip);
        
        const rect = e.target.getBoundingClientRect();
        tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
        tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
    },
    
    hideTooltip() {
        const tooltip = document.querySelector('.tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    },
    
    // ===== MODALS =====
    initializeModals() {
        // Criar modal container se não existir
        if (!document.getElementById('modal-container')) {
            const container = document.createElement('div');
            container.id = 'modal-container';
            container.innerHTML = `
                <div class="modal-overlay" id="modal-overlay"></div>
                <div class="modal" id="modal">
                    <div class="modal-header">
                        <h3 class="modal-title"></h3>
                        <button class="modal-close" id="modal-close">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer"></div>
                </div>
            `;
            document.body.appendChild(container);
        }
        
        // Event listeners do modal
        document.getElementById('modal-overlay').addEventListener('click', () => this.closeModal());
        document.getElementById('modal-close').addEventListener('click', () => this.closeModal());
    },
    
    openModal(title, content, footer = '') {
        const modal = document.getElementById('modal');
        const modalTitle = modal.querySelector('.modal-title');
        const modalBody = modal.querySelector('.modal-body');
        const modalFooter = modal.querySelector('.modal-footer');
        
        modalTitle.textContent = title;
        modalBody.innerHTML = content;
        modalFooter.innerHTML = footer;
        
        document.getElementById('modal-container').style.display = 'block';
        document.body.style.overflow = 'hidden';
    },
    
    closeModal() {
        document.getElementById('modal-container').style.display = 'none';
        document.body.style.overflow = '';
    },
    
    // ===== CONFIRMAÇÕES =====
    initializeConfirmations() {
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-confirm]')) {
                e.preventDefault();
                this.showConfirmation(e.target);
            }
        });
    },
    
    showConfirmation(element) {
        const message = element.dataset.confirm;
        const title = element.dataset.confirmTitle || 'Confirmar Ação';
        
        const content = `
            <div class="confirmation-content">
                <i class="fas fa-exclamation-triangle text-warning"></i>
                <p>${message}</p>
            </div>
        `;
        
        const footer = `
            <button class="btn btn-secondary" onclick="MundialAdmin.closeModal()">Cancelar</button>
            <button class="btn btn-danger" onclick="MundialAdmin.executeConfirmation(this)">Confirmar</button>
        `;
        
        this.openModal(title, content, footer);
        
        // Guardar referência do elemento original
        this.confirmationElement = element;
    },
    
    executeConfirmation(button) {
        if (this.confirmationElement) {
            // Executar ação original
            if (this.confirmationElement.tagName === 'A') {
                window.location.href = this.confirmationElement.href;
            } else if (this.confirmationElement.tagName === 'BUTTON') {
                this.confirmationElement.click();
            }
        }
        this.closeModal();
    },
    
    // ===== DATE PICKERS =====
    initializeDatePickers() {
        const dateInputs = document.querySelectorAll('input[type="date"]');
        const timeInputs = document.querySelectorAll('input[type="time"]');
        
        // Configurar date inputs
        dateInputs.forEach(input => {
            input.addEventListener('change', (e) => {
                this.validateDate(e.target);
            });
        });
        
        // Configurar time inputs
        timeInputs.forEach(input => {
            input.addEventListener('change', (e) => {
                this.validateTime(e.target);
            });
        });
    },
    
    validateDate(input) {
        const date = new Date(input.value);
        const today = new Date();
        
        if (date < today) {
            this.showNotification('A data não pode ser anterior a hoje', 'warning');
            input.value = today.toISOString().split('T')[0];
        }
    },
    
    validateTime(input) {
        const time = input.value;
        const [hours, minutes] = time.split(':');
        
        if (hours < 0 || hours > 23 || minutes < 0 || minutes > 59) {
            this.showNotification('Horário inválido', 'error');
            input.value = '00:00';
        }
    },
    
    // ===== RICH EDITORS =====
    initializeRichEditors() {
        const textareas = document.querySelectorAll('.rich-editor');
        
        textareas.forEach(textarea => {
            this.createRichEditor(textarea);
        });
    },
    
    createRichEditor(textarea) {
        const editorContainer = document.createElement('div');
        editorContainer.className = 'rich-editor-container';
        editorContainer.innerHTML = `
            <div class="editor-toolbar">
                <button type="button" data-command="bold" title="Negrito">
                    <i class="fas fa-bold"></i>
                </button>
                <button type="button" data-command="italic" title="Itálico">
                    <i class="fas fa-italic"></i>
                </button>
                <button type="button" data-command="underline" title="Sublinhado">
                    <i class="fas fa-underline"></i>
                </button>
                <div class="toolbar-separator"></div>
                <button type="button" data-command="insertUnorderedList" title="Lista não ordenada">
                    <i class="fas fa-list-ul"></i>
                </button>
                <button type="button" data-command="insertOrderedList" title="Lista ordenada">
                    <i class="fas fa-list-ol"></i>
                </button>
                <div class="toolbar-separator"></div>
                <button type="button" data-command="createLink" title="Inserir link">
                    <i class="fas fa-link"></i>
                </button>
                <button type="button" data-command="insertImage" title="Inserir imagem">
                    <i class="fas fa-image"></i>
                </button>
            </div>
            <div class="editor-content" contenteditable="true"></div>
        `;
        
        // Substituir textarea pelo editor
        textarea.parentNode.insertBefore(editorContainer, textarea);
        textarea.style.display = 'none';
        
        // Configurar eventos do editor
        const editorContent = editorContainer.querySelector('.editor-content');
        const toolbar = editorContainer.querySelector('.editor-toolbar');
        
        // Sincronizar conteúdo
        editorContent.addEventListener('input', () => {
            textarea.value = editorContent.innerHTML;
        });
        
        // Carregar conteúdo inicial
        editorContent.innerHTML = textarea.value;
        
        // Configurar toolbar
        toolbar.addEventListener('click', (e) => {
            if (e.target.matches('[data-command]')) {
                e.preventDefault();
                this.executeEditorCommand(e.target.dataset.command, editorContent);
            }
        });
    },
    
    executeEditorCommand(command, editor) {
        switch (command) {
            case 'createLink':
                const url = prompt('Digite a URL:');
                if (url) {
                    document.execCommand(command, false, url);
                }
                break;
            case 'insertImage':
                this.openImageUploader(editor);
                break;
            default:
                document.execCommand(command, false, null);
        }
        
        editor.focus();
    },
    
    openImageUploader(editor) {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.onchange = (e) => this.handleImageUpload(e, editor);
        input.click();
    },
    
    async handleImageUpload(event, editor) {
        const file = event.target.files[0];
        if (!file) return;
        
        if (!file.type.startsWith('image/')) {
            this.showNotification('Por favor, selecione uma imagem válida', 'error');
            return;
        }
        
        // Mostrar loading
        this.showLoading('Enviando imagem...');
        
        try {
            // Simular upload (em produção, enviar para servidor)
            await this.simulateImageUpload(file);
            
            // Inserir imagem no editor
            const imageUrl = URL.createObjectURL(file);
            document.execCommand('insertImage', false, imageUrl);
            
            this.hideLoading();
            this.showNotification('Imagem enviada com sucesso', 'success');
        } catch (error) {
            this.hideLoading();
            this.showNotification('Erro ao enviar imagem', 'error');
        }
    },
    
    simulateImageUpload(file) {
        return new Promise((resolve) => {
            setTimeout(resolve, 1000);
        });
    },
    
    // ===== FORM HANDLING =====
    handleFormSubmit(e) {
        const form = e.target;
        
        // Adicionar loading
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';
        }
        
        // Validar formulário
        if (!this.validateForm(form)) {
            e.preventDefault();
            
            // Restaurar botão
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-save"></i> Salvar';
            }
        }
    },
    
    validateForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                this.showFieldError(field, 'Este campo é obrigatório');
                isValid = false;
            } else {
                this.clearFieldError(field);
            }
        });
        
        return isValid;
    },
    
    showFieldError(field, message) {
        this.clearFieldError(field);
        
        field.classList.add('error');
        
        const errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        errorElement.textContent = message;
        
        field.parentNode.appendChild(errorElement);
    },
    
    clearFieldError(field) {
        field.classList.remove('error');
        const errorElement = field.parentNode.querySelector('.field-error');
        if (errorElement) {
            errorElement.remove();
        }
    },
    
    // ===== DYNAMIC CONTENT =====
    handleDynamicClick(e) {
        if (e.target.matches('[data-load]')) {
            e.preventDefault();
            this.loadDynamicContent(e.target);
        }
        
        if (e.target.matches('[data-action]')) {
            e.preventDefault();
            this.executeAction(e.target);
        }
    },
    
    async loadDynamicContent(element) {
        const url = element.dataset.load;
        const target = element.dataset.target || '#dynamic-content';
        
        this.showLoading('Carregando...');
        
        try {
            const response = await fetch(url);
            const html = await response.text();
            
            document.querySelector(target).innerHTML = html;
            this.hideLoading();
            
            // Re-inicializar componentes no novo conteúdo
            this.initializeComponents();
            
        } catch (error) {
            this.hideLoading();
            this.showNotification('Erro ao carregar conteúdo', 'error');
        }
    },
    
    executeAction(element) {
        const action = element.dataset.action;
        const id = element.dataset.id;
        
        switch (action) {
            case 'delete':
                this.deleteItem(id);
                break;
            case 'toggle':
                this.toggleItem(id);
                break;
            case 'refresh':
                this.refreshContent();
                break;
        }
    },
    
    // ===== NOTIFICAÇÕES =====
    showNotification(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                <span>${message}</span>
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        // Adicionar estilos se não existirem
        if (!document.getElementById('notification-styles')) {
            this.addNotificationStyles();
        }
        
        document.body.appendChild(notification);
        
        // Auto-remover
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, duration);
    },
    
    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    },
    
    addNotificationStyles() {
        const styles = document.createElement('style');
        styles.id = 'notification-styles';
        styles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                min-width: 300px;
                background: white;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                animation: slideIn 0.3s ease-out;
            }
            
            .notification-content {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 16px;
            }
            
            .notification-success { border-left: 4px solid var(--success-color); }
            .notification-error { border-left: 4px solid var(--danger-color); }
            .notification-warning { border-left: 4px solid var(--warning-color); }
            .notification-info { border-left: 4px solid var(--info-color); }
            
            .notification-close {
                position: absolute;
                top: 8px;
                right: 8px;
                background: none;
                border: none;
                cursor: pointer;
                padding: 4px;
                color: var(--text-secondary);
            }
            
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
        document.head.appendChild(styles);
    },
    
    // ===== LOADING =====
    showLoading(message = 'Carregando...') {
        const loading = document.createElement('div');
        loading.id = 'loading-overlay';
        loading.innerHTML = `
            <div class="loading-content">
                <i class="fas fa-spinner fa-spin"></i>
                <span>${message}</span>
            </div>
        `;
        
        // Adicionar estilos se não existirem
        if (!document.getElementById('loading-styles')) {
            this.addLoadingStyles();
        }
        
        document.body.appendChild(loading);
    },
    
    hideLoading() {
        const loading = document.getElementById('loading-overlay');
        if (loading) {
            loading.remove();
        }
    },
    
    addLoadingStyles() {
        const styles = document.createElement('style');
        styles.id = 'loading-styles';
        styles.textContent = `
            #loading-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .loading-content {
                background: white;
                padding: 20px 30px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                gap: 12px;
                font-size: 14px;
            }
            
            .loading-content i {
                font-size: 18px;
                color: var(--primary-color);
            }
        `;
        document.head.appendChild(styles);
    },
    
    // ===== SYSTEM STATUS =====
    checkSystemStatus() {
        // Verificar status do sistema periodicamente
        setInterval(() => {
            this.updateLiveMatches();
            this.checkDataConnection();
        }, 30000); // 30 segundos
    },
    
    updateLiveMatches() {
        // Atualizar contador de jogos ao vivo
        fetch('../backend/controllers/DataController.php?action=live-matches')
            .then(response => response.json())
            .then(data => {
                const liveIndicator = document.querySelector('.live-indicator span');
                if (liveIndicator) {
                    liveIndicator.textContent = `${data.length} Jogos Ao Vivo`;
                }
            })
            .catch(error => console.error('Erro ao atualizar jogos ao vivo:', error));
    },
    
    checkDataConnection() {
        // Verificar conexão com os dados
        fetch('../backend/controllers/DataController.php?action=teams')
            .then(response => {
                if (!response.ok) {
                    this.showNotification('Problema na conexão com os dados', 'warning');
                }
            })
            .catch(error => {
                this.showNotification('Erro de conexão com o servidor', 'error');
            });
    },
    
    // ===== UTILIDADES =====
    refreshContent() {
        window.location.reload();
    },
    
    deleteItem(id) {
        // Implementar lógica de exclusão
        console.log('Excluir item:', id);
    },
    
    toggleItem(id) {
        // Implementar lógica de toggle
        console.log('Alternar item:', id);
    },
    
    formatDateTime(date) {
        return new Date(date).toLocaleString('pt-BR');
    },
    
    formatNumber(number) {
        return new Intl.NumberFormat('pt-BR').format(number);
    }
};

// ===== INICIALIZAÇÃO =====
document.addEventListener('DOMContentLoaded', () => {
    MundialAdmin.init();
});

// ===== EXPORTAR PARA USO GLOBAL =====
window.MundialAdmin = MundialAdmin;
