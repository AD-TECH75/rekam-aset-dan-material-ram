(() => {
    const wrapper = document.querySelector('.wrapper');
    if (!wrapper) {
        return;
    }

    const loginBox = wrapper.querySelector('.form-box.login');
    const forgotBox = wrapper.querySelector('.form-box.forgot');
    const forgotLink = wrapper.querySelector('.forgot-link');
    const loginLink = wrapper.querySelector('.login-link');

    if (!loginBox || !forgotBox) {
        return;
    }

    const switchPanel = (target) => {
        const showForgot = target === 'forgot';

        wrapper.classList.toggle('active', showForgot);

        if (showForgot) {
            loginBox.setAttribute('inert', '');
            forgotBox.removeAttribute('inert');
        } else {
            forgotBox.setAttribute('inert', '');
            loginBox.removeAttribute('inert');
        }

        const nextUrl = showForgot ? wrapper.dataset.forgotUrl : wrapper.dataset.loginUrl;
        const nextTitle = showForgot ? wrapper.dataset.forgotTitle : wrapper.dataset.loginTitle;

        if (nextUrl && window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', nextUrl);
        }

        if (nextTitle) {
            document.title = nextTitle;
        }

        const activeBox = showForgot ? forgotBox : loginBox;
        const firstInput = activeBox.querySelector('input:not([type="hidden"])');
        if (firstInput) {
            firstInput.focus();
        }
    };

    if (forgotLink) {
        forgotLink.addEventListener('click', (event) => {
            event.preventDefault();
            switchPanel('forgot');
        });
    }

    if (loginLink) {
        loginLink.addEventListener('click', (event) => {
            event.preventDefault();
            switchPanel('login');
        });
    }
})();
