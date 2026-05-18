<template>
    <div v-if="enabled" class="mb-4">
        <div ref="container"></div>
        <div v-if="error" class="alert alert-danger mt-2">
            {{ error }}
        </div>
    </div>
</template>

<script setup>
    import { onBeforeUnmount, onMounted, ref } from 'vue';

    const props = defineProps({
        enabled: {
            type: Boolean,
            default: false,
        },
        siteKey: {
            type: String,
            default: '',
        },
        action: {
            type: String,
            required: true,
        },
        error: {
            type: String,
            default: '',
        },
        modelValue: {
            type: String,
            default: '',
        },
    });

    const emit = defineEmits(['update:modelValue']);

    const container = ref(null);
    const widgetId = ref(null);
    let turnstileScriptPromise = window.__turnstileScriptPromise || null;

    const loadTurnstileScript = () => {
        if (window.turnstile) {
            return Promise.resolve();
        }

        if (turnstileScriptPromise) {
            return turnstileScriptPromise;
        }

        turnstileScriptPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');

            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
            script.async = true;
            script.defer = true;
            script.onload = resolve;
            script.onerror = reject;

            document.head.appendChild(script);
        });

        window.__turnstileScriptPromise = turnstileScriptPromise;

        return turnstileScriptPromise;
    };

    const renderWidget = () => {
        if (! props.enabled || ! props.siteKey || ! container.value || ! window.turnstile || widgetId.value !== null) {
            return;
        }

        widgetId.value = window.turnstile.render(container.value, {
            sitekey: props.siteKey,
            action: props.action,
            callback: token => emit('update:modelValue', token),
            'expired-callback': () => emit('update:modelValue', ''),
            'error-callback': () => emit('update:modelValue', ''),
        });
    };

    const reset = () => {
        emit('update:modelValue', '');

        if (window.turnstile && widgetId.value !== null) {
            window.turnstile.reset(widgetId.value);
        }
    };

    defineExpose({
        reset,
    });

    onMounted(async () => {
        if (! props.enabled || ! props.siteKey) {
            return;
        }

        await loadTurnstileScript();
        renderWidget();
    });

    onBeforeUnmount(() => {
        if (window.turnstile && widgetId.value !== null) {
            window.turnstile.remove(widgetId.value);
        }
    });
</script>
