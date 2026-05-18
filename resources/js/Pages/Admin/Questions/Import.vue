<template>
    <Head>
        <title>Import Soal Ujian - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <Link :href="`/admin/exams/${exam.id}`" class="btn btn-md btn-primary border-0 shadow mb-3 me-3" type="button"><i
                    class="fa fa-long-arrow-alt-left me-2"></i> Kembali</Link>
                <a href="/assets/excel/questions.xls" target="_blank"
                    class="btn btn-md btn-success border-0 shadow mb-3 text-white" type="button"><i
                        class="fa fa-file-excel me-2"></i> Contoh Format</a>
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-question-circle"></i> Import Soal</h5>
                        <hr>
                        <form @submit.prevent="previewImport">

                            <div class="mb-4">
                                <label>File Excel</label>
                                <input type="file" class="form-control" @input="form.file = $event.target.files[0]">
                                <div v-if="errors.file" class="alert alert-danger mt-2">
                                    {{ errors.file }}
                                </div>
                                <div v-if="errors[0]" class="alert alert-danger mt-2">
                                    {{ errors[0] }}
                                </div>
                            </div>

                            <button type="submit" class="btn btn-md btn-primary border-0 shadow me-2">Preview</button>
                            <button type="reset" class="btn btn-md btn-warning border-0 shadow">Reset</button>
                        </form>

                        <div v-if="preview.rows.length > 0" class="table-responsive mt-4">
                            <h6 class="fw-bold">Preview {{ preview.rows.length }} soal</h6>
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Soal</th>
                                        <th>Tipe</th>
                                        <th>Kategori</th>
                                        <th>Kesulitan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in preview.rows" :key="index">
                                        <td>{{ row.question }}</td>
                                        <td>{{ row.type == 'essay' ? 'Essay' : 'Pilihan Ganda' }}</td>
                                        <td>{{ row.category || '-' }}</td>
                                        <td>{{ row.difficulty || 'medium' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <button @click.prevent="confirmImport" class="btn btn-md btn-success border-0 shadow mt-3 text-white">
                                Import Preview
                            </button>
                        </div>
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
    import {
        reactive
    } from 'vue';

    //import sweet alert2
    import Swal from 'sweetalert2';

    export default {

        //layout
        layout: LayoutAdmin,

        //register components
        components: {
            Head,
            Link
        },

        //props
        props: {
            errors: Object,
            exam: Object,
            preview: Object,
        },

        //inisialisasi composition API
        setup(props) {

            //define form with reactive
            const form = reactive({
                file: '',
            });

            //method "submit"
            const previewImport = () => {

                //send data to server
                router.post(`/admin/exams/${props.exam.id}/questions/import/preview`, {
                    //data
                    file: form.file,
                }, {
                    onSuccess: () => {
                        //show success alert
                        Swal.fire({
                            title: 'Success!',
                            text: 'Preview soal berhasil dibuat.',
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    },
                });
            }

            const confirmImport = () => {
                router.post(`/admin/exams/${props.exam.id}/questions/import`, {
                    use_preview: true,
                }, {
                    onSuccess: () => {
                        Swal.fire({
                            title: 'Success!',
                            text: 'Import soal berhasil disimpan.',
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    },
                });
            }

            return {
                form,
                previewImport,
                confirmImport
            };

        }

    }

</script>

<style>

</style>
