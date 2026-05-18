<template>
    <Head>
        <title>Monitoring Ujian - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fa fa-desktop"></i> Monitoring Ujian</h5>
                            <span class="badge bg-info">Auto refresh 15 detik · {{ refreshed_at }}</span>
                        </div>
                        <hr>
                        <form @submit.prevent="filter">
                            <div class="row">
                                <div class="col-md-5 mb-2">
                                    <label>Ujian</label>
                                    <select class="form-select" v-model="form.exam_id">
                                        <option value="">Semua Ujian</option>
                                        <option v-for="exam in exams" :key="exam.id" :value="exam.id">
                                            {{ exam.title }} - {{ exam.lesson.title }} - {{ exam.classroom.title }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-5 mb-2">
                                    <label>Sesi</label>
                                    <select class="form-select" v-model="form.exam_session_id">
                                        <option value="">Semua Sesi</option>
                                        <option v-for="session in exam_sessions" :key="session.id" :value="session.id">
                                            {{ session.title }} - {{ session.exam.title }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="form-label fw-bold text-white">*</label>
                                    <button type="submit" class="btn btn-md btn-primary border-0 shadow w-100">
                                        <i class="fa fa-filter"></i> Filter
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div v-if="alerts.length > 0" class="alert alert-danger border-0 shadow">
                    <div class="fw-bold mb-2"><i class="fa fa-exclamation-triangle"></i> Alert Pengawas</div>
                    <div v-for="alert in alerts" :key="alert.id" class="d-flex justify-content-between align-items-center mb-2">
                        <span>{{ alert.student_name }} · {{ alert.exam_title }} · {{ eventLabel(alert.event_type) }}</span>
                        <Link :href="alert.review_url" class="btn btn-sm btn-light">Review</Link>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md mb-2">
                        <div class="card border-0 shadow">
                            <div class="card-body">
                                <div class="text-muted">Belum Mulai</div>
                                <h4 class="mb-0">{{ summary.not_started }}</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md mb-2">
                        <div class="card border-0 shadow">
                            <div class="card-body">
                                <div class="text-muted">Berjalan</div>
                                <h4 class="mb-0 text-info">{{ summary.in_progress }}</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md mb-2">
                        <div class="card border-0 shadow">
                            <div class="card-body">
                                <div class="text-muted">Selesai</div>
                                <h4 class="mb-0 text-success">{{ summary.submitted }}</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md mb-2">
                        <div class="card border-0 shadow">
                            <div class="card-body">
                                <div class="text-muted">Waktu Habis</div>
                                <h4 class="mb-0 text-warning">{{ summary.time_expired }}</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md mb-2">
                        <div class="card border-0 shadow">
                            <div class="card-body">
                                <div class="text-muted">Anti Cheat</div>
                                <h4 class="mb-0 text-danger">{{ summary.anti_cheat }}</h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fa fa-users"></i> Peserta</h5>
                            <button type="button" class="btn btn-sm btn-outline-info" @click.prevent="reloadRows">
                                <i class="fa fa-sync"></i> Refresh
                            </button>
                        </div>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Siswa</th>
                                        <th>Ujian</th>
                                        <th>Status</th>
                                        <th>Sisa Waktu</th>
                                        <th>Jawaban</th>
                                        <th>Pelanggaran</th>
                                        <th>Nilai</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in rows" :key="row.exam_group_id">
                                        <td>
                                            <div class="fw-bold">{{ row.student_name }}</div>
                                            <small>{{ row.student_nisn }} - {{ row.classroom }}</small>
                                        </td>
                                        <td>
                                            <div>{{ row.exam_title }}</div>
                                            <small>{{ row.session_title }}</small>
                                        </td>
                                        <td>
                                            <span class="badge" :class="statusClass(row.status)">
                                                {{ statusLabel(row.status) }}
                                            </span>
                                        </td>
                                        <td class="fw-bold">{{ formatDuration(row.remaining_duration) }}</td>
                                        <td class="text-center">{{ row.answered_count }}</td>
                                        <td class="text-center" :class="{ 'text-danger fw-bold': row.violation_count > 0 }">{{ row.violation_count }}</td>
                                        <td class="text-center">{{ row.grade ?? '-' }}</td>
                                        <td>
                                            <Link v-if="row.review_url" :href="row.review_url" class="btn btn-sm btn-primary border-0 shadow">Review</Link>
                                            <button v-else class="btn btn-sm btn-gray-400" disabled>Review</button>
                                        </td>
                                    </tr>
                                    <tr v-if="rows.length === 0">
                                        <td colspan="8" class="text-center text-muted">Tidak ada peserta untuk filter ini.</td>
                                    </tr>
                                </tbody>
                            </table>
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
        Link,
        router
    } from '@inertiajs/vue3';

    import {
        reactive,
        onMounted,
        onBeforeUnmount
    } from 'vue';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
            Link,
        },

        props: {
            rows: Array,
            exams: Array,
            exam_sessions: Array,
            filters: Object,
            summary: Object,
            alerts: Array,
            refreshed_at: String,
        },

        setup(props) {

            const form = reactive({
                exam_id: props.filters.exam_id || '',
                exam_session_id: props.filters.exam_session_id || '',
            });

            let refreshInterval = null;

            const filter = () => {
                router.get('/admin/monitoring', {
                    exam_id: form.exam_id,
                    exam_session_id: form.exam_session_id,
                });
            }

            const reloadRows = () => {
                router.reload({
                    only: ['rows', 'summary', 'alerts', 'refreshed_at'],
                    preserveScroll: true,
                });
            }

            const statusLabel = (status) => {
                const labels = {
                    not_started: 'Belum Mulai',
                    in_progress: 'Berjalan',
                    submitted: 'Selesai',
                    time_expired: 'Waktu Habis',
                    anti_cheat: 'Anti Cheat',
                };

                return labels[status] || status;
            }

            const statusClass = (status) => {
                const classes = {
                    not_started: 'bg-secondary',
                    in_progress: 'bg-info',
                    submitted: 'bg-success',
                    time_expired: 'bg-warning',
                    anti_cheat: 'bg-danger',
                };

                return classes[status] || 'bg-secondary';
            }

            const formatDuration = (duration) => {
                const totalSeconds = Math.max(0, Math.floor((duration || 0) / 1000));
                const hours = Math.floor(totalSeconds / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                const seconds = totalSeconds % 60;

                return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            }

            const eventLabel = (eventType) => {
                const labels = {
                    fullscreen_exit: 'Keluar fullscreen',
                    tab_blur: 'Pindah tab',
                    copy_paste: 'Copy paste',
                    context_menu: 'Klik kanan',
                    device_mismatch: 'Perangkat berbeda',
                    audio_noise: 'Suara terdeteksi',
                    microphone_denied: 'Microphone ditolak',
                };

                return labels[eventType] || eventType;
            }

            onMounted(() => {
                refreshInterval = window.setInterval(reloadRows, 15000);
            });

            onBeforeUnmount(() => {
                if (refreshInterval) {
                    window.clearInterval(refreshInterval);
                }
            });

            return {
                form,
                filter,
                reloadRows,
                statusLabel,
                statusClass,
                formatDuration,
                eventLabel,
            }

        },
    }
</script>

<style>

</style>
