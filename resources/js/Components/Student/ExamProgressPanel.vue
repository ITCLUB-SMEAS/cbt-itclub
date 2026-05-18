<template>
    <div class="card border-0 shadow">
        <div class="card-header text-center">
            <div class="badge bg-success p-2"> {{ examProgress.answered_count }} dikerjakan</div>
            <div class="badge bg-warning text-dark p-2 ms-2"> {{ examProgress.flagged_count }} ragu-ragu</div>
        </div>
        <div class="card-body" style="height: 330px;overflow-y: auto">
            <div v-for="(question, index) in allQuestions" :key="question.id || index">
                <div width="20%" style="width: 20%; float: left;">
                    <div style="padding: 5px;">
                        <button @click.prevent="$emit('question-click', index)" class="btn btn-sm w-100" :class="questionButtonClass(question, index)">
                            {{ index + 1 }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button @click="$emit('end-request')" class="btn btn-danger btn-md border-0 shadow w-100">Akhiri Ujian</button>
        </div>
    </div>
</template>

<script>
    export default {
        props: {
            allQuestions: Array,
            page: Number,
            examProgress: Object,
        },
        emits: ['question-click', 'end-request'],
        setup(props) {
            const questionButtonClass = ((question, index) => {
                if (index + 1 === props.page) {
                    return 'btn-gray-400';
                }

                if (question.is_flagged) {
                    return 'btn-warning';
                }

                if (question.answer != 0 || question.essay_answer) {
                    return 'btn-info';
                }

                return 'btn-outline-info';
            });

            return {
                questionButtonClass,
            }
        },
    }
</script>
