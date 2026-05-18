<template>
    <div v-if="show" class="modal fade" :class="{ 'show': show }" tabindex="-1" aria-hidden="true" style="display:block;" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Akhiri Ujian ?</h5>
                </div>
                <div class="modal-body">
                    Setelah mengakhiri ujian, Anda tidak dapat kembali ke ujian ini lagi. Yakin akan mengakhiri ujian?
                    <div class="table-responsive mt-3">
                        <table class="table table-sm table-bordered mb-0">
                            <tbody>
                                <tr>
                                    <td>Total Soal</td>
                                    <td class="fw-bold">{{ examProgress.total_questions }}</td>
                                </tr>
                                <tr>
                                    <td>Belum Dijawab</td>
                                    <td class="fw-bold">{{ examProgress.unanswered_count }}</td>
                                </tr>
                                <tr>
                                    <td>Ragu-ragu</td>
                                    <td class="fw-bold">{{ examProgress.flagged_count }}</td>
                                </tr>
                                <tr v-if="examProgress.empty_essay_count > 0">
                                    <td>Essay Kosong</td>
                                    <td class="fw-bold">{{ examProgress.empty_essay_count }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button @click.prevent="$emit('confirm')" type="button" class="btn btn-primary">Ya, Akhiri</button>
                    <button @click.prevent="$emit('cancel')" type="button" class="btn btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    export default {
        props: {
            show: Boolean,
            examProgress: Object,
        },
        emits: ['confirm', 'cancel'],
    }
</script>
