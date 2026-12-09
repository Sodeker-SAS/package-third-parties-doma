// resources/js/Composables/useAlert.js
import Swal from "sweetalert2";

export function useAlert() {
    /**
     * Muestra un Swal.fire con soporte para:
     * showAlert('success', 'Título', 'Texto', 2500)
     * showAlert('success', 'Título', 'Texto', '', 1500)  // footer vacío, timer 1500 ms
     * showAlert({ icon: 'success', title: 'Título', text: 'Texto', timer: 2500 })
     */

    // Muestra Alerta estándar
    // Soporta: showAlert(icon, title, text, timer), showAlert(icon, title, text, footer, timer), o showAlert({ ... })
    const showAlert = (iconOrOptions, title, text, timer = 2500) => {
        let options = {};

        if (typeof iconOrOptions === "object") {
            // Se pasó un objeto
            options = iconOrOptions;
        } else if (arguments.length >= 5) {
            // 5 argumentos: icon, title, text, footer, timer
            options = {
                icon: iconOrOptions,
                title,
                text,
                footer: arguments[3],
                timer: arguments[4],
            };
        } else {
            // 4 argumentos: icon, title, text, timer
            options = { icon: iconOrOptions, title, text, timer };
        }

        const showConfirmButton = options.showConfirmButton ?? false;
        const rawTimer = options.timer;
        const timerMs = showConfirmButton
            ? undefined
            : (typeof rawTimer === "number" && rawTimer > 0 ? rawTimer : 2500);

        const swalOptions = {
            icon: options.icon || "info",
            title: options.title || "",
            text: options.text || "",
            timer: timerMs,
            showConfirmButton,
            confirmButtonText: options.confirmButtonText || (showConfirmButton ? "OK" : undefined),
            confirmButtonColor: options.confirmButtonColor || (showConfirmButton ? "#3085d6" : undefined),
            timerProgressBar: !!timerMs,
            returnFocus: options.returnFocus ?? true,
            didOpen: () => {
                Swal.hideLoading();
            },
        };
        if (options.footer != null) {
            swalOptions.footer = options.footer;
        }
        Swal.hideLoading();
        return Swal.fire(swalOptions);
    };

    // Muestra Alerta de advertencia con botón OK
    const showWarning = (
        title = "¡Atención!",
        text = "Revise la información ingresada.",
        timer = 2500
    ) => {
        Swal.hideLoading();
        return Swal.fire({
            icon: "warning",
            title,
            text,
            confirmButtonText: "OK",
            confirmButtonColor: "#3085d6",
            timer,
            timerProgressBar: true,
            didOpen: () => {
                Swal.hideLoading();
            },
        });
    };

    // Muestra Alerta flotante tipo toast
    const showToast = (
        iconOrOptions,
        title,
        position = "top-end",
        timer = 2000
    ) => {
        let options = {};

        if (typeof iconOrOptions === "object") {
            options = iconOrOptions;
        } else {
            options = { icon: iconOrOptions, title, position, timer };
        }

        return Swal.fire({
            icon: options.icon || "info",
            title: options.title || "",
            toast: true,
            position: options.position || "top-end",
            timer: options.timer || 2000,
            showConfirmButton: false,
            timerProgressBar: true,
        });
    };

    // Muestra Alerta de confirmación con botones
    const showConfirm = async (
        icon = "warning",
        title = "¡Alerta!",
        text = "¿Confirma?",
        confirmButtonText = "Sí, continuar"
    ) => {
        // Swal es un singleton: si venimos de un showLoading(), el estado de carga
        // sigue activo y pinta el botón de confirmar como spinner en vez del texto.
        Swal.hideLoading();

        const result = await Swal.fire({
            icon,
            title,
            text,
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: confirmButtonText,
            cancelButtonText: "Cancelar",
            didOpen: () => {
                Swal.hideLoading();
            },
        });
        return result.isConfirmed; // 👈 devuelve true o false
    };

    // Muestra Alerta de carga/espera (cerrar con loadingAlert.close() o closeLoading())
    const showLoading = (title = "Cargando...", text = "Por favor espera") => {
        Swal.fire({
            title,
            text,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            },
        });
        return {
            close: () => {
                Swal.hideLoading();
                Swal.close();
            },
        };
    };

    const closeLoading = () => {
        Swal.hideLoading();
        if (Swal.isVisible()) {
            Swal.close();
        }
    };

    // Muestra Alerta de funcionalidad en mantenimiento (reutilizable).
    // SweetAlert2 no trae ícono de mantenimiento: se usa el círculo nativo (info)
    // con un SVG de herramientas que hereda color/animación como "!", "i" o "?".
    const showMaintenance = (
        title = "En mantenimiento",
        text = "Esta funcionalidad no está disponible temporalmente. Intente más tarde.",
        timer = 3500
    ) => {
        Swal.hideLoading();
        return Swal.fire({
            icon: "info",
            iconHtml:
                '<svg class="swal2-maintenance-glyph" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
                '<path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>' +
                "</svg>",
            customClass: {
                icon: "swal2-maintenance-icon",
            },
            title,
            text,
            showConfirmButton: false,
            timer,
            timerProgressBar: true,
            allowOutsideClick: true,
            allowEscapeKey: true,
            didOpen: () => {
                Swal.hideLoading();
            },
        });
    };

    return { showAlert, showToast, showConfirm, showLoading, closeLoading, showWarning, showMaintenance };
}
