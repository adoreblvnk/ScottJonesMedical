/**
 * /public/js/Notifications.js
 * A custom brutalist notification system for Scott Jones Medical.
 */

class NotificationSystem {
    constructor() {
        this.container = document.createElement('div');
        this.container.className = 'notification-container';
        document.body.appendChild(this.container);
    }

    show(message, type = 'success', duration = 4000) {
        const toast = document.createElement('div');
        toast.className = `brutal-toast ${type}`;
        
        toast.innerHTML = `
            <div class="brutal-toast-content">${message}</div>
            <button class="btn-brutal px-2 py-0 ms-3" style="font-size: 0.7rem; box-shadow: 2px 2px 0px var(--color-obsidian);">OK</button>
        `;

        this.container.appendChild(toast);

        const removeToast = () => {
            toast.style.animation = 'fadeOut 0.3s forwards';
            setTimeout(() => toast.remove(), 300);
        };

        const timer = setTimeout(removeToast, duration);

        toast.querySelector('button').addEventListener('click', () => {
            clearTimeout(timer);
            removeToast();
        });
    }

    success(message) { this.show(message, 'success'); }
    error(message) { this.show(message, 'error'); }
    info(message) { this.show(message, 'info'); }
}

export const notifications = new NotificationSystem();
