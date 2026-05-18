<template>
    <Head>
        <title>Keamanan Akun - Aplikasi Ujian Online</title>
    </Head>

    <div class="container-fluid mb-5 mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-shield-alt"></i> Two-Factor Authentication</h5>
                        <hr>

                        <div v-if="$page.props.session.status" class="alert alert-success">
                            {{ statusLabel($page.props.session.status) }}
                        </div>

                        <div v-if="!has_secret" class="alert alert-warning">
                            Akun admin wajib mengaktifkan 2FA sebelum mengakses menu administrasi.
                        </div>

                        <div v-if="has_confirmed" class="alert alert-success">
                            2FA sudah aktif untuk akun ini.
                        </div>

                        <div v-if="!has_secret" class="d-grid">
                            <button type="button" class="btn btn-primary" @click="enableTwoFactor">
                                <i class="fa fa-lock me-2"></i> Aktifkan 2FA
                            </button>
                        </div>

                        <div v-else-if="!has_confirmed">
                            <p class="mb-3">Scan QR berikut dengan aplikasi authenticator, lalu masukkan kode 6 digit.</p>
                            <div class="mb-4 text-center">
                                <img :src="`data:image/svg+xml;base64,${qr_svg}`" alt="QR Code 2FA" class="img-fluid border rounded p-3 bg-white">
                            </div>

                            <form @submit.prevent="confirmTwoFactor">
                                <div class="mb-3">
                                    <label>Kode Authenticator</label>
                                    <input type="text" inputmode="numeric" class="form-control" v-model="form.code" placeholder="123456">
                                    <div v-if="errors.code" class="alert alert-danger mt-2">{{ errors.code }}</div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-check me-2"></i> Konfirmasi 2FA
                                </button>
                            </form>
                        </div>

                        <div v-else>
                            <h6>Kode Recovery</h6>
                            <div class="row">
                                <div v-for="code in recovery_codes" :key="code" class="col-md-6 mb-2">
                                    <code class="d-block p-2 bg-gray-100 rounded">{{ code }}</code>
                                </div>
                            </div>
                            <small class="text-muted">Simpan kode recovery di tempat aman untuk akses darurat.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    import LayoutAdmin from '../../../Layouts/Admin.vue';

    import {
        Head,
        router
    } from '@inertiajs/vue3';

    import { reactive } from 'vue';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
        },

        props: {
            has_secret: Boolean,
            has_confirmed: Boolean,
            qr_svg: String,
            recovery_codes: Array,
            errors: Object,
        },

        setup() {
            const form = reactive({
                code: '',
            });

            const enableTwoFactor = () => {
                router.post('/user/two-factor-authentication', {}, {
                    preserveScroll: true,
                    onSuccess: () => router.reload(),
                });
            };

            const confirmTwoFactor = () => {
                router.post('/user/confirmed-two-factor-authentication', {
                    code: form.code,
                }, {
                    preserveScroll: true,
                    onSuccess: () => router.reload(),
                });
            };

            const statusLabel = (status) => {
                const labels = {
                    'two-factor-authentication-enabled': '2FA dibuat. Scan QR dan konfirmasi kode untuk menyelesaikan aktivasi.',
                    'two-factor-authentication-confirmed': '2FA berhasil dikonfirmasi.',
                    'password-confirmed': 'Password berhasil dikonfirmasi.',
                };

                return labels[status] || status;
            };

            return {
                form,
                enableTwoFactor,
                confirmTwoFactor,
                statusLabel,
            };
        },
    }
</script>
