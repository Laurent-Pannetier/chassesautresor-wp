/**
 * Inline edits, registration switch and purchase print on the account pages.
 */
(function () {
    const root = document.querySelector(".account-profile");
    if (!root && !document.querySelector("[data-account-print]")) {
        return;
    }

    const config = window.accountProfile || {};

    document.querySelectorAll("[data-account-print]").forEach(function (button) {
        button.addEventListener("click", function () {
            window.print();
        });
    });

    if (!root) {
        return;
    }

    function block(name) {
        return {
            view: root.querySelector('[data-profile-view="' + name + '"]'),
            form: root.querySelector('[data-profile-form="' + name + '"]'),
            edit: root.querySelector('[data-profile-edit="' + name + '"]'),
            cancel: root.querySelector('[data-profile-cancel="' + name + '"]')
        };
    }

    function focusField(form) {
        if (!form) {
            return;
        }
        const field = form.querySelector("input:not([type='hidden'])");
        if (field) {
            field.focus();
        }
    }

    function openBlock(name) {
        const parts = block(name);
        if (!parts.form || !parts.view) {
            return;
        }
        parts.view.hidden = true;
        parts.form.hidden = false;
        focusField(parts.form);
    }

    function closeBlock(name) {
        const parts = block(name);
        if (!parts.form || !parts.view) {
            return;
        }
        parts.form.hidden = true;
        parts.view.hidden = false;
        if (parts.edit) {
            parts.edit.focus();
        }
    }

    ["pseudo", "email", "password"].forEach(function (name) {
        const parts = block(name);
        if (parts.edit) {
            parts.edit.addEventListener("click", function () {
                openBlock(name);
            });
        }
        if (parts.cancel) {
            parts.cancel.addEventListener("click", function () {
                closeBlock(name);
            });
        }
        if (parts.form && !parts.form.hidden) {
            focusField(parts.form);
        }
    });

    root.addEventListener("keydown", function (event) {
        if (event.key !== "Escape") {
            return;
        }
        ["pseudo", "email", "password"].forEach(function (name) {
            const parts = block(name);
            if (parts.form && !parts.form.hidden) {
                event.preventDefault();
                closeBlock(name);
            }
        });
    });

    const toggle = document.getElementById("account-notify-switch");
    const status = document.getElementById("account-notify-status");
    if (!toggle) {
        return;
    }

    toggle.addEventListener("click", function () {
        const previous = toggle.getAttribute("aria-checked") === "true";
        const next = !previous;
        toggle.setAttribute("aria-checked", next ? "true" : "false");
        toggle.disabled = true;
        if (status) {
            status.textContent = "";
        }

        const body = new FormData();
        body.append("action", "cat_registration_notify_toggle");
        body.append("nonce", config.notifyNonce || "");
        body.append("wanted", next ? "1" : "0");

        fetch(config.ajaxUrl || window.ajaxurl, {
            method: "POST",
            body: body,
            credentials: "same-origin"
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    throw new Error("save failed");
                }
                const wanted = !!(data.data && data.data.wanted);
                toggle.setAttribute("aria-checked", wanted ? "true" : "false");
                if (status) {
                    status.textContent = config.saved || "";
                    status.classList.remove("is-error");
                    status.classList.add("is-success");
                }
            })
            .catch(function () {
                toggle.setAttribute("aria-checked", previous ? "true" : "false");
                if (status) {
                    status.textContent = config.error || "";
                    status.classList.remove("is-success");
                    status.classList.add("is-error");
                }
            })
            .finally(function () {
                toggle.disabled = false;
            });
    });
})();
