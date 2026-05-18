<template>
    <div v-if="antiCheat.enabled" class="alert alert-warning border-0 shadow">
        <i class="fa fa-shield-alt"></i> Anti cheat aktif. Pelanggaran:
        <strong>{{ violationCount }}</strong>/<strong>{{ antiCheat.violation_limit }}</strong>
    </div>
</template>

<script>
    export default {
        props: {
            antiCheat: Object,
            violationCount: Number,
        },
    }
</script>
