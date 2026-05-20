/**
 * ==========================================================================
 * SCRIPT PRINCIPAL - LOGIQUE ERGONOMIQUE ET DYNAMIQUE (SCAPIN & BASTIEN)
 * ==========================================================================
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('Espace de Suivi Scolaire Ergonomique Initialisé');
    
    // Initialiser les composants
    checkDarkMode();
    initTooltips();
    initFormValidation();
    initDeleteConfirmations();
    initConnectionDetection();
    initTableSorting();
    initTableFilters();
    initNotesValidation();
});

/**
 * 1. COMPOSANT DE CONFIRMATION PERSONNALISÉ & ERGONOMIQUE (Contrôle Explicite)
 * Remplaçant le confirm() natif bloquant et peu esthétique du navigateur.
 */
function customConfirm(title, message, icon = '❓') {
    return new Promise((resolve) => {
        // Supprimer un ancien modal si existant
        const oldModal = document.getElementById('custom-confirm-modal');
        if (oldModal) oldModal.remove();

        // Créer les éléments du modal
        const modal = document.createElement('div');
        modal.id = 'custom-confirm-modal';
        modal.className = 'custom-confirm-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');

        modal.innerHTML = `
            <div class="custom-confirm-content">
                <span class="custom-confirm-icon" aria-hidden="true">${icon}</span>
                <h3 class="custom-confirm-title">${title}</h3>
                <p class="custom-confirm-message">${message}</p>
                <div class="custom-confirm-buttons">
                    <button class="btn btn-secondary" id="confirm-cancel">Annuler</button>
                    <button class="btn btn-danger" id="confirm-ok">Confirmer</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Forcer le reflow pour l'animation d'entrée
        modal.offsetHeight;
        modal.classList.add('active');

        // Gestionnaires d'événements
        const btnOk = modal.querySelector('#confirm-ok');
        const btnCancel = modal.querySelector('#confirm-cancel');

        const cleanupAndResolve = (result) => {
            modal.classList.remove('active');
            setTimeout(() => {
                modal.remove();
            }, 300);
            resolve(result);
        };

        btnOk.addEventListener('click', () => cleanupAndResolve(true));
        btnCancel.addEventListener('click', () => cleanupAndResolve(false));

        // Fermeture sur clic extérieur ou touche Echap
        modal.addEventListener('click', (e) => {
            if (e.target === modal) cleanupAndResolve(false);
        });

        const handleEscape = (e) => {
            if (e.key === 'Escape') {
                document.removeEventListener('keydown', handleEscape);
                cleanupAndResolve(false);
            }
        };
        document.addEventListener('keydown', handleEscape);
    });
}

/**
 * Intercepter tous les liens de suppression et actions à risque
 */
function initDeleteConfirmations() {
    document.body.addEventListener('click', async function(e) {
        const deleteTrigger = e.target.closest('a[href*="supprimer"], .btn-danger[onclick*="confirm"], .confirm-action');
        if (deleteTrigger) {
            // Empêcher l'action par défaut immédiate
            e.preventDefault();
            e.stopPropagation();

            const actionText = deleteTrigger.getAttribute('data-confirm-text') || 'Voulez-vous vraiment supprimer cet élément ?';
            const actionTitle = deleteTrigger.getAttribute('data-confirm-title') || 'Confirmation de suppression';
            const actionIcon = deleteTrigger.getAttribute('data-confirm-icon') || '🗑️';

            const confirmed = await customConfirm(actionTitle, actionText, actionIcon);
            if (confirmed) {
                // Si c'est un lien standard, on redirige
                if (deleteTrigger.tagName === 'A' && deleteTrigger.href) {
                    window.location.href = deleteTrigger.href;
                } 
                // Si c'est un bouton de formulaire, on soumet le formulaire parent
                else {
                    const form = deleteTrigger.closest('form');
                    if (form) {
                        form.submit();
                    } else {
                        // Sinon on évalue le script inline s'il y a un onclick
                        const onclick = deleteTrigger.getAttribute('onclick');
                        if (onclick && !onclick.includes('confirm')) {
                            eval(onclick);
                        }
                    }
                }
            }
        }
    });
}

/**
 * 2. GESTION DU MODE SOMBRE / CLAIR (Adaptabilité & Confort visuel)
 */
function toggleDarkMode() {
    const body = document.body;
    const isDark = body.classList.contains('dark-mode');
    
    if (isDark) {
        body.classList.remove('dark-mode');
        localStorage.setItem('darkMode', 'false');
        showNotification('Mode clair activé ☀️', 'info');
    } else {
        body.classList.add('dark-mode');
        localStorage.setItem('darkMode', 'true');
        showNotification('Mode sombre activé 🌙', 'info');
    }
}

function checkDarkMode() {
    const darkMode = localStorage.getItem('darkMode');
    if (darkMode === 'true') {
        document.body.classList.add('dark-mode');
    }
}

/**
 * 3. VALIDATION INTERACTIVE DE FORMULAIRE AVEC INJECTION DE BULLES D'ERREURS DYNAMIQUES
 * (Protection contre les erreurs & Qualité des messages d'erreur)
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form.form-validated, form[needs-validation]');
    
    forms.forEach(form => {
        // Désactiver la validation native par défaut
        form.setAttribute('novalidate', 'true');
        
        form.addEventListener('submit', function(e) {
            let formIsValid = true;
            const requiredFields = form.querySelectorAll('input[required], select[required], textarea[required]');
            
            requiredFields.forEach(field => {
                // Supprimer les bulles d'erreur existantes
                const parent = field.closest('.form-group') || field.parentNode;
                const existingFeedback = parent.querySelector('.invalid-feedback');
                if (existingFeedback) existingFeedback.remove();
                field.classList.remove('is-invalid', 'is-valid');
                
                let fieldIsValid = true;
                let errorMsg = 'Ce champ est obligatoire.';
                
                // Vérifier la vacuité
                if (!field.value.trim()) {
                    fieldIsValid = false;
                } else {
                    // Validations de format spécifiques
                    if (field.type === 'email') {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(field.value.trim())) {
                            fieldIsValid = false;
                            errorMsg = 'Format de messagerie électronique invalide (ex: nom@domaine.com).';
                        }
                    } else if (field.id === 'telephone') {
                        const telRegex = /^[0-9\s\-\+\(\)]{8,15}$/;
                        if (!telRegex.test(field.value.trim())) {
                            fieldIsValid = false;
                            errorMsg = 'Numéro de téléphone invalide (8 chiffres minimum).';
                        }
                    }
                }
                
                if (!fieldIsValid) {
                    formIsValid = false;
                    field.classList.add('is-invalid');
                    
                    // Création de la bulle d'erreur ergonomique
                    const feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    feedback.innerHTML = `⚠️ ${errorMsg}`;
                    parent.appendChild(feedback);
                } else {
                    field.classList.add('is-valid');
                }
            });
            
            if (!formIsValid) {
                e.preventDefault();
                e.stopPropagation();
                showNotification('Veuillez corriger les erreurs de saisie.', 'danger');
                
                // Focus sur le premier champ invalide
                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) firstInvalid.focus();
            }
        });
    });
}

/**
 * Validation et limitation des notes (0 à 20) en direct
 */
function initNotesValidation() {
    document.body.addEventListener('input', function(e) {
        if (e.target.type === 'number' && (e.target.name === 'note' || e.target.id === 'note')) {
            const input = e.target;
            let val = parseFloat(input.value);
            
            const parent = input.closest('.form-group') || input.parentNode;
            const existingFeedback = parent.querySelector('.invalid-feedback');
            if (existingFeedback) existingFeedback.remove();
            input.classList.remove('is-invalid');
            
            if (!isNaN(val)) {
                if (val < 0) {
                    input.value = 0;
                    showFeedback(input, 'La note ne peut pas être inférieure à 0.');
                } else if (val > 20) {
                    input.value = 20;
                    showFeedback(input, 'La note maximale est de 20/20.');
                }
            }
        }
    });

    function showFeedback(input, message) {
        input.classList.add('is-invalid');
        const parent = input.closest('.form-group') || input.parentNode;
        const feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        feedback.innerHTML = `⚠️ ${message}`;
        parent.appendChild(feedback);
    }
}

/**
 * 4. TRI INTERACTIF DES COLONNES DE TABLEAUX (Adaptabilité & Flexibilité)
 */
function initTableSorting() {
    const headers = document.querySelectorAll('th.sortable');
    
    headers.forEach(header => {
        header.addEventListener('click', function() {
            const table = this.closest('table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const colIndex = Array.from(this.parentNode.children).indexOf(this);
            const isAsc = this.classList.contains('sort-asc');
            
            // Réinitialiser les icônes de tri
            this.parentNode.querySelectorAll('th').forEach(th => {
                th.classList.remove('sort-asc', 'sort-desc');
            });
            
            // Déterminer la nouvelle direction
            const direction = isAsc ? -1 : 1;
            this.classList.add(isAsc ? 'sort-desc' : 'sort-asc');
            
            // Trier les lignes
            rows.sort((a, b) => {
                const cellA = a.children[colIndex].textContent.trim();
                const cellB = b.children[colIndex].textContent.trim();
                
                // Détecter si numérique
                const valA = parseFloat(cellA.replace('/20', '').replace(',', '.'));
                const valB = parseFloat(cellB.replace('/20', '').replace(',', '.'));
                
                if (!isNaN(valA) && !isNaN(valB)) {
                    return (valA - valB) * direction;
                }
                
                return cellA.localeCompare(cellB, 'fr', { sensitivity: 'base' }) * direction;
            });
            
            // Réinjecter les lignes triées
            tbody.append(...rows);
        });
    });
}

/**
 * 5. RECHERCHE INSTANTANÉE MULTI-CRITÈRE (Charge de Travail réduite)
 */
function initTableFilters() {
    // 1. Filtrage sur table simple (ex: résultats, alertes)
    document.body.addEventListener('keyup', function(e) {
        if (e.target.classList.contains('table-filter') || e.target.id === 'filterResultat') {
            const input = e.target;
            const filterValue = input.value.toLowerCase().trim();
            const tableId = input.getAttribute('data-table') || 'resultatsTable';
            const table = document.getElementById(tableId);
            
            if (table) {
                const rows = table.querySelectorAll('tbody tr');
                let foundAny = false;
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    const isMatch = text.includes(filterValue);
                    row.style.display = isMatch ? '' : 'none';
                    if (isMatch) foundAny = true;
                });

                // Gérer le message "Aucun élément trouvé"
                let noDataRow = table.querySelector('.no-matching-data');
                if (!foundAny && filterValue !== '') {
                    if (!noDataRow) {
                        const colsCount = table.querySelectorAll('thead th').length;
                        noDataRow = document.createElement('tr');
                        noDataRow.className = 'no-matching-data';
                        noDataRow.innerHTML = `<td colspan="${colsCount}" class="text-center no-data"><span>🔍</span>Aucun élément ne correspond à votre recherche.</td>`;
                        table.querySelector('tbody').appendChild(noDataRow);
                    }
                } else if (noDataRow) {
                    noDataRow.remove();
                }
            }
        }
    });

    // 2. Filtrage global sur "Mes Classes" (Recherche élève masquant les classes vides)
    const globalSearch = document.getElementById('globalStudentSearch');
    if (globalSearch) {
        globalSearch.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const classSections = document.querySelectorAll('.class-section');
            
            classSections.forEach(section => {
                const rows = section.querySelectorAll('tbody tr');
                let visibleRowsCount = 0;
                
                rows.forEach(row => {
                    const studentName = row.children[1].textContent.toLowerCase();
                    const matricule = row.children[0].textContent.toLowerCase();
                    const isMatch = studentName.includes(query) || matricule.includes(query);
                    
                    row.style.display = isMatch ? '' : 'none';
                    if (isMatch) visibleRowsCount++;
                });
                
                // Masquer/Afficher le bloc entier de la classe selon la présence d'élèves correspondants
                if (visibleRowsCount === 0 && query !== '') {
                    section.style.display = 'none';
                } else {
                    section.style.display = '';
                }
            });
        });
    }
}

/**
 * Filtrage des évaluations par type d'évaluation (absences, perturbations, remarques)
 */
function filterEvaluations() {
    const filterSelect = document.getElementById('filterType');
    if (!filterSelect) return;
    
    const type = filterSelect.value;
    const rows = document.querySelectorAll('#evaluationsTable tbody tr');
    
    rows.forEach(row => {
        if (!type || row.getAttribute('data-type') === type) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

/**
 * 6. NOTIFICATIONS ET TOASTS PREMIUM
 */
function showNotification(message, type = 'info') {
    const container = document.getElementById('notification-container') || createNotificationContainer();
    
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} fade-in`;
    toast.style.margin = '0';
    toast.style.boxShadow = 'var(--shadow-lg)';
    toast.style.width = '320px';
    
    const icons = {
        success: '✅',
        danger: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };
    
    toast.innerHTML = `
        <span class="alert-icon">${icons[type] || 'ℹ️'}</span>
        <span class="alert-text">${message}</span>
        <button type="button" class="alert-close">&times;</button>
    `;
    
    container.appendChild(toast);
    
    // Fermeture manuelle
    toast.querySelector('.alert-close').addEventListener('click', () => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    });
    
    // Fermeture automatique après 4s
    setTimeout(() => {
        if (toast.parentNode) {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }
    }, 4000);
}

function createNotificationContainer() {
    const container = document.createElement('div');
    container.id = 'notification-container';
    container.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        z-index: 10001;
    `;
    document.body.appendChild(container);
    return container;
}

/**
 * 7. INFOBULLES CONTEXTUELLES AMELIORÉES (Prompting)
 */
function initTooltips() {
    const tooltips = document.querySelectorAll('[title]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            if (!this.title.trim()) return;
            
            const text = this.title;
            this.setAttribute('data-tooltip', text);
            this.title = ''; // Supprimer le title natif pour éviter le doublon
            
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip-bubble';
            tooltip.textContent = text;
            
            // Style direct
            tooltip.style.cssText = `
                position: absolute;
                background: #0f172a;
                color: #fff;
                padding: 0.4rem 0.8rem;
                border-radius: var(--radius-sm);
                font-size: 0.75rem;
                font-weight: 500;
                z-index: 9999;
                pointer-events: none;
                box-shadow: var(--shadow-md);
                opacity: 0;
                transition: opacity 0.2s ease;
                white-space: nowrap;
            `;
            
            document.body.appendChild(tooltip);
            
            // Positionnement
            const rect = this.getBoundingClientRect();
            const scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            tooltip.style.left = (rect.left + scrollLeft + (rect.width / 2) - (tooltip.offsetWidth / 2)) + 'px';
            tooltip.style.top = (rect.top + scrollTop - tooltip.offsetHeight - 8) + 'px';
            
            tooltip.style.opacity = '1';
            
            const handleLeave = () => {
                tooltip.style.opacity = '0';
                setTimeout(() => tooltip.remove(), 200);
                this.title = text; // Rétablir le title
                this.removeEventListener('mouseleave', handleLeave);
            };
            
            this.addEventListener('mouseleave', handleLeave);
        });
    });
}

/**
 * 8. DETECTION ET SUPPORT HORS LIGNE FLUIDE (Adaptabilité)
 */
function initConnectionDetection() {
    if (!navigator.onLine) {
        showOfflineWarning();
    }
    
    window.addEventListener('online', function() {
        hideOfflineWarning();
        showNotification('Votre connexion internet a été rétablie. 📶', 'success');
    });
    
    window.addEventListener('offline', function() {
        showOfflineWarning();
        showNotification('Connexion perdue. Passage en mode hors ligne. 💾', 'warning');
    });
}

function showOfflineWarning() {
    let warning = document.getElementById('offline-warning');
    if (!warning) {
        warning = document.createElement('div');
        warning.id = 'offline-warning';
        warning.style.cssText = `
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: var(--warning);
            color: #fff;
            text-align: center;
            padding: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            z-index: 9999;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.15);
            animation: slideDownIn 0.3s ease-out;
        `;
        warning.innerHTML = `⚠️ Mode hors ligne actif - Vos modifications sont temporairement sauvegardées dans le navigateur.`;
        document.body.appendChild(warning);
    }
}

function hideOfflineWarning() {
    const warning = document.getElementById('offline-warning');
    if (warning) warning.remove();
}

/**
 * EXPORT DE DONNÉES EN CSV ET PDF
 */
function exportToCSV(tableId, filename = 'export_seminaire.csv') {
    const table = document.getElementById(tableId);
    if (!table) return showNotification('Tableau introuvable', 'danger');
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const rowData = [];
        const cells = row.querySelectorAll('th, td');
        
        cells.forEach(cell => {
            // Exclure les boutons et actions pour le CSV
            if (!cell.querySelector('button') && !cell.classList.contains('no-print') && !cell.querySelector('a.btn')) {
                let text = cell.textContent.trim().replace(/"/g, '""');
                rowData.push(`"${text}"`);
            }
        });
        
        if (rowData.length > 0) csv.push(rowData.join(';'));
    });
    
    const blob = new Blob(["\uFEFF" + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showNotification('Exportation CSV réussie ! 📊', 'success');
}

function exportToPDF(tableId, title = 'Export de données') {
    const table = document.getElementById(tableId);
    if (!table) return showNotification('Tableau introuvable', 'danger');
    
    const printWindow = window.open('', '_blank');
    if (!printWindow) return showNotification('Veuillez autoriser les fenêtres pop-up.', 'warning');
    
    // Cloner la table en supprimant les colonnes d'action
    const tableClone = table.cloneNode(true);
    tableClone.querySelectorAll('.no-print, th:last-child, td:last-child').forEach(el => el.remove());
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <title>${title}</title>
            <meta charset="UTF-8">
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; padding: 2rem; color: #333; }
                h1 { color: #1e1b4b; border-bottom: 2px solid #4f46e5; padding-bottom: 0.5rem; }
                .meta { font-size: 0.85rem; color: #666; margin-bottom: 2rem; }
                table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
                th, td { border: 1px solid #cbd5e1; padding: 0.75rem; text-align: left; }
                th { background-color: #f1f5f9; font-weight: bold; }
                tr:nth-child(even) { background-color: #f8fafc; }
            </style>
        </head>
        <body>
            <h1>${title}</h1>
            <div class="meta">Exporté le ${new Date().toLocaleDateString('fr-FR')} à ${new Date().toLocaleTimeString('fr-FR')}</div>
            ${tableClone.outerHTML}
            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(() => window.close(), 500);
                }
            </script>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    showNotification('Génération du fichier d\'impression... 🖨️', 'info');
}