/**
 * Inventory Management System - Custom JavaScript
 */

// Initialize DataTables
$(function() {
    // Initialize all tables with DataTables
    $('.data-table').DataTable({
        responsive: true,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[0, 'desc']],
        columnDefs: [
            {
                targets: 'no-sort',
                orderable: false
            }
        ],
        language: {
            emptyTable: "No data available in table",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "Showing 0 to 0 of 0 entries",
            lengthMenu: "Show _MENU_ entries"
        }
    });

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
});

/**
 * Confirm deletion
 */
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

/**
 * Format currency
 */
function formatCurrency(value, currency = '$') {
    return currency + parseFloat(value).toFixed(2);
}

/**
 * Validate form
 */
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (form && !form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
        form.classList.add('was-validated');
        return false;
    }
    return true;
}

/**
 * Show loading spinner
 */
function showLoadingSpinner(element) {
    $(element).html('<div class="spinner-border spinner-border-sm me-2"></div>Loading...');
}

/**
 * Hide loading spinner
 */
function hideLoadingSpinner(element, text) {
    $(element).html(text);
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toastHTML = `
        <div class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'warning'} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;

    const toastContainer = document.getElementById('toastContainer') || document.createElement('div');
    if (!document.getElementById('toastContainer')) {
        toastContainer.id = 'toastContainer';
        toastContainer.style.position = 'fixed';
        toastContainer.style.top = '20px';
        toastContainer.style.right = '20px';
        toastContainer.style.zIndex = '9999';
        document.body.appendChild(toastContainer);
    }

    toastContainer.insertAdjacentHTML('beforeend', toastHTML);

    const toastElement = toastContainer.lastElementChild;
    const bsToast = new bootstrap.Toast(toastElement);
    bsToast.show();

    // Remove toast after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

/**
 * AJAX request helper
 */
function ajaxRequest(url, method = 'GET', data = null, callback = null) {
    $.ajax({
        url: url,
        type: method,
        data: data,
        dataType: 'json',
        success: function(response) {
            if (callback) {
                callback(response, true);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            if (callback) {
                callback({error: error}, false);
            }
        }
    });
}

/**
 * Format date
 */
function formatDate(dateString, format = 'Y-m-d H:i:s') {
    const date = new Date(dateString);
    const options = {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    };
    return date.toLocaleString('en-US', options);
}

/**
 * Export table to CSV
 */
function exportTableToCSV(filename, tableId) {
    const table = document.getElementById(tableId);
    let csv = [];
    
    // Add headers
    const headers = [];
    table.querySelectorAll('th').forEach(th => {
        headers.push(th.textContent.trim());
    });
    csv.push(headers.join(','));
    
    // Add rows
    table.querySelectorAll('tbody tr').forEach(tr => {
        const row = [];
        tr.querySelectorAll('td').forEach(td => {
            row.push('"' + td.textContent.trim().replace(/"/g, '""') + '"');
        });
        csv.push(row.join(','));
    });
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || 'export.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

/**
 * Print page
 */
function printPage() {
    window.print();
}

/**
 * Highlight search results
 */
function highlightSearchResults(searchTerm) {
    if (searchTerm === '' || searchTerm.length < 2) return;
    
    const regex = new RegExp('(' + searchTerm + ')', 'gi');
    document.querySelectorAll('td, p, span').forEach(element => {
        element.innerHTML = element.innerHTML.replace(regex, '<mark>$1</mark>');
    });
}

/**
 * Clear form
 */
function clearForm(formId) {
    document.getElementById(formId).reset();
    document.getElementById(formId).classList.remove('was-validated');
}

/**
 * Disable form submission on Enter key except for textarea
 */
$(document).ready(function() {
    $('form').on('keypress', ':input:not(textarea)', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });
});
