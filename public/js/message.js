let timerToCloseMessage = null;

function messageDiv(message, type) {
    return `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>`;
}

function activateMessage(message, type) {
    document.querySelector(".message").innerHTML = messageDiv(message, type);
    document.querySelector(".btn-close").addEventListener("click", e => clearTimeout(timerToCloseMessage))
    timerToCloseMessage = setTimeout(() => document.querySelector(".message .btn-close").click(), 5000)
}

function showError(message) {
    activateMessage(message, "danger");
}

function showSuccess(message) {
    activateMessage(message, "success");
}
