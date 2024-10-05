@props(['type'])
<div class="toast show text-bg-{{ $type }}" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="{{ $type === 'success' ? 'true' : 'false' }}">
    <div class="d-flex">
        <div class="toast-body">{{ $slot }}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="{{ __('Close') }}"></button>
    </div>
</div>
