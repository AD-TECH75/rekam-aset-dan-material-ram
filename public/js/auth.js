(() => {
	'use strict';

	document.addEventListener('DOMContentLoaded', () => {
		const wrapper = document.querySelector('.wrapper[data-login-url]');

		// Halaman atur ulang kata sandi tidak punya dua panel
		if (!wrapper) {
			return;
		}

		const loginPanel = wrapper.querySelector('.form-box.login');
		const forgotPanel = wrapper.querySelector('.form-box.forgot');

		const show = (name) => {
			const isForgot = name === 'forgot';

			wrapper.classList.toggle('active', isForgot);
			loginPanel.inert = isForgot;
			forgotPanel.inert = !isForgot;

			document.title = isForgot ? wrapper.dataset.forgotTitle : wrapper.dataset.loginTitle;

			try {
				const target = isForgot ? wrapper.dataset.forgotUrl : wrapper.dataset.loginUrl;
				window.history.replaceState(null, '', new URL(target, window.location.origin).pathname);
			} catch (e) {
				// abaikan: URL tetap, tampilan tetap benar
			}

			const input = (isForgot ? forgotPanel : loginPanel).querySelector('input[type="email"]');

			if (input) {
				input.focus({ preventScroll: true });
			}
		};

		wrapper.querySelectorAll('[data-auth-panel]').forEach((link) => {
			link.addEventListener('click', (event) => {
				// Biarkan klik dengan tombol modifier membuka tautan seperti biasa
				if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
					return;
				}

				event.preventDefault();
				show(link.dataset.authPanel);
			});
		});
	});
})();
