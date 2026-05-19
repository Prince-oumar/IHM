/**
 * Script principal pour le système de suivi scolaire
 */

// Fonction pour initialiser le système
document.addEventListener('DOMContentLoaded', function() {
    console.log('Système de suivi scolaire initialisé');
    
    // Initialiser les tooltips
    initTooltips();
    
    // Initialiser les confirmations de suppression
    initDeleteConfirmations();
    
    // Initialiser la validation des formulaires
    initFormValidation();
    
    // Initialiser la détection de connexion
    initConnectionDetection();
    
    // Initialiser les filtres de table
    initTableFilters();
});

/**
 * Initialiser les tooltips
 */
function initTooltips() {
    const tooltips = document.querySelectorAll('[title]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            // Créer l'infobulle
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.title;
            
            // Positionner l'infobulle
            const rect = this.getBoundingClientRect();
            tooltip.style.position = 'absolute';
            tooltip.style.top = (rect.top - 40) + 'px';
            tooltip.style.left = rect.left + 'px';
            tooltip.style.zIndex = '1000';
            
            // Style de l'infobulle
            tooltip.style.background = '#333';
            tooltip.style.color = 'white';
            tooltip.style.padding = '5px 10px';
            tooltip.style.borderRadius = '4px';
            tooltip.style.fontSize = '12px';
            
            document.body.appendChild(tooltip);
            
            // Supprimer l'infobulle quand la souris quitte
            this.addEventListener('mouseleave', function() {
                tooltip.remove();
            });
        });
    });
}

/**
 * Initialiser les confirmations de suppression
 */
function initDeleteConfirmations() {
    const deleteLinks = document.querySelectorAll('a[href*="supprimer"], .btn-danger[onclick*="confirm"]');
    
    deleteLinks.forEach(link => {
        // Si le lien n'a pas déjà un gestionnaire onclick
        if (!link.onclick) {
            link.addEventListener('click', function(e) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ? Cette action est irréversible.')) {
                    e.preventDefault();
                    return false;
                }
            });
        }
    });
}

/**
 * Initialiser la validation des formulaires
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[needs-validation]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            
            inputs.forEach(input => {
                // Réinitialiser le style d'erreur
                input.classList.remove('error');
                
                if (!input.value.trim()) {
                    isValid = false;
                    input.classList.add('error');
                    
                    // Ajouter un message d'erreur
                    if (!input.nextElementSibling || !input.nextElementSibling.classList.contains('error-message')) {
                        const errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.textContent = 'Ce champ est obligatoire';
                        errorMsg.style.color = '#e74c3c';
                        errorMsg.style.fontSize = '0.875rem';
                        errorMsg.style.marginTop = '0.25rem';
                        input.parentNode.insertBefore(errorMsg, input.nextSibling);
                    }
                } else {
                    // Supprimer le message d'erreur s'il existe
                    const errorMsg = input.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('error-message')) {
                        errorMsg.remove();
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires.');
            }
        });
    });
}

/**
 * Détection de la connexion internet
 */
function initConnectionDetection() {
    // Vérifier l'état initial
    if (!navigator.onLine) {
        showOfflineWarning();
    }
    
    // Écouter les changements de connexion
    window.addEventListener('online', function() {
        hideOfflineWarning();
        showNotification('Connexion rétablie', 'success');
        synchroniserDonneesHorsLigne();
    });
    
    window.addEventListener('offline', function() {
        showOfflineWarning();
        showNotification('Mode hors ligne activé', 'warning');
    });
}

/**
 * Afficher l'avertissement hors ligne
 */
function showOfflineWarning() {
    // Créer la bannière si elle n'existe pas
    if (!document.getElementById('offline-warning')) {
        const warning = document.createElement('div');
        warning.id = 'offline-warning';
        warning.innerHTML = `
            <div style="background: #f39c12; color: white; padding: 10px; text-align: center;">
                ⚠️ Mode hors ligne - Les données seront sauvegardées localement
            </div>
        `;
        document.body.insertBefore(warning, document.body.firstChild);
    }
}

/**
 * Masquer l'avertissement hors ligne
 */
function hideOfflineWarning() {
    const warning = document.getElementById('offline-warning');
    if (warning) {
        warning.remove();
    }
}

/**
 * Synchroniser les données hors ligne
 */
function synchroniserDonneesHorsLigne() {
    // Récupérer les données sauvegardées localement
    const donneesHorsLigne = localStorage.getItem('donnees_hors_ligne');
    
    if (donneesHorsLigne) {
        try {
            const donnees = JSON.parse(donneesHorsLigne);
            
            // Envoyer les données au serveur
            fetch('/api/synchroniser', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(donnees)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Vider le stockage local
                    localStorage.removeItem('donnees_hors_ligne');
                    showNotification('Synchronisation réussie', 'success');
                }
            })
            .catch(error => {
                console.error('Erreur de synchronisation:', error);
            });
            
        } catch (error) {
            console.error('Erreur lors du traitement des données:', error);
        }
    }
}

/**
 * Afficher une notification
 */
function showNotification(message, type = 'info') {
    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div>${message}</div>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    // Style de la notification
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem;
        background: ${type === 'success' ? '#27ae60' : 
                    type === 'error' ? '#e74c3c' : 
                    type === 'warning' ? '#f39c12' : '#3498db'};
        color: white;
        border-radius: 4px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        z-index: 10000;
        display: flex;
        justify-content: space-between;
        align-items: center;
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
    `;
    
    // Style du bouton de fermeture
    notification.querySelector('button').style.cssText = `
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0 0.5rem;
    `;
    
    // Ajouter l'animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    
    // Ajouter la notification au document
    document.body.appendChild(notification);
    
    // Supprimer automatiquement après 5 secondes
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

/**
 * Initialiser les filtres de table
 */
function initTableFilters() {
    const filterInputs = document.querySelectorAll('.table-filter');
    
    filterInputs.forEach(input => {
        input.addEventListener('keyup', function() {
            const filterValue = this.value.toLowerCase();
            const tableId = this.getAttribute('data-table');
            const table = document.getElementById(tableId);
            
            if (table) {
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(filterValue) ? '' : 'none';
                });
            }
        });
    });
}

/**
 * Exporter un tableau en CSV
 */
function exportToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    
    if (!table) {
        showNotification('Tableau non trouvé', 'error');
        return;
    }
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const rowData = [];
        const cells = row.querySelectorAll('th, td');
        
        cells.forEach(cell => {
            // Exclure les cellules avec des boutons
            if (!cell.querySelector('button') && !cell.querySelector('a.btn')) {
                let cellText = cell.textContent.trim();
                
                // Échapper les guillemets
                cellText = cellText.replace(/"/g, '""');
                
                // Mettre entre guillemets si nécessaire
                if (cellText.includes(',') || cellText.includes('"') || cellText.includes('\n')) {
                    cellText = `"${cellText}"`;
                }
                
                rowData.push(cellText);
            }
        });
        
        if (rowData.length > 0) {
            csv.push(rowData.join(','));
        }
    });
    
    if (csv.length === 0) {
        showNotification('Aucune donnée à exporter', 'warning');
        return;
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    link.style.display = 'none';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    
    showNotification('Export CSV terminé', 'success');
}

/**
 * Exporter un tableau en PDF - CORRIGÉ
 */
function exportToPDF(tableId, title = 'Export') {
    const table = document.getElementById(tableId);
    
    if (!table) {
        showNotification('Tableau non trouvé', 'error');
        return;
    }
    
    try {
        // Ouvrir une nouvelle fenêtre avec le tableau
        const printWindow = window.open('', '_blank');
        if (!printWindow) {
            showNotification('Veuillez autoriser les popups pour l\'export PDF', 'warning');
            return;
        }
        
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
                <head>
                    <title>${title}</title>
                    <meta charset="UTF-8">
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1 { color: #2c3e50; }
                        .date { color: #7f8c8d; margin-bottom: 20px; }
                        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #4a6491; color: white; }
                        tr:nth-child(even) { background-color: #f9f9f9; }
                        .no-print { display: none; }
                        @media print {
                            .no-print { display: none; }
                            button { display: none; }
                        }
                    </style>
                </head>
                <body>
                    <h1>${title}</h1>
                    <div class="date">Exporté le ${new Date().toLocaleDateString('fr-FR')}</div>
                    ${table.outerHTML}
                    <script>
                        window.onload = function() {
                            setTimeout(function() {
                                window.print();
                                setTimeout(function() { window.close(); }, 1000);
                            }, 500);
                        }
                    </script>
                </body>
            </html>
        `);
        printWindow.document.close();
        showNotification('Préparation du PDF...', 'info');
    } catch (error) {
        console.error('Erreur export PDF:', error);
        showNotification('Erreur lors de l\'export PDF', 'error');
    }
}

/**
 * Calculer des statistiques sur un tableau de notes
 */
function calculerStatistiquesNotes(notes) {
    if (!notes || notes.length === 0) {
        return {
            moyenne: 0,
            min: 0,
            max: 0,
            total: 0
        };
    }
    
    const somme = notes.reduce((a, b) => a + b, 0);
    const moyenne = somme / notes.length;
    const min = Math.min(...notes);
    const max = Math.max(...notes);
    
    return {
        moyenne: moyenne.toFixed(2),
        min: min.toFixed(2),
        max: max.toFixed(2),
        total: notes.length
    };
}

/**
 * Formater une date
 */
function formatDate(dateString, format = 'fr-FR') {
    if (!dateString) return '';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString(format, {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    } catch (error) {
        return dateString;
    }
}

/**
 * Gérer le mode sombre/clair
 */
function toggleDarkMode() {
    const body = document.body;
    const isDark = body.classList.contains('dark-mode');
    
    if (isDark) {
        body.classList.remove('dark-mode');
        localStorage.setItem('darkMode', 'false');
        showNotification('Mode clair activé', 'info');
    } else {
        body.classList.add('dark-mode');
        localStorage.setItem('darkMode', 'true');
        showNotification('Mode sombre activé', 'info');
    }
}

/**
 * Vérifier et appliquer le mode sombre
 */
function checkDarkMode() {
    const darkMode = localStorage.getItem('darkMode');
    
    if (darkMode === 'true') {
        document.body.classList.add('dark-mode');
    }
}

/**
 * Filtrer les évaluations par type
 */
function filterEvaluations() {
    const filterType = document.getElementById('filterType');
    if (!filterType) return;
    
    const type = filterType.value;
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
 * Confirmation pour action globale
 */
function confirmGlobalAction(message) {
    return confirm(message || 'Êtes-vous sûr de vouloir effectuer cette action ?');
}

// Appliquer le mode sombre au chargement
checkDarkMode();