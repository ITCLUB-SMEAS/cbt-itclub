<template>
    <Head>
        <title>Local Server - Aplikasi Ujian Online</title>
    </Head>

    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-12 col-xl-4 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-body">
                        <h5><i class="fa fa-server"></i> Status Server Lokal</h5>
                        <hr>
                        <div class="mb-3">
                            <div class="text-gray-500">Mode</div>
                            <div class="fw-bold">{{ status.mode === 'local' ? 'Local / LAN' : 'Cloud' }}</div>
                        </div>
                        <div class="mb-3">
                            <div class="text-gray-500">Kode Lokasi</div>
                            <div class="fw-bold">{{ status.site_code }}</div>
                        </div>
                        <div class="mb-3">
                            <div class="text-gray-500">Storage Snapshot</div>
                            <div class="fw-bold">{{ status.snapshot_disk }}:{{ status.snapshot_path }}</div>
                        </div>
                        <div :class="status.ready_for_lan ? 'alert-success' : 'alert-warning'" class="alert border-0 mb-0">
                            {{ status.ready_for_lan ? 'Siap dipakai untuk operasional LAN.' : 'Mode cloud aktif. Ubah LOCAL_SERVER_MODE=local untuk server sekolah.' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <h5><i class="fa fa-box-archive"></i> Paket Sinkronisasi Ujian</h5>
                                <p class="text-gray-500 mb-0">
                                    Paket berisi kelas, mapel, siswa, ujian, soal, sesi, dan peserta sesi untuk disiapkan di server LAN.
                                </p>
                            </div>
                            <button type="button" class="btn btn-primary border-0 shadow" :disabled="packageForm.processing" @click="createSnapshot">
                                <i class="fa fa-sync-alt"></i> Buat Paket
                            </button>
                        </div>
                        <hr>
                        <div v-if="$page.props.session?.success" class="alert alert-success border-0">
                            {{ $page.props.session.success }}
                        </div>
                        <div v-if="!status.student_passwords_included" class="alert alert-info border-0">
                            Password siswa tidak dimasukkan ke paket. Aktifkan hanya jika server lokal perlu bootstrap login siswa dari snapshot.
                        </div>
                        <div class="row mb-4">
                            <div class="col-12 col-lg-6 mb-3 mb-lg-0">
                                <div class="border rounded p-3 h-100">
                                    <div class="fw-bold mb-2">Export Hasil Lokal</div>
                                    <p class="text-gray-500 mb-3">
                                        Dipakai di server LAN setelah ujian selesai untuk membuat paket nilai, jawaban, dan pelanggaran.
                                    </p>
                                    <button type="button" class="btn btn-success border-0 shadow" :disabled="resultExportForm.processing" @click="exportResults">
                                        <i class="fa fa-file-export"></i> Buat Paket Hasil
                                    </button>
                                </div>
                            </div>
                            <div class="col-12 col-lg-6">
                                <form class="border rounded p-3 h-100" @submit.prevent="importResults">
                                    <div class="fw-bold mb-2">Import ke Server Pusat</div>
                                    <input type="file" class="form-control mb-2" accept="application/json,.json" @change="selectResultFile">
                                    <div v-if="errors?.file" class="alert alert-danger py-2">
                                        {{ errors.file }}
                                    </div>
                                    <button type="submit" class="btn btn-info border-0 shadow" :disabled="importForm.processing || !importForm.file">
                                        <i class="fa fa-file-import"></i> Import Hasil
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div v-if="snapshots.length > 0" class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>File</th>
                                        <th>Data</th>
                                        <th>Dibuat Oleh</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="snapshot in snapshots" :key="snapshot.id">
                                        <td>{{ snapshot.filename }}</td>
                                        <td>
                                            <span class="badge bg-info me-1">Ujian {{ snapshot.manifest?.counts?.exams || 0 }}</span>
                                            <span class="badge bg-secondary me-1">Siswa {{ snapshot.manifest?.counts?.students || 0 }}</span>
                                            <span class="badge bg-tertiary">Soal {{ snapshot.manifest?.counts?.questions || 0 }}</span>
                                        </td>
                                        <td>{{ snapshot.generated_by || '-' }}</td>
                                        <td>{{ statusLabel(snapshot.status) }}</td>
                                        <td>
                                            <a v-if="snapshot.download_url" :href="snapshot.download_url" class="btn btn-sm btn-success">
                                                Download
                                            </a>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="alert alert-secondary border-0 mb-0">
                            Belum ada paket sinkronisasi.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutAdmin from '../../../Layouts/Admin.vue';
import { Head, useForm } from '@inertiajs/vue3';

export default {
    layout: LayoutAdmin,

    components: {
        Head,
    },

    props: {
        errors: Object,
        status: Object,
        snapshots: Array,
    },

    setup() {
        const packageForm = useForm({});
        const resultExportForm = useForm({});
        const importForm = useForm({
            file: null,
        });

        const createSnapshot = () => {
            packageForm.post('/admin/local-server/snapshots', {
                preserveScroll: true,
            });
        };

        const exportResults = () => {
            resultExportForm.post('/admin/local-server/results/export', {
                preserveScroll: true,
            });
        };

        const importResults = () => {
            importForm.post('/admin/local-server/results/import', {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => importForm.reset('file'),
            });
        };

        const selectResultFile = (event) => {
            importForm.file = event.target.files[0] || null;
        };

        const statusLabel = (status) => {
            if (status === 'ready') {
                return 'Siap';
            }

            if (status === 'failed') {
                return 'Gagal';
            }

            return 'Diproses';
        };

        return {
            createSnapshot,
            exportResults,
            importForm,
            importResults,
            packageForm,
            resultExportForm,
            selectResultFile,
            statusLabel,
        };
    },
};
</script>
