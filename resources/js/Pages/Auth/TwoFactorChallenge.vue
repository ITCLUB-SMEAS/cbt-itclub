<template>
    <Head>
        <title>Two-Factor Login - Aplikasi Ujian Online</title>
    </Head>

    <div class="bg-white shadow border-0 rounded border-light p-4 p-lg-5 w-100 fmxw-500">
        <div class="text-center text-md-center mb-4 mt-md-0">
            <h3>Two-Factor Authentication</h3>
        </div>

        <form @submit.prevent="submit" class="mt-4">
            <div v-if="!useRecovery" class="form-group mb-4">
                <label for="code">Kode Authenticator</label>
                <input id="code" type="text" inputmode="numeric" class="form-control" v-model="form.code" placeholder="123456">
                <div v-if="errors.code" class="alert alert-danger mt-2">
                    {{ errors.code }}
                </div>
            </div>

            <div v-else class="form-group mb-4">
                <label for="recovery_code">Recovery Code</label>
                <input id="recovery_code" type="text" class="form-control" v-model="form.recovery_code" placeholder="xxxx-xxxx">
                <div v-if="errors.recovery_code" class="alert alert-danger mt-2">
                    {{ errors.recovery_code }}
                </div>
            </div>

            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-gray-800">VERIFIKASI</button>
            </div>

            <button type="button" class="btn btn-link p-0" @click="toggleRecovery">
                {{ useRecovery ? 'Gunakan kode authenticator' : 'Gunakan recovery code' }}
            </button>
        </form>
    </div>
</template>

<script>
    import LayoutAuth from '../../Layouts/Auth.vue';

    import {
        Head,
        router
    } from '@inertiajs/vue3';

    import { reactive, ref } from 'vue';

    export default {
        layout: LayoutAuth,

        components: {
            Head,
        },

        props: {
            errors: Object,
        },

        setup() {
            const useRecovery = ref(false);
            const form = reactive({
                code: '',
                recovery_code: '',
            });

            const submit = () => {
                router.post('/two-factor-challenge', useRecovery.value ? {
                    recovery_code: form.recovery_code,
                } : {
                    code: form.code,
                });
            };

            const toggleRecovery = () => {
                useRecovery.value = !useRecovery.value;
            };

            return {
                form,
                useRecovery,
                submit,
                toggleRecovery,
            };
        },
    }
</script>
