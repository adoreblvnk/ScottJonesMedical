/**
 * /public/js/Modals.js
 * A custom brutalist modal system for Scott Jones Medical.
 */

class ModalSystem {
    confirm(message, onConfirm) {
        const backdrop = document.createElement('div');
        backdrop.className = 'brutal-modal-backdrop';
        
        backdrop.innerHTML = `
            <div class="brutal-modal-card">
                <h2 class="font-display mb-3">Confirmation</h2>
                <p class="font-body fs-4 mb-5">${message}</p>
                <div class="d-flex justify-content-center gap-3">
                    <button id="modal-confirm" class="btn-brutal btn-brutal-primary px-4">Yes, Proceed</button>
                    <button id="modal-cancel" class="btn-brutal px-4">Cancel</button>
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);

        const close = () => {
            backdrop.style.opacity = '0';
            setTimeout(() => backdrop.remove(), 200);
        };

        backdrop.querySelector('#modal-confirm').addEventListener('click', () => {
            onConfirm();
            close();
        });

        backdrop.querySelector('#modal-cancel').addEventListener('click', close);
        
        // Close on backdrop click
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) close();
        });
    }

    info(title, message) {
        const backdrop = document.createElement('div');
        backdrop.className = 'brutal-modal-backdrop';
        
        // Format the message to support newlines if it's text
        const formattedMessage = message.replace(/\n/g, '<br>');

        backdrop.innerHTML = `
            <div class="brutal-modal-card">
                <h2 class="font-display mb-3 text-accent">${title}</h2>
                <p class="font-body fs-4 mb-5 text-start">${formattedMessage}</p>
                <div class="d-flex justify-content-center">
                    <button id="modal-ok" class="btn-brutal btn-brutal-primary px-5">Close</button>
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);

        const close = () => {
            backdrop.style.opacity = '0';
            setTimeout(() => backdrop.remove(), 200);
        };

        backdrop.querySelector('#modal-ok').addEventListener('click', close);
        
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) close();
        });
    }
}

export const modals = new ModalSystem();
