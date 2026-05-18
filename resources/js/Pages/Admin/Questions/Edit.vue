<template>
    <Head>
        <title>Edit Soal Ujian - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <Link :href="`/admin/exams/${exam.id}`" class="btn btn-md btn-primary border-0 shadow mb-3" type="button"><i class="fa fa-long-arrow-alt-left me-2"></i> Kembali</Link>
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-question-circle"></i> Edit Soal Ujian</h5>
                        <hr>
                        <form @submit.prevent="submit">

                            <div class="table-responsive mb-4">
                                <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                    <tbody>
                                        <tr>
                                            <td style="width:20%" class="fw-bold">Tipe Soal</td>
                                            <td>
                                                <select class="form-control" v-model="form.type">
                                                    <option value="multiple_choice">Pilihan Ganda</option>
                                                    <option value="essay">Essay</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="width:20%" class="fw-bold">Soal</td>
                                            <td>
                                                <RichTextEditor v-model="form.question" />
                                            </td>
                                        </tr>
                                        <tr v-if="form.type == 'multiple_choice'">
                                            <td style="width:20%" class="fw-bold">Pilihan A</td>
                                            <td>
                                                <RichTextEditor v-model="form.option_1" :min-height="130" />
                                            </td>
                                        </tr>
                                        <tr v-if="form.type == 'multiple_choice'">
                                            <td style="width:20%" class="fw-bold">Pilihan B</td>
                                            <td>
                                                <RichTextEditor v-model="form.option_2" :min-height="130" />
                                            </td>
                                        </tr>
                                        <tr v-if="form.type == 'multiple_choice'">
                                            <td style="width:20%" class="fw-bold">Pilihan C</td>
                                            <td>
                                                <RichTextEditor v-model="form.option_3" :min-height="130" />
                                            </td>
                                        </tr>
                                        <tr v-if="form.type == 'multiple_choice'">
                                            <td style="width:20%" class="fw-bold">Pilihan D</td>
                                            <td>
                                                <RichTextEditor v-model="form.option_4" :min-height="130" />
                                            </td>
                                        </tr>
                                        <tr v-if="form.type == 'multiple_choice'">
                                            <td style="width:20%" class="fw-bold">Pilihan E</td>
                                            <td>
                                                <RichTextEditor v-model="form.option_5" :min-height="130" />
                                            </td>
                                        </tr>
                                        <tr v-if="form.type == 'multiple_choice'">
                                            <td style="width:20%" class="fw-bold">Jawaban Benar</td>
                                            <td>
                                                <select class="form-control" v-model="form.answer">
                                                    <option value="1">A</option>
                                                    <option value="2">B</option>
                                                    <option value="3">C</option>
                                                    <option value="4">D</option>
                                                    <option value="5">E</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="width:20%" class="fw-bold">Kategori</td>
                                            <td>
                                                <input type="text" class="form-control" placeholder="Contoh: Aljabar, Aritmetika" v-model="form.category">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="width:20%" class="fw-bold">Tingkat Kesulitan</td>
                                            <td>
                                                <select class="form-control" v-model="form.difficulty">
                                                    <option value="easy">Mudah</option>
                                                    <option value="medium">Sedang</option>
                                                    <option value="hard">Sulit</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="width:20%" class="fw-bold">Pembahasan</td>
                                            <td>
                                                <RichTextEditor v-model="form.explanation" :min-height="180" />
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <button type="submit" class="btn btn-md btn-primary border-0 shadow me-2">Simpan</button>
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
            RichTextEditor,
        },

        //props
        props: {
            errors: Object,
            exam: Object,
            question: Object,
        },

        //inisialisasi composition API
        setup(props) {

            //define form with reactive
            const form = reactive({
                type: props.question.type || 'multiple_choice',
                question: props.question.question,
                option_1: props.question.option_1,
                option_2: props.question.option_2,
                option_3: props.question.option_3,
                option_4: props.question.option_4,
                option_5: props.question.option_5,
                answer: props.question.answer,
                category: props.question.category || '',
                difficulty: props.question.difficulty || 'medium',
                explanation: props.question.explanation || '',
            });

            //method "submit"
            const submit = () => {

                //send data to server
                router.put(`/admin/exams/${props.exam.id}/questions/${props.question.id}/update`, {
                    //data
                    type: form.type,
                    question: form.question,
                    option_1: form.option_1,
                    option_2: form.option_2,
                    option_3: form.option_3,
                    option_4: form.option_4,
                    option_5: form.option_5,
                    answer: form.answer,
                    category: form.category,
                    difficulty: form.difficulty,
                    explanation: form.explanation,
                }, {
                    onSuccess: () => {
                        //show success alert
                        Swal.fire({
                            title: 'Success!',
                            text: 'Soal Ujian Berhasil Dipdate!.',
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    },
                });

            }

            //return
            return {
                form,
                submit,
            }

        }

    }

</script>

<style>

</style>
