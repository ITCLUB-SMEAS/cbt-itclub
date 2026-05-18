<template>
    <Head>
        <title>Kesiapan Ujian - Aplikasi Ujian Online</title>
    </Head>

    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <h5><i class="fa fa-clipboard-check"></i> Dashboard Kesiapan Ujian</h5>
                                <p class="text-gray-500 mb-0">Cek sesi, soal, peserta, token, secure browser, queue, backup, dan storage sebelum ujian berjalan.</p>
                            </div>
                            <span :class="system.storage_writable ? 'bg-success' : 'bg-danger'" class="badge align-self-start">
                                Storage {{ system.storage_writable ? 'OK' : 'Bermasalah' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-3 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-body">
                        <h6 class="text-gray-500">Queue</h6>
                        <div class="fw-bold">{{ system.queue_driver }}</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-3 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-body">
                        <h6 class="text-gray-500">Import/Export Async</h6>
                        <div class="fw-bold">{{ system.async_imports && system.async_exports ? 'Aktif' : 'Sebagian nonaktif' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-3 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-body">
                        <h6 class="text-gray-500">Mode Server</h6>
                        <div class="fw-bold">{{ system.local_server_mode }}</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-3 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-body">
                        <h6 class="text-gray-500">Backup</h6>
                        <div class="fw-bold">{{ system.backup_enabled ? 'Aktif' : 'Nonaktif' }}</div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-calendar-check"></i> Sesi Mendatang dan Aktif</h5>
                        <hr>
                        <div v-if="sessions.length > 0" class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Sesi</th>
                                        <th>Ujian</th>
                                        <th>Status</th>
                                        <th>Checklist</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="session in sessions" :key="session.id">
                                        <td>
                                            <div class="fw-bold">{{ session.title }}</div>
                                            <small>{{ session.start_time }} - {{ session.end_time }}</small>
                                        </td>
                                        <td>
                                            <div>{{ session.exam_title }}</div>
                                            <small>{{ session.classroom }} / {{ session.lesson }}</small>
                                        </td>
                                        <td>
                                            <span :class="session.ready ? 'bg-success' : 'bg-danger'" class="badge">
                                                {{ session.ready ? 'Siap' : 'Perlu Dicek' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div v-for="(check, key) in session.checks" :key="key" class="mb-1">
                                                <span :class="checkClass(check.status)" class="badge me-2">{{ check.label }}</span>
                                                <span>{{ check.message }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <Link :href="session.monitoring_url" class="btn btn-sm btn-info">Monitoring</Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="alert alert-info border-0 mb-0">
                            Tidak ada sesi aktif atau mendatang.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutAdmin from '../../../Layouts/Admin.vue';
import { Head, Link } from '@inertiajs/vue3';

export default {
    layout: LayoutAdmin,

    components: {
        Head,
        Link,
    },

    props: {
        sessions: Array,
        system: Object,
    },

    setup() {
        const checkClass = (status) => {
            if (status === 'ok') {
                return 'bg-success';
            }

            if (status === 'warning') {
                return 'bg-warning text-dark';
            }

            return 'bg-danger';
        };

        return {
            checkClass,
        };
    },
};
</script>
