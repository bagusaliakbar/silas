import { reactive } from 'vue';

const toastState = reactive({
    id: 0,
    message: '',
    type: 'success', // 'success' | 'error'
});

export function useToast() {
    const show = (message, type = 'success') => {
        if (!message) return;
        toastState.id += 1;
        toastState.message = message;
        toastState.type = type;
    };

    const success = (message) => show(message, 'success');
    const error = (message) => show(message, 'error');

    return {
        state: toastState,
        show,
        success,
        error,
    };
}
