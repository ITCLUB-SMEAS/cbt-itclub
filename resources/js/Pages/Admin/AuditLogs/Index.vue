<template>
    <Head>
        <title>Audit Log - Aplikasi Ujian Online</title>
    </Head>
    <div class="container-fluid mb-5 mt-5">
        <div class="row">
            <div class="col-md-12">
                <form @submit.prevent="handleSearch" class="mb-3">
                    <div class="input-group">
                        <input type="text" class="form-control border-0 shadow" v-model="search" placeholder="cari event atau deskripsi...">
                        <span class="input-group-text border-0 shadow">
                            <i class="fa fa-search"></i>
                        </span>
                    </div>
                </form>

                <div class="card border-0 shadow">
                    <div class="card-body">
                        <h5><i class="fa fa-history"></i> Audit Log Admin</h5>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-bordered table-centered table-nowrap mb-0 rounded">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Event</th>
                                        <th>Admin</th>
                                        <th>Deskripsi</th>
                                        <th>Metadata</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="log in audit_logs.data" :key="log.id">
                                        <td class="fw-bold">{{ log.event }}</td>
                                        <td>{{ log.user?.name || '-' }}</td>
                                        <td>{{ log.description || '-' }}</td>
                                        <td><code>{{ log.metadata || '-' }}</code></td>
                                        <td>{{ log.created_at }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <Pagination :links="audit_logs.links" align="end" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    import LayoutAdmin from '../../../Layouts/Admin.vue';
    import Pagination from '../../../Components/Pagination.vue';

    import {
        Head,
        router
    } from '@inertiajs/vue3';

    import {
        ref
    } from 'vue';

    export default {
        layout: LayoutAdmin,

        components: {
            Head,
            Pagination
        },

        props: {
            audit_logs: Object,
            filters: Object,
        },

        setup(props) {
            const search = ref(props.filters.q || '');

            const handleSearch = () => {
                router.get('/admin/audit-logs', {
                    q: search.value,
                });
            }

            return {
                search,
                handleSearch,
            }
        },
    }
</script>
