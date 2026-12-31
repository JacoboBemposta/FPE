<div id="rfChat" data-url="{{ route('chatbot') }}" style="position: fixed; right: 1rem; bottom: 1rem; z-index: 1040;">
    <div id="rfChatPanel" class="card shadow mb-2" style="width: min(480px, calc(100vw - 2rem));" hidden>
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold small">Asistente de RedFPE (IA)</span>
            <button type="button" class="btn-close" id="rfChatClose" aria-label="Cerrar"></button>
        </div>
        <div class="card-body small overflow-auto" id="rfChatLog" role="log" aria-live="polite" style="height: min(440px, 60vh);">
            <p class="text-muted">Pregúntame cómo usar RedFPE o sobre los certificados de profesionalidad.@can('solicitar-material') También sobre el material didáctico: qué está hecho, qué falta, cuánto tarda y cómo se revisa.@endcan No escribas datos personales.</p>
        </div>
        <form class="card-footer d-flex gap-2" id="rfChatForm">
            <label for="rfChatInput" class="visually-hidden">Tu pregunta</label>
            <input type="text" id="rfChatInput" class="form-control form-control-sm" maxlength="250" autocomplete="off" placeholder="Escribe tu pregunta" required>
            <button type="submit" class="btn btn-primary btn-sm">Enviar</button>
        </form>
    </div>
    <div class="text-end">
        <button type="button" class="btn btn-primary rounded-pill shadow" id="rfChatToggle" aria-expanded="false" aria-controls="rfChatPanel">
            <i class="fas fa-comments me-1" aria-hidden="true"></i>Ayuda
        </button>
    </div>
</div>
<script src="{{ asset('public/js/chatbot.js?v=3') }}" defer></script>
