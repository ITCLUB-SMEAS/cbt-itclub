<template>
    <Head>
        <title>Hasil Ujian - Aplikasi Ujian Online</title>
    </Head>
    <div class="row justify-content-center mb-5">
        <div class="col-md-8">
            <div class="card border-0 shadow">
                <div class="card-body">
                    <h5> <i class="fa fa-check-circle"></i> Ujian Selesai</h5>
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-centered table-nowrap mb-0 rounded">
                            <thead>
                                <tr>
                                    <td class="fw-bold">Nisn</td>
                                    <td>{{ exam_group.student.nisn }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Nama Lengkap</td>
                                    <td>{{ exam_group.student.name }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Kelas</td>
                                    <td>{{ exam_group.student.classroom.title }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Ujian</td>
                                    <td>{{ exam_group.exam.title }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Mata Pelajaran</td>
                                    <td>{{ exam_group.exam.lesson.title }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Mulai Mengerjakan</td>
                                    <td>{{ grade.start_time }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Selesai Mengerjakan</td>
                                    <td>{{  grade.end_time  }}</td>
                                </tr>
                            </thead>
                            <tbody v-if="canShowScore">
                                    <tr>
                                        <td class="fw-bold">Jumlah Benar</td>
                                        <td>{{  grade.total_correct  }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Nilai</td>
                                        <td>{{  grade.grade  }}</td>
                                    </tr>
                                </tbody>
                        </table>
                    </div>
                    <div v-if="!result_published" class="alert alert-warning border-0 shadow-sm mt-3 mb-0">
                        Nilai belum dipublish oleh admin/guru. Silakan cek kembali setelah nilai selesai dikunci.
                    </div>
                    <div v-else-if="!canShowScore" class="alert alert-info border-0 shadow-sm mt-3 mb-0">
                        Ujian sudah selesai. Detail nilai untuk ujian ini tidak ditampilkan ke peserta.
                    </div>
                    <div v-else-if="!canShowReview" class="alert alert-info border-0 shadow-sm mt-3 mb-0">
                        Admin/guru hanya menampilkan nilai akhir untuk ujian ini.
                    </div>
                </div>
            </div>

            <div v-if="canShowReview" class="card border-0 shadow mt-4">
                <div class="card-body">
                    <h5><i class="fa fa-list"></i> Review Jawaban</h5>
                    <hr>
                    <div v-for="(answer, index) in answers" :key="answer.id" class="mb-4">
                        <div class="fw-bold mb-2">Soal {{ index + 1 }}</div>
                        <RichTextContent :html="answer.question.question" />
                        <div v-if="answer.question.type == 'essay'" class="mt-2">
                            Jawaban Anda:
                            <div class="border rounded p-3 bg-light mt-2">{{ answer.essay_answer || '-' }}</div>
                            <span v-if="answer.graded_at" class="badge bg-success mt-2">Nilai: {{ answer.score }}</span>
                            <span v-else class="badge bg-warning text-dark mt-2">Menunggu penilaian guru</span>
                        </div>
                        <div v-else class="mt-2">
                            Jawaban Anda: <strong>{{ optionLabel(answer.answer) }}</strong>
                            <span v-if="answer.is_correct == 'Y'" class="badge bg-success ms-2">Benar</span>
                            <span v-else class="badge bg-danger ms-2">Salah</span>
                        </div>
                        <div v-if="answer.question.type != 'essay'" class="mt-1">Kunci Jawaban: <strong>{{ optionLabel(answer.question.answer) }}</strong></div>
                        <RichTextContent v-if="answer.question.explanation" class="alert alert-info mt-3" :html="answer.question.explanation" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    //import layout student
    import LayoutStudent from '../../../Layouts/Student.vue';
    import RichTextContent from '../../../Components/RichTextContent.vue';

    //import Head and Link from Inertia
    import {
        Head,
        Link
    } from '@inertiajs/vue3';

    export default {
        //layout
        layout: LayoutStudent,

        //register components
        components: {
            Head,
            Link,
            RichTextContent
        },

        //props
        props: {
            exam_group: Object,
            grade: Object,
            answers: Array,
            result_published: Boolean,
        },

        setup(props) {
            const canShowScore = props.result_published
                && ['score_only', 'score_and_review'].includes(props.exam_group.exam.result_visibility);

            const canShowReview = props.result_published
                && props.exam_group.exam.show_answer == 'Y'
                && props.exam_group.exam.result_visibility === 'score_and_review';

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

            return {
                canShowScore,
                canShowReview,
                optionLabel,
            }

        },
    }

</script>

<style>

</style>
