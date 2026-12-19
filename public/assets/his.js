"use strict";

document.addEventListener("click", (event) => {
    const printButton = event.target.closest("[data-print]");
    if (printButton) {
        window.print();
    }

    const accountButton = event.target.closest("[data-account]");
    if (accountButton) {
        const email = document.querySelector("#login-email");
        email.value = accountButton.dataset.account;
        document.querySelector("#login-password").focus();
    }
});
