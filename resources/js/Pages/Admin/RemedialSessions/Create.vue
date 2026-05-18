<template>
    <Head>
        <title>Buat Remedial/Susulan - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <Link :href="`/admin/reports/filter?exam_id=${exam.id}&exam_session_id=${source_session.id}`" class="btn btn-md btn-primary border-0 shadow mb-3" type="button">
                    <i class="fa fa-long-arrow-alt-left me-2"></i> Kembali
                </Link>

                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <h5><i class="fa fa-redo"></i> Batch Remedial / Ujian Susulan</h5>
                        <hr>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fw-bold">Ujian</div>
                                <div>{{ exam.title }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="fw-bold">Sesi Asal</div>
                                <div>{{ source_session.title }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="fw-bold">Kelas / Pelajaran</div>
                                <div>{{ exam.classroom.title }} / {{ exam.lesson.title }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <div class="card border-0 shadow mb-4">
                        <div class="card-body">
                            <h5><i class="fa fa-calendar-plus"></i> Jadwal Baru</h5>
                            <hr>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Judul Sesi</label>
                                    <input type="text" class="form-control" v-model="form.title">
                                    <div v-if="errors.title" class="alert alert-danger mt-2">{{ errors.title }}</div>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Jenis</label>
                                    <select class="form-select" v-model="form.session_type">
                                        <option value="remedial">Remedial</option>
                                        <option value="makeup">Susulan</option>
                                    </select>
                                    <div v-if="errors.session_type" class="alert alert-danger mt-2">{{ errors.session_type }}</div>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Nilai Final</label>
                                    <select class="form-select" v-model="form.score_policy">
                                        <option value="highest">Nilai Tertinggi</option>
                                        <option value="latest">Nilai Terakhir</option>
                                    </select>
                                    <div v-if="errors.score_policy" class="alert alert-danger mt-2">{{ errors.score_policy }}</div>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Mulai</label>
                                    <input type="datetime-local" class="form-control" v-model="form.start_time">
                                    <div v-if="errors.start_time" class="alert alert-danger mt-2">{{ errors.start_time }}</div>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Selesai</label>
                                    <input type="datetime-local" class="form-control" v-model="form.end_time">
                                    <div v-if="errors.end_time" class="alert alert-danger mt-2">{{ errors.end_time }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fa fa-users"></i> Peserta</h5>
                                <button type="submit" class="btn btn-md btn-success border-0 shadow text-white" :disabled="form.processing || form.grade_ids.length === 0">
                                    <i class="fa fa-save"></i> Buat Sesi
                                </button>
                            </div>
                            <hr>
                            <div v-if="errors.grade_ids" class="alert alert-danger">{{ errors.grade_ids }}</div>
                            <div v-if="candidate_grades.length === 0" class="alert alert-warning border-0 mb-0">
                                Tidak ada attempt selesai yang bisa dijadwalkan.
                            </div>
                            <div v-else class="table-responsive">
                                <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th style="width:5%">
                                                <input type="checkbox" v-model="allSelected" @change="selectAll">
                                            </th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Nilai</th>
                                            <th>Attempt</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="candidate in candidate_grades" :key="candidate.id">
                                            <td>
                                                <input type="checkbox" v-model="form.grade_ids" :value="candidate.id" :disabled="!candidate.eligible">
                                            </td>
                                            <td>{{ candidate.student.name }}</td>
                                            <td>{{ candidate.student.classroom.title }}</td>
                                            <td class="fw-bold text-center">{{ candidate.grade }}</td>
                                            <td class="text-center">{{ candidate.attempt_count }} / {{ exam.max_attempts }}</td>
                                            <td>
                                                <span v-if="candidate.eligible" class="badge bg-success">Bisa dijadwalkan</span>
                                                <span v-else class="badge bg-secondary">Maks attempt</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
    import LayoutAdmin from '../../../Layouts/Admin.vue';
    import {
        Head,
        Link,
        useForm,
    } from '@inertiajs/vue3';
    import { computed, ref } from 'vue';
    import Swal from 'sweetalert2';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
            Link,
        },

        props: {
            errors: Object,
            exam: Object,
            source_session: Object,
            candidate_grades: Array,
        },

        setup(props) {
            const toDateTimeLocal = (date) => {
                const parsedDate = new Date(date);
                parsedDate.setMinutes(parsedDate.getMinutes() - parsedDate.getTimezoneOffset());

                return parsedDate.toISOString().slice(0, 16);
            }

            const startDate = new Date();
            startDate.setDate(startDate.getDate() + 1);
            const endDate = new Date(startDate);
            endDate.setHours(endDate.getHours() + 1);

            const form = useForm({
                exam_id: props.exam.id,
                source_exam_session_id: props.source_session.id,
                title: `Remedial ${props.exam.title}`,
                session_type: 'remedial',
                score_policy: 'highest',
                start_time: toDateTimeLocal(startDate),
                end_time: toDateTimeLocal(endDate),
                grade_ids: props.candidate_grades.filter((candidate) => candidate.eligible).map((candidate) => candidate.id),
            });
            const allSelected = ref(form.grade_ids.length > 0);
            const eligibleGradeIds = computed(() => props.candidate_grades.filter((candidate) => candidate.eligible).map((candidate) => candidate.id));

            const selectAll = () => {
                form.grade_ids = allSelected.value ? eligibleGradeIds.value : [];
            }

            const submit = () => {
                form.post('/admin/remedial-sessions', {
                    onSuccess: () => {
                        Swal.fire({
                            title: 'Success!',
                            text: 'Sesi remedial/susulan berhasil dibuat.',
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 2000,
                        });
                    },
                });
            }

            return {
                form,
                allSelected,
                selectAll,
                submit,
            };
        },
    }
</script>

<style>

</style>
