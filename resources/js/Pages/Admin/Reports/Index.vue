<template>
    <Head>
        <title>Laporan Nilai Ujian - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <h5><i class="fa fa-filter"></i> Filter Nilai Ujian</h5>
                        <hr>
                        <form @submit.prevent="filter">
                            
                            <div class="row">
                                <div class="col-md-5">
                                    <label class="control-label" for="name">Ujian</label>
                                    <select class="form-select" v-model="form.exam_id">
                                        <option v-for="(exam, index) in exams" :key="index" :value="exam.id">{{ exam.title }} — Kelas : {{ exam.classroom.title }} — Pelajaran : {{ exam.lesson.title }}</option>
                                    </select>
                                    <div v-if="errors.exam_id" class="alert alert-danger mt-2">
                                        {{ errors.exam_id }}
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="control-label">Sesi</label>
                                    <select class="form-select" v-model="form.exam_session_id">
                                        <option v-for="(examSession, index) in filteredExamSessions" :key="index" :value="examSession.id">{{ examSession.title }}</option>
                                    </select>
                                    <div v-if="errors.exam_session_id" class="alert alert-danger mt-2">
                                        {{ errors.exam_session_id }}
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-white">*</label>
                                    <button type="submit" class="btn btn-md btn-primary border-0 shadow w-100"> <i class="fa fa-filter"></i> Filter</button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>

                <div v-if="gradeRows.length > 0" class="card border-0 shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <h5 class="mt-2"><i class="fa fa-chart-line"></i> Laporan Nilai Ujian</h5>
                            </div>
                            <div class="col-md-3 col-12">
                                <Link :href="`/admin/remedial-sessions/create?exam_id=${form.exam_id}&exam_session_id=${form.exam_session_id}`" class="btn btn-warning btn-md border-0 shadow w-100">
                                    <i class="fa fa-redo"></i> REMEDIAL/SUSULAN
                                </Link>
                            </div>
                            <div class="col-md-3 col-12 mt-2 mt-md-0">
                                <button type="button" @click="requestExport" class="btn btn-success btn-md border-0 shadow w-100 text-white"><i class="fa fa-file-excel"></i> EXPORT EXCEL</button>
                            </div>
                        </div>
                        <hr>
                        <div v-if="export_jobs.length > 0" class="alert alert-info border-0 shadow-sm">
                            <div class="fw-bold mb-2">Export Terbaru</div>
                            <div v-for="job in export_jobs" :key="job.id" class="d-flex justify-content-between align-items-center mb-1">
                                <span>{{ job.filename }} — {{ statusLabel(job.status) }}</span>
                                <a v-if="job.download_url" :href="job.download_url" class="btn btn-sm btn-success">Download</a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr class="border-0">
                                        <th class="border-0 rounded-start" style="width:5%">No.</th>
                                        <th class="border-0">Ujian</th>
                                        <th class="border-0">Sesi</th>
                                        <th class="border-0">Nama Siswa</th>
                                        <th class="border-0">Kelas</th>
                                        <th class="border-0">Pelajaran</th>
                                        <th class="border-0">Pelanggaran</th>
                                        <th class="border-0">Status Selesai</th>
                                        <th class="border-0">Nilai</th>
                                        <th class="border-0">Nilai Final</th>
                                        <th class="border-0">Aksi</th>
                                    </tr>
                                </thead>
                                <div class="mt-2"></div>
                                <tbody>
                                    <tr v-for="(grade, index) in gradeRows" :key="grade.id">
                                        <td class="fw-bold text-center">
                                            {{ (grades.from || 1) + index }}
                                        </td>
                                        <td>{{ grade.exam.title }}</td>
                                        <td>{{ grade.exam_session.title }}</td>
                                        <td>{{ grade.student.name }}</td>
                                        <td class="text-center">{{ grade.exam.classroom.title }}</td>
                                        <td>{{ grade.exam.lesson.title }}</td>
                                        <td class="fw-bold text-center">{{ grade.anti_cheat_violation_count }}</td>
                                        <td class="text-center">{{ endedReasonLabel(grade.ended_reason) }}</td>
                                        <td class="fw-bold text-center">{{ grade.grade }}</td>
                                        <td class="fw-bold text-center">
                                            {{ grade.final_grade ?? grade.grade }}
                                            <div v-if="grade.previous_grade" class="small text-muted">
                                                Sebelumnya: {{ grade.previous_grade.grade }}
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <Link :href="`/admin/reports/grades/${grade.id}`" class="btn btn-sm btn-primary border-0 shadow">Review</Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <Pagination v-if="grades.links" :links="grades.links" align="end" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    //import layout Admin
    import LayoutAdmin from '../../../Layouts/Admin.vue';
    import Pagination from '../../../Components/Pagination.vue';

    //import Head from Inertia
    import {
        Head,
        Link,
        router
    } from '@inertiajs/vue3';

    //import reactive from vue
    import { computed, reactive } from 'vue';

    export default {

        //layout
        layout: LayoutAdmin,

        //register components
        components: {
            Head,
            Link,
            Pagination,
        },

        //props
        props: {
            errors: Object,
            exams: Array,
            exam_sessions: Array,
            grades: [Array, Object],
            filters: Object,
            export_jobs: {
                type: Array,
                default: () => [],
            },
        },

        //inisialisasi composition API
        setup(props) {

            //define state
            const form = reactive({
                'exam_id': props.filters?.exam_id || (new URL(document.location)).searchParams.get('exam_id') || '',
                'exam_session_id': props.filters?.exam_session_id || (new URL(document.location)).searchParams.get('exam_session_id') || '',
            });

            const filteredExamSessions = computed(() => {
                return props.exam_sessions.filter((examSession) => String(examSession.exam_id) === String(form.exam_id));
            });

            const gradeRows = computed(() => {
                return Array.isArray(props.grades) ? props.grades : (props.grades?.data || []);
            });

             //define methods filter
            const filter = () => {

                //HTTP request
                router.get('/admin/reports/filter', {

                    //send data to server
                    exam_id: form.exam_id,
                    exam_session_id: form.exam_session_id,
                });

            }

            const endedReasonLabel = (endedReason) => {
                if (endedReason === 'anti_cheat') {
                    return 'Anti Cheat';
                }

                if (endedReason === 'time_expired') {
                    return 'Waktu Habis';
                }

                if (endedReason === 'submitted') {
                    return 'Normal';
                }

                return '-';
            }

            const requestExport = () => {
                router.post('/admin/reports/export', {
                    exam_id: form.exam_id,
                    exam_session_id: form.exam_session_id,
                }, {
                    preserveScroll: true,
                });
            }

            const statusLabel = (status) => {
                const labels = {
                    queued: 'Antre',
                    processing: 'Diproses',
                    finished: 'Selesai',
                    failed: 'Gagal',
                };

                return labels[status] || status;
            }

            //return
            return {
                form,
                filteredExamSessions,
                gradeRows,
                filter,
                endedReasonLabel,
                requestExport,
                statusLabel,
            }

        }

    }

</script>

<style>

</style>
