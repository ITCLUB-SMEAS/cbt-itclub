<template>
    <Head>
        <title>Bank Soal - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="card border-0 shadow mb-4">
                    <div class="card-body">
                        <h5><i class="fa fa-database"></i> Filter Bank Soal</h5>
                        <hr>
                        <form @submit.prevent="filter">
                            <div class="row">
                                <div class="col-md-5 mb-2">
                                    <input type="text" class="form-control" placeholder="Cari soal atau kategori..." v-model="form.q">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <select class="form-select" v-model="form.category">
                                        <option value="">Semua Kategori</option>
                                        <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <select class="form-select" v-model="form.difficulty">
                                        <option value="">Semua Level</option>
                                        <option value="easy">Mudah</option>
                                        <option value="medium">Sedang</option>
                                        <option value="hard">Sulit</option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <button type="submit" class="btn btn-md btn-primary border-0 shadow w-100"><i class="fa fa-filter"></i> Filter</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-question-circle"></i> Daftar Soal</h5>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width:5%">No.</th>
                                        <th>Soal</th>
                                        <th>Ujian</th>
                                        <th>Kategori</th>
                                        <th>Level</th>
                                        <th>Pembahasan</th>
                                        <th style="width:20%">Salin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(question, index) in questions.data" :key="question.id">
                                        <td class="fw-bold text-center">{{ ++index + (questions.current_page - 1) * questions.per_page }}</td>
                                        <td><RichTextContent :html="question.question" /></td>
                                        <td>
                                            <div>{{ question.exam.title }}</div>
                                            <small>{{ question.exam.lesson.title }} - {{ question.exam.classroom.title }}</small>
                                        </td>
                                        <td>{{ question.category || '-' }}</td>
                                        <td>{{ difficultyLabel(question.difficulty) }}</td>
                                        <td>
                                            <span v-if="question.explanation" class="badge bg-success">Ada</span>
                                            <span v-else class="badge bg-secondary">Kosong</span>
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <select class="form-select" v-model="copyTargets[question.id]">
                                                    <option value="">Pilih Ujian</option>
                                                    <option v-for="exam in exams" :key="exam.id" :value="exam.id">
                                                        {{ exam.title }}
                                                    </option>
                                                </select>
                                                <button class="btn btn-sm btn-primary" type="button" @click.prevent="copyQuestion(question.id)">Salin</button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <Pagination :links="questions.links" align="end" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    import LayoutAdmin from '../../../Layouts/Admin.vue';
    import Pagination from '../../../Components/Pagination.vue';
    import RichTextContent from '../../../Components/RichTextContent.vue';

    import {
        Head,
        router
    } from '@inertiajs/vue3';

    import { reactive } from 'vue';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
            Pagination,
            RichTextContent,
        },

        props: {
            questions: Object,
            categories: Array,
            exams: Array,
            filters: Object,
        },

        setup(props) {

            const form = reactive({
                q: props.filters.q || '',
                category: props.filters.category || '',
                difficulty: props.filters.difficulty || '',
            });

            const copyTargets = reactive({});

            const filter = () => {
                router.get('/admin/question-bank', {
                    q: form.q,
                    category: form.category,
                    difficulty: form.difficulty,
                });
            }

            const difficultyLabel = (difficulty) => {
                if (difficulty === 'easy') {
                    return 'Mudah';
                }

                if (difficulty === 'hard') {
                    return 'Sulit';
                }

                return 'Sedang';
            }

            const copyQuestion = (questionId) => {
                if (!copyTargets[questionId]) {
                    return;
                }

                router.post(`/admin/question-bank/${questionId}/copy`, {
                    exam_id: copyTargets[questionId],
                });
            }

            return {
                form,
                copyTargets,
                filter,
                difficultyLabel,
                copyQuestion,
            }

        },
    }
</script>

<style>

</style>
