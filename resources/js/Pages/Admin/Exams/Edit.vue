<template>
    <Head>
        <title>Edit Ujian - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <Link href="/admin/exams" class="btn btn-md btn-primary border-0 shadow mb-3" type="button"><i class="fa fa-long-arrow-alt-left me-2"></i> Kembali</Link>
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-edit"></i> Edit Ujian</h5>
                        <hr>
                        <form @submit.prevent="submit">

                            <div class="mb-4">
                                <label>Nama Ujian</label> 
                                <input type="text" class="form-control" placeholder="Masukkan Nama Ujian" v-model="form.title">
                                <div v-if="errors.title" class="alert alert-danger mt-2">
                                    {{ errors.title }}
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Mata Pelajaran</label> 
                                        <select class="form-select" v-model="form.lesson_id">
                                            <option v-for="(lesson, index) in lessons" :key="index" :value="lesson.id">{{ lesson.title }}</option>
                                        </select>
                                        <div v-if="errors.lesson_id" class="alert alert-danger mt-2">
                                            {{ errors.lesson_id }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Kelas</label> 
                                        <select class="form-select" v-model="form.classroom_id">
                                            <option v-for="(classroom, index) in classrooms" :key="index" :value="classroom.id">{{ classroom.title }}</option>
                                        </select>
                                        <div v-if="errors.classroom_id" class="alert alert-danger mt-2">
                                            {{ errors.classroom_id }}
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <div class="mb-4">
                                <label>Deskripsi</label> 
                                <RichTextEditor v-model="form.description" />
                                <div v-if="errors.description" class="alert alert-danger mt-2">
                                    {{ errors.description }}
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Acak Soal</label> 
                                        <select class="form-select" v-model="form.random_question">
                                            <option value="Y">Y</option>
                                            <option value="N">N</option>
                                        </select>
                                        <div v-if="errors.random_question" class="alert alert-danger mt-2">
                                            {{ errors.random_question }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Acak Jawaban</label> 
                                        <select class="form-select" v-model="form.random_answer">
                                            <option value="Y">Y</option>
                                            <option value="N">N</option>
                                        </select>
                                        <div v-if="errors.random_answer" class="alert alert-danger mt-2">
                                            {{ errors.random_answer }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Tampilkan Hasil</label> 
                                        <select class="form-select" v-model="form.show_answer">
                                            <option value="Y">Y</option>
                                            <option value="N">N</option>
                                        </select>
                                        <div v-if="errors.show_answer" class="alert alert-danger mt-2">
                                            {{ errors.show_answer }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Durasi (Menit)</label> 
                                        <input type="number" min="1" class="form-control" placeholder="Masukkan Durasi Ujian (Menit)" v-model="form.duration">
                                        <div v-if="errors.duration" class="alert alert-danger mt-2">
                                            {{ errors.duration }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>KKM</label>
                                        <input type="number" min="0" max="100" step="0.01" class="form-control" placeholder="Nilai kelulusan" v-model="form.passing_grade">
                                        <div v-if="errors.passing_grade" class="alert alert-danger mt-2">
                                            {{ errors.passing_grade }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Maksimal Attempt</label>
                                        <input type="number" min="1" class="form-control" placeholder="Jumlah attempt" v-model="form.max_attempts">
                                        <div v-if="errors.max_attempts" class="alert alert-danger mt-2">
                                            {{ errors.max_attempts }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Batas Telat Masuk</label>
                                        <input type="number" min="1" class="form-control" placeholder="Menit" v-model="form.late_entry_limit_minutes">
                                        <div v-if="errors.late_entry_limit_minutes" class="alert alert-danger mt-2">
                                            {{ errors.late_entry_limit_minutes }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Visibilitas Hasil</label>
                                        <select class="form-select" v-model="form.result_visibility">
                                            <option value="hidden">Sembunyikan</option>
                                            <option value="score_only">Nilai Saja</option>
                                            <option value="score_and_review">Nilai + Review</option>
                                        </select>
                                        <div v-if="errors.result_visibility" class="alert alert-danger mt-2">
                                            {{ errors.result_visibility }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Anti Cheat</label>
                                        <select class="form-select" v-model="form.anti_cheat_enabled">
                                            <option value="Y">Y</option>
                                            <option value="N">N</option>
                                        </select>
                                        <div v-if="errors.anti_cheat_enabled" class="alert alert-danger mt-2">
                                            {{ errors.anti_cheat_enabled }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Batas Pelanggaran</label>
                                        <input type="number" min="1" class="form-control" placeholder="Masukkan Batas Pelanggaran" v-model="form.anti_cheat_violation_limit">
                                        <div v-if="errors.anti_cheat_violation_limit" class="alert alert-danger mt-2">
                                            {{ errors.anti_cheat_violation_limit }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Monitoring Audio</label>
                                        <select class="form-select" v-model="form.audio_monitoring_enabled">
                                            <option :value="false">Tidak</option>
                                            <option :value="true">Ya</option>
                                        </select>
                                        <div v-if="errors.audio_monitoring_enabled" class="alert alert-danger mt-2">
                                            {{ errors.audio_monitoring_enabled }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Ambang Suara</label>
                                        <input type="number" min="0.1" max="1" step="0.01" class="form-control" v-model="form.audio_noise_threshold">
                                        <div v-if="errors.audio_noise_threshold" class="alert alert-danger mt-2">
                                            {{ errors.audio_noise_threshold }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Durasi Suara (Detik)</label>
                                        <input type="number" min="1" max="30" class="form-control" v-model="form.audio_noise_duration_seconds">
                                        <div v-if="errors.audio_noise_duration_seconds" class="alert alert-danger mt-2">
                                            {{ errors.audio_noise_duration_seconds }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-4">
                                        <label>Cooldown Event (Detik)</label>
                                        <input type="number" min="5" max="300" class="form-control" v-model="form.audio_noise_cooldown_seconds">
                                        <div v-if="errors.audio_noise_cooldown_seconds" class="alert alert-danger mt-2">
                                            {{ errors.audio_noise_cooldown_seconds }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-md btn-primary border-0 shadow me-2">Update</button>
                            <button type="reset" class="btn btn-md btn-warning border-0 shadow">Reset</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    //import layout
    import LayoutAdmin from '../../../Layouts/Admin.vue';

    //import Heade and Link from Inertia
    import {
        Head,
        Link,
        router
    } from '@inertiajs/vue3';

    //import reactive from vue
    import { reactive } from 'vue';

    //import sweet alert2
    import Swal from 'sweetalert2';

    //import rich text editor
    import RichTextEditor from '../../../Components/RichTextEditor.vue';

    export default {

        //layout
        layout: LayoutAdmin,

        //register components
        components: {
            Head,
            Link,
            RichTextEditor
        },

        //props
        props: {
            errors: Object,
            exam: Object,
            lessons: Array,
            classrooms: Array,
        },

        //inisialisasi composition API
        setup(props) {

            //define form with reactive
            const form = reactive({
                title: props.exam.title,
                lesson_id: props.exam.lesson_id,
                classroom_id: props.exam.classroom_id,
                duration: props.exam.duration,
                description: props.exam.description,
                random_question: props.exam.random_question,
                random_answer: props.exam.random_answer,
                show_answer: props.exam.show_answer,
                passing_grade: props.exam.passing_grade || 0,
                max_attempts: props.exam.max_attempts || 1,
                late_entry_limit_minutes: props.exam.late_entry_limit_minutes || '',
                result_visibility: props.exam.result_visibility || 'score_and_review',
                anti_cheat_enabled: props.exam.anti_cheat_enabled || 'Y',
                anti_cheat_violation_limit: props.exam.anti_cheat_violation_limit || 3,
                audio_monitoring_enabled: Boolean(props.exam.audio_monitoring_enabled),
                audio_noise_threshold: props.exam.audio_noise_threshold || 0.65,
                audio_noise_duration_seconds: props.exam.audio_noise_duration_seconds || 3,
                audio_noise_cooldown_seconds: props.exam.audio_noise_cooldown_seconds || 30,
            });

            //method "submit"
            const submit = () => {

                //send data to server
                router.put(`/admin/exams/${props.exam.id}`, {
                    //data
                    title: form.title,
                    lesson_id: form.lesson_id,
                    classroom_id: form.classroom_id,
                    duration: form.duration,
                    description: form.description,
                    random_question: form.random_question,
                    random_answer: form.random_answer,
                    show_answer: form.show_answer,
                    passing_grade: form.passing_grade,
                    max_attempts: form.max_attempts,
                    late_entry_limit_minutes: form.late_entry_limit_minutes || null,
                    result_visibility: form.result_visibility,
                    anti_cheat_enabled: form.anti_cheat_enabled,
                    anti_cheat_violation_limit: form.anti_cheat_violation_limit,
                    audio_monitoring_enabled: form.audio_monitoring_enabled,
                    audio_noise_threshold: form.audio_noise_threshold,
                    audio_noise_duration_seconds: form.audio_noise_duration_seconds,
                    audio_noise_cooldown_seconds: form.audio_noise_cooldown_seconds,
                }, {
                    onSuccess: () => {
                        //show success alert
                        Swal.fire({
                            title: 'Success!',
                            text: 'Ujian Berhasil Diupdate!.',
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    },
                });

            }

            return {
                form,
                submit,
            };

        }

    }

</script>

<style>

</style>
