<template>
    <Head>
        <title>Review Jawaban - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <Link href="/admin/reports" class="btn btn-md btn-primary border-0 shadow mb-3" type="button"><i class="fa fa-long-arrow-alt-left me-2"></i> Kembali</Link>

                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <h5><i class="fa fa-user-check"></i> Ringkasan Peserta</h5>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <tbody>
                                    <tr>
                                        <td class="fw-bold" style="width:25%">Nama Siswa</td>
                                        <td>{{ grade.student.name }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Ujian</td>
                                        <td>{{ grade.exam.title }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Sesi</td>
                                        <td>{{ grade.exam_session.title }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Nilai</td>
                                        <td class="fw-bold">{{ grade.grade }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Attempt</td>
                                        <td>
                                            <span class="badge bg-primary">Attempt {{ grade.attempt_number }}</span>
                                            <span v-if="grade.archived_at" class="badge bg-secondary ms-2">Arsip</span>
                                            <span v-else class="badge bg-success ms-2">Aktif</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Publish Nilai</td>
                                        <td>
                                            <span v-if="grade.result_published_at" class="badge bg-success me-2">Sudah dipublish</span>
                                            <span v-else class="badge bg-warning text-dark me-2">Terkunci</span>
                                            <button v-if="!grade.result_published_at" @click.prevent="publishGrade" class="btn btn-sm btn-success border-0 shadow text-white">
                                                Publish
                                            </button>
                                            <button v-else @click.prevent="unpublishGrade" class="btn btn-sm btn-warning border-0 shadow">
                                                Kunci Lagi
                                            </button>
                                            <button @click.prevent="resetGrade" class="btn btn-sm btn-danger border-0 shadow ms-2">
                                                Reset Remedial
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Pelanggaran Anti Cheat</td>
                                        <td>{{ grade.anti_cheat_violation_count }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Status Selesai</td>
                                        <td>{{ endedReasonLabel(grade.ended_reason) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-if="errors.max_attempts" class="alert alert-danger border-0 mt-3 mb-0">
                            {{ errors.max_attempts }}
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <h5><i class="fa fa-history"></i> Riwayat Attempt</h5>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Attempt</th>
                                        <th>Sesi</th>
                                        <th>Status</th>
                                        <th>Nilai</th>
                                        <th>Selesai</th>
                                        <th>Publish</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="attempt in attempt_history" :key="attempt.id">
                                        <td class="fw-bold">#{{ attempt.attempt_number }}</td>
                                        <td>{{ attempt.exam_session.title }}</td>
                                        <td>
                                            <span v-if="attempt.archived_at" class="badge bg-secondary">Arsip</span>
                                            <span v-else class="badge bg-success">Aktif</span>
                                        </td>
                                        <td>{{ attempt.grade }}</td>
                                        <td>{{ attempt.end_time || '-' }}</td>
                                        <td>
                                            <span v-if="attempt.result_published_at" class="badge bg-success">Published</span>
                                            <span v-else class="badge bg-warning text-dark">Terkunci</span>
                                        </td>
                                        <td>
                                            <Link :href="`/admin/reports/grades/${attempt.id}`" class="btn btn-sm btn-info border-0 shadow text-white">
                                                Review
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <h5><i class="fa fa-list"></i> Detail Jawaban</h5>
                        <hr>
                        <div v-for="(answer, index) in answers" :key="answer.id" class="mb-4">
                            <div class="fw-bold">Soal {{ index + 1 }}</div>
                            <RichTextContent class="mt-2" :html="answer.question.question" />
                            <div v-if="answer.question.type == 'essay'" class="mt-2">
                                <div class="mb-2">Jawaban Essay:</div>
                                <div class="border rounded p-3 bg-light">{{ answer.essay_answer || '-' }}</div>
                                <div class="row align-items-end mt-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Nilai</label>
                                        <input type="number" min="0" max="100" step="0.01" class="form-control" v-model="gradingForms[answer.id]">
                                    </div>
                                    <div class="col-md-3">
                                        <button @click.prevent="gradeEssay(answer.id)" class="btn btn-primary btn-sm border-0 shadow">Simpan Nilai</button>
                                    </div>
                                    <div class="col-md-6">
                                        <span v-if="answer.graded_at" class="badge bg-success">Sudah dinilai: {{ answer.score }}</span>
                                        <span v-else class="badge bg-warning text-dark">Belum dinilai</span>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="mt-2">
                                Jawaban Siswa: <strong>{{ optionLabel(answer.answer) }}</strong>
                                <span v-if="answer.is_correct == 'Y'" class="badge bg-success ms-2">Benar</span>
                                <span v-else class="badge bg-danger ms-2">Salah</span>
                            </div>
                            <div v-if="answer.question.type != 'essay'">Kunci Jawaban: <strong>{{ optionLabel(answer.question.answer) }}</strong></div>
                            <RichTextContent v-if="answer.question.explanation" class="alert alert-info mt-3" :html="answer.question.explanation" />
                            <hr>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-shield-alt"></i> Log Anti Cheat</h5>
                        <hr>
                        <div v-if="cheat_events.length > 0" class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Event</th>
                                        <th>Metadata</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="event in cheat_events" :key="event.id">
                                        <td class="fw-bold">{{ event.event_type }}</td>
                                        <td><code>{{ event.metadata }}</code></td>
                                        <td>{{ event.created_at }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="alert alert-success border-0 mb-0">Tidak ada pelanggaran anti cheat.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    import LayoutAdmin from '../../../Layouts/Admin.vue';
    import RichTextContent from '../../../Components/RichTextContent.vue';

    import {
        Head,
        Link,
        router
    } from '@inertiajs/vue3';

    import { reactive } from 'vue';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
            Link,
            RichTextContent,
        },

        props: {
            grade: Object,
            answers: Array,
            cheat_events: Array,
            attempt_history: Array,
            errors: Object,
        },

        setup(props) {
            const gradingForms = reactive({});

            props.answers.forEach((answer) => {
                gradingForms[answer.id] = answer.score || '';
            });

            const optionLabel = (answer) => {
                const labels = {
                    1: 'A',
                    2: 'B',
                    3: 'C',
                    4: 'D',
                    5: 'E',
                };

                return labels[answer] || '-';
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

            const gradeEssay = (answerId) => {
                router.put(`/admin/reports/answers/${answerId}/grade`, {
                    score: gradingForms[answerId],
                });
            }

            const publishGrade = () => {
                router.put(`/admin/reports/grades/${props.grade.id}/publish`);
            }

            const unpublishGrade = () => {
                router.put(`/admin/reports/grades/${props.grade.id}/unpublish`);
            }

            const resetGrade = () => {
                if (! window.confirm('Reset attempt peserta untuk remedial? Attempt lama akan diarsipkan dan attempt baru akan dibuat.')) {
                    return;
                }

                router.put(`/admin/reports/grades/${props.grade.id}/reset`);
            }

            return {
                optionLabel,
                endedReasonLabel,
                gradingForms,
                gradeEssay,
                publishGrade,
                unpublishGrade,
                resetGrade,
            }

        },
    }
</script>

<style>

</style>
