/**
 * main.js
 * Purpose: Global JS utilities used across the entire ServeNow project.
 */

// Show Toast Notification
function showToast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerText = message;
    
    container.appendChild(toast);
    
    // Trigger reflow to apply CSS transition
    setTimeout(() => toast.classList.add('show'), 10);

    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Loader Utilities
function showLoader() {
    let loader = document.getElementById('global-loader');
    if (!loader) {
        loader = document.createElement('div');
        loader.id = 'global-loader';
        loader.innerHTML = '<div style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(255,255,255,0.8); z-index:9999; display:flex; justify-content:center; align-items:center;"><h2>Loading...</h2></div>';
        document.body.appendChild(loader);
    }
    loader.style.display = 'flex';
}

function hideLoader() {
    const loader = document.getElementById('global-loader');
    if (loader) loader.style.display = 'none';
}

// Fetch API Wrapper
async function apiCall(url, data = null, method = 'POST') {
    showLoader();
    try {
        const options = {
            method: method,
            headers: {}
        };
        
        if (data && method !== 'GET') {
            options.body = data instanceof FormData ? data : JSON.stringify(data);
            if (!(data instanceof FormData)) {
                options.headers['Content-Type'] = 'application/json';
            }
        }

        const response = await fetch(url, options);
        if (!response.ok) throw new Error('Network response was not ok');
        
        const result = await response.json();
        hideLoader();
        return result;
    } catch (error) {
        hideLoader();
        console.error('API Error:', error);
        showToast('Something went wrong. Please try again.', 'error');
        return { success: false, error: error.message };
    }
}

// Date Formatting Utilities
function formatDate(dateStr) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateStr).toLocaleDateString(undefined, options);
}

function timeAgo(timestamp) {
    const seconds = Math.floor((new Date() - new Date(timestamp)) / 1000);
    
    let interval = seconds / 31536000;
    if (interval > 1) return Math.floor(interval) + " years ago";
    interval = seconds / 2592000;
    if (interval > 1) return Math.floor(interval) + " months ago";
    interval = seconds / 86400;
    if (interval > 1) return Math.floor(interval) + " days ago";
    interval = seconds / 3600;
    if (interval > 1) return Math.floor(interval) + " hours ago";
    interval = seconds / 60;
    if (interval > 1) return Math.floor(interval) + " minutes ago";
    return Math.floor(seconds) + " seconds ago";
}