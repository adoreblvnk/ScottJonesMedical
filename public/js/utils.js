// /public/js/utils.js

/**
 * A simple wrapper for fetch to standardize API calls.
 * @param {string} url - The URL to fetch.
 * @param {string} method - The HTTP method (e.g., 'POST', 'GET').
 * @param {object} [body=null] - The request body for POST/PUT requests.
 * @returns {Promise<object>} - The JSON response from the server.
 */
export async function api(url, method, body = null) {
    const options = {
        method,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
        }
        
    };

    if (body) {
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);
    if (!response.ok) {
        const errorData = await response.json().catch(() => ({ message: 'An unknown error occurred' }));
        throw new Error(errorData.message || `HTTP error! status: ${response.status}`);
    }
    return response.json();
}

/**
 * Formats a date string into a consistent, readable format.
 * @param {string} dateString - The ISO date string to format.
 * @returns {string} - The formatted date string (e.g., "Tue, 01 Apr, 2025, 10:00").
 */
export function formatDate(dateString) {
    const options = { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false };
    return new Date(dateString).toLocaleDateString('en-GB', options);
}

export function togglePassword(id) {
    const input = document.getElementById(id);
    if (!input) {
        return;
    }
    const btn = input.nextElementSibling;
    if (input.type === 'password') {
        input.type = 'text';
        if (btn) {
            btn.textContent = 'Hide';
        }
    } else {
        input.type = 'password';
        if (btn) {
            btn.textContent = 'Show';
        }
    }
}
