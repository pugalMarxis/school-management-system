/**
 * EduManage Core System Client-Side Interaction Logic Engine
 * Handles Navigation Mechanics, Mobile Drawer Backdrop, Alert Decay, and Form Validations
 */

document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    // 1. Initialize Layout Viewport Components
    const wrapper = document.getElementById("wrapper");
    const sidebarToggle = document.getElementById("menu-toggle");
    const sidebarBackdrop = document.getElementById("sidebar-backdrop");

    if (sidebarToggle && wrapper) {
        sidebarToggle.addEventListener("click", function (event) {
            event.preventDefault();
            wrapper.classList.toggle("toggled");
        });
    }

    if (sidebarBackdrop && wrapper) {
        sidebarBackdrop.addEventListener("click", function () {
            wrapper.classList.remove("toggled");
        });
    }

    // 2. Automated Alert & Toast Notification Decay Engine
    const statusAlerts = document.querySelectorAll(".alert-dismissible");
    statusAlerts.forEach(function (alert) {
        setTimeout(function () {
            if (typeof bootstrap !== "undefined" && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(alert).close();
            } else {
                alert.style.transition = "opacity 0.5s ease";
                alert.style.opacity = "0";
                setTimeout(() => alert.remove(), 500);
            }
        }, 4500);
    });

    // 3. Client-Side Form Validation Listener Setup
    const transactionalForms = document.querySelectorAll(".needs-validation");
    Array.prototype.slice.call(transactionalForms).forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add("was-validated");
        }, false);
    });

    // 4. Global Action Confirmation Helper Utility
    const dangerousActions = document.querySelectorAll(".confirm-action");
    dangerousActions.forEach(function (element) {
        element.addEventListener("click", function (event) {
            const warningPrompt = this.getAttribute("data-confirm-text") || "Are you sure you want to proceed?";
            if (!confirm(warningPrompt)) {
                event.preventDefault();
            }
        });
    });
});