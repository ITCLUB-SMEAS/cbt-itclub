<template>
    <Head>
        <title>Edit User Admin - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <Link href="/admin/users" class="btn btn-md btn-primary border-0 shadow mb-3" type="button">
                    <i class="fa fa-long-arrow-alt-left me-2"></i> Kembali
                </Link>
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-user-shield"></i> Edit User Admin</h5>
                        <hr>
                        <form @submit.prevent="submit">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Nama</label>
                                        <input type="text" class="form-control" v-model="form.name">
                                        <div v-if="errors.name" class="alert alert-danger mt-2">{{ errors.name }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Email</label>
                                        <input type="email" class="form-control" v-model="form.email">
                                        <div v-if="errors.email" class="alert alert-danger mt-2">{{ errors.email }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Password Baru</label>
                                        <input type="password" class="form-control" placeholder="Kosongkan jika tidak diganti" v-model="form.password">
                                        <div v-if="errors.password" class="alert alert-danger mt-2">{{ errors.password }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Role</label>
                                        <select class="form-select" v-model="form.role">
                                            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                                        </select>
                                        <div v-if="errors.role" class="alert alert-danger mt-2">{{ errors.role }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row" v-if="form.role === 'teacher' || form.role === 'proctor'">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Akses Kelas</label>
                                        <select class="form-select" multiple v-model="form.classroom_ids">
                                            <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">{{ classroom.title }}</option>
                                        </select>
                                        <div v-if="errors.classroom_ids" class="alert alert-danger mt-2">{{ errors.classroom_ids }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label>Akses Mata Pelajaran</label>
                                        <select class="form-select" multiple v-model="form.lesson_ids">
                                            <option v-for="lesson in lessons" :key="lesson.id" :value="lesson.id">{{ lesson.title }}</option>
                                        </select>
                                        <div v-if="errors.lesson_ids" class="alert alert-danger mt-2">{{ errors.lesson_ids }}</div>
                                    </div>
                                </div>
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
    import LayoutAdmin from '../../../Layouts/Admin.vue';

    import {
        Head,
        Link,
        router
    } from '@inertiajs/vue3';

    import { reactive } from 'vue';
    import Swal from 'sweetalert2';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
            Link
        },

        props: {
            errors: Object,
            managed_user: Object,
            roles: Array,
            classrooms: Array,
            lessons: Array,
        },

        setup(props) {
            const form = reactive({
                name: props.managed_user.name,
                email: props.managed_user.email,
                password: '',
                role: props.managed_user.role,
                classroom_ids: (props.managed_user.scoped_classrooms || []).map(classroom => classroom.id),
                lesson_ids: (props.managed_user.scoped_lessons || []).map(lesson => lesson.id),
            });

            const submit = () => {
                router.put(`/admin/users/${props.managed_user.id}`, form, {
                    onSuccess: () => {
                        Swal.fire({
                            title: 'Success!',
                            text: 'User admin berhasil diperbarui.',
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
            }
        }
    }
</script>
