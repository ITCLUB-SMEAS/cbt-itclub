<template>
    <Head>
        <title>Ujian Dengan Nomor Soal : {{ page }} - Aplikasi Ujian Online</title>
    </Head>
    <AntiCheatAlert :anti-cheat="anti_cheat" :violation-count="antiCheatViolationCount" />
    <div v-if="anti_cheat.audio_monitoring?.enabled && audioMonitoringStatus" class="alert alert-info border-0 shadow">
        <i class="fa fa-microphone"></i> {{ audioMonitoringStatus }}
    </div>
    <div class="row mb-5">
        <div class="col-md-7">
            <div class="card border-0 shadow">
                <div class="card-header">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="mb-0">Soal No. <strong class="fw-bold">{{ page }}</strong></h5>
                        </div>
                        <div>
                            <VueCountdown :time="duration" @progress="handleChangeDuration" @end="handleCountdownEnd" v-slot="{ hours, minutes, seconds }">
                                <span class="badge bg-info p-2"> <i class="fa fa-clock"></i> {{ hours }} jam,
                                    {{ minutes }} menit, {{ seconds }} detik.</span>
                            </VueCountdown>
                        </div>
                    </div>
                </div>
                <div class="card-body">

                    <div v-if="question_active !== null">

                        <div>
                            <RichTextContent :html="question_active.question.question" />
                        </div>

                        <div v-if="question_active.question.type == 'essay'">
                            <textarea class="form-control mb-2" rows="8" v-model="essayAnswer" @input="scheduleEssayAutosave(question_active.question.exam.id, question_active.question.id)" placeholder="Tulis jawaban essay di sini"></textarea>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <button @click.prevent="submitEssayAnswer(question_active.question.exam.id, question_active.question.id)" class="btn btn-info btn-sm">
                                    Simpan Jawaban
                                </button>
                                <span v-if="essaySaveStatus" class="small text-muted">{{ essaySaveStatus }}</span>
                            </div>
                        </div>

                        <table v-else>
                            <tbody>
                                <tr v-for="(answer, index) in answer_order" :key="index">
                                    <td width="50" style="padding: 10px;">
                                        
                                        <button v-if="answer == question_active.answer" class="btn btn-info btn-sm w-100 shdaow">{{ options[index] }}</button>

                                        <button v-else @click.prevent="submitAnswer(question_active.question.exam.id, question_active.question.id, answer)" class="btn btn-outline-info btn-sm w-100 shdaow">{{ options[index] }}</button>
                                            
                                    </td>
                                    <td style="padding: 10px;">
                                        <RichTextContent :html="question_active.question['option_'+answer]" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <button @click.prevent="toggleFlagQuestion" class="btn btn-sm mt-3" :class="question_active.is_flagged ? 'btn-warning' : 'btn-outline-warning'">
                            <i class="fa fa-flag me-1"></i> {{ question_active.is_flagged ? 'Ragu-ragu' : 'Tandai Ragu-ragu' }}
                        </button>

                    </div>

                    <div v-else>
                        <div class="alert alert-danger border-0 shadow">
                            <i class="fa fa-exclamation-triangle"></i> Soal Tidak Ditemukan!.
                        </div>
                    </div>

                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <div class="text-start">
                            <button v-if="page > 1" @click.prevent="prevPage" type="button" class="btn btn-gray-400 btn-sm btn-block mb-2">Sebelumnya</button>
                        </div>
                        <div class="text-end">
                            <button v-if="page < Object.keys(all_questions).length" @click.prevent="nextPage" type="button" class="btn btn-gray-400 btn-sm">Selanjutnya</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <ExamProgressPanel
                :all-questions="all_questions"
                :page="page"
                :exam-progress="exam_progress"
                @question-click="clickQuestion"
                @end-request="showModalEndExam = true"
            />
        </div>
    </div>

    <EndExamModal
        :show="showModalEndExam"
        :exam-progress="exam_progress"
        @confirm="endExam()"
        @cancel="showModalEndExam = false"
    />

</template>

<script>
    import AntiCheatAlert from '../../../Components/Student/AntiCheatAlert.vue';
    import EndExamModal from '../../../Components/Student/EndExamModal.vue';
    import ExamProgressPanel from '../../../Components/Student/ExamProgressPanel.vue';
    import RichTextContent from '../../../Components/RichTextContent.vue';

    //import layout student
    import LayoutStudent from '../../../Layouts/Student.vue';

    //import Head and Link from Inertia
    import {
        Head,
        Link,
        router
    } from '@inertiajs/vue3';

    //import ref
    import {
        ref
        , onMounted
        , onBeforeUnmount
    } from 'vue';

    //import VueCountdown
    import VueCountdown from '@chenfengyuan/vue-countdown';

    //import axios
    import axios from 'axios';
    
    //import sweet alert2
    import Swal from 'sweetalert2';

    export default {
        //layout
        layout: LayoutStudent,

        //register components
        components: {
            AntiCheatAlert,
            EndExamModal,
            ExamProgressPanel,
            Head,
            Link,
            RichTextContent,
            VueCountdown
        },

        //props
        props: {
            id: Number,
            page: Number,
            exam_group: Object,
            all_questions: Array,
            question_answered: Number,
            question_active: Object,
            answer_order: Array,
            duration: Object,
            anti_cheat: Object,
            exam_progress: Object,
        },

        //composition API
        setup(props) {

            //define options for answer
            let options = ["A", "B", "C", "D", "E"];

            //define state counter
            const counter = ref(0);

            //define state duration
            const duration = ref(props.duration.duration);

            //define state anti cheat
            const antiCheatViolationCount = ref(props.anti_cheat.violation_count);
            const essayAnswer = ref(props.question_active?.essay_answer || '');
            const essaySaveStatus = ref('');
            const essaySaveTimer = ref(null);
            const lastAntiCheatEvents = {};
            const antiCheatEnded = ref(false);
            const examSubmitLocked = ref(false);
            const audioMonitoringActive = ref(false);
            const audioMonitoringStatus = ref('');
            const audioContext = ref(null);
            const audioStream = ref(null);
            const audioAnimationFrame = ref(null);
            const audioAboveThresholdSince = ref(null);
            const lastAudioNoiseEventAt = ref(0);

            const sendAntiCheatEvent = ((eventType, metadata = {}) => {

                if (!props.anti_cheat.enabled || antiCheatEnded.value) {
                    return;
                }

                const now = Date.now();

                if (lastAntiCheatEvents[eventType] && now - lastAntiCheatEvents[eventType] < 3000) {
                    return;
                }

                lastAntiCheatEvents[eventType] = now;

                axios.post(props.anti_cheat.event_url, {
                    event_type: eventType,
                    metadata: {
                        page: props.page,
                        question_id: props.question_active?.question_id,
                        path: window.location.pathname,
                        triggered_at: new Date().toISOString(),
                        ...metadata,
                    },
                }).then((response) => {
                    antiCheatViolationCount.value = response.data.violation_count;

                    if (response.data.ended) {
                        antiCheatEnded.value = true;

                        Swal.fire({
                            title: 'Ujian Diakhiri',
                            text: 'Batas pelanggaran anti cheat sudah tercapai.',
                            icon: 'warning',
                            showConfirmButton: false,
                            timer: 2500
                        }).then(() => {
                            window.location.href = response.data.redirect_url;
                        });
                    } else {
                        Swal.fire({
                            title: 'Peringatan Anti Cheat',
                            text: `Pelanggaran ${response.data.violation_count}/${response.data.violation_limit}.`,
                            icon: 'warning',
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    }
                });

            });

            const handleVisibilityChange = (() => {
                if (document.hidden) {
                    sendAntiCheatEvent('tab_hidden', {
                        source: 'visibilitychange',
                    });
                }
            });

            const handleWindowBlur = (() => {
                sendAntiCheatEvent('window_blur', {
                    source: 'window.blur',
                });
            });

            const handleContextMenu = ((event) => {
                event.preventDefault();
                sendAntiCheatEvent('context_menu', {
                    source: 'contextmenu',
                });
            });

            const handleClipboard = ((event) => {
                sendAntiCheatEvent(event.type, {
                    source: event.type,
                });
            });

            const handleKeydown = ((event) => {
                const key = event.key.toLowerCase();
                const usesModifier = event.ctrlKey || event.metaKey;
                const devtoolsShortcut = event.key === 'F12'
                    || (usesModifier && event.shiftKey && ['i', 'j', 'c'].includes(key))
                    || (usesModifier && key === 'u');

                if (devtoolsShortcut) {
                    event.preventDefault();
                    sendAntiCheatEvent('devtools_shortcut', {
                        key: event.key,
                        ctrl: event.ctrlKey,
                        meta: event.metaKey,
                        shift: event.shiftKey,
                    });
                }
            });

            const handleFullscreenChange = (() => {
                if (!document.fullscreenElement) {
                    sendAntiCheatEvent('fullscreen_exit', {
                        source: 'fullscreenchange',
                    });
                }
            });

            const stopAudioMonitoring = (() => {
                if (audioAnimationFrame.value) {
                    cancelAnimationFrame(audioAnimationFrame.value);
                    audioAnimationFrame.value = null;
                }

                if (audioStream.value) {
                    audioStream.value.getTracks().forEach((track) => track.stop());
                    audioStream.value = null;
                }

                if (audioContext.value) {
                    audioContext.value.close();
                    audioContext.value = null;
                }

                audioMonitoringActive.value = false;
            });

            const monitorAudioLevel = ((analyser, dataArray) => {
                analyser.getByteTimeDomainData(dataArray);

                const samples = Array.from(dataArray).map((value) => (value - 128) / 128);
                const average = Math.sqrt(samples.reduce((total, sample) => total + (sample * sample), 0) / samples.length);
                const peak = Math.max(...samples.map((sample) => Math.abs(sample)));
                const threshold = parseFloat(props.anti_cheat.audio_monitoring.threshold);
                const now = Date.now();

                if (average >= threshold || peak >= threshold) {
                    if (!audioAboveThresholdSince.value) {
                        audioAboveThresholdSince.value = now;
                    }

                    const durationMs = now - audioAboveThresholdSince.value;
                    const cooldownMs = props.anti_cheat.audio_monitoring.cooldown_seconds * 1000;

                    if (durationMs >= props.anti_cheat.audio_monitoring.duration_seconds * 1000 && now - lastAudioNoiseEventAt.value >= cooldownMs) {
                        lastAudioNoiseEventAt.value = now;
                        sendAntiCheatEvent('audio_noise', {
                            source: 'microphone',
                            peak: Number(peak.toFixed(4)),
                            average: Number(average.toFixed(4)),
                            threshold,
                            duration_ms: durationMs,
                        });
                    }
                } else {
                    audioAboveThresholdSince.value = null;
                }

                audioAnimationFrame.value = requestAnimationFrame(() => monitorAudioLevel(analyser, dataArray));
            });

            const startAudioMonitoring = (async () => {
                if (!props.anti_cheat.audio_monitoring?.enabled || audioMonitoringActive.value) {
                    return;
                }

                const AudioContextClass = window.AudioContext || window.webkitAudioContext;

                if (!navigator.mediaDevices?.getUserMedia || !AudioContextClass) {
                    audioMonitoringStatus.value = 'Browser tidak mendukung monitoring audio.';
                    sendAntiCheatEvent('microphone_denied', {
                        reason: 'unsupported_browser',
                    });
                    return;
                }

                try {
                    audioStream.value = await navigator.mediaDevices.getUserMedia({
                        audio: true,
                        video: false,
                    });
                    audioContext.value = new AudioContextClass();

                    const source = audioContext.value.createMediaStreamSource(audioStream.value);
                    const analyser = audioContext.value.createAnalyser();
                    analyser.fftSize = 2048;
                    source.connect(analyser);

                    audioMonitoringActive.value = true;
                    audioMonitoringStatus.value = 'Monitoring audio aktif.';
                    monitorAudioLevel(analyser, new Uint8Array(analyser.fftSize));
                } catch (error) {
                    audioMonitoringStatus.value = 'Akses microphone ditolak.';
                    sendAntiCheatEvent('microphone_denied', {
                        reason: error?.name || 'permission_denied',
                    });
                }
            });

            onMounted(() => {
                if (!props.anti_cheat.enabled) {
                    return;
                }

                document.addEventListener('visibilitychange', handleVisibilityChange);
                window.addEventListener('blur', handleWindowBlur);
                document.addEventListener('contextmenu', handleContextMenu);
                document.addEventListener('copy', handleClipboard);
                document.addEventListener('cut', handleClipboard);
                document.addEventListener('paste', handleClipboard);
                document.addEventListener('keydown', handleKeydown);
                document.addEventListener('fullscreenchange', handleFullscreenChange);
                startAudioMonitoring();
            });

            onBeforeUnmount(() => {
                if (essaySaveTimer.value) {
                    clearTimeout(essaySaveTimer.value);
                }

                document.removeEventListener('visibilitychange', handleVisibilityChange);
                window.removeEventListener('blur', handleWindowBlur);
                document.removeEventListener('contextmenu', handleContextMenu);
                document.removeEventListener('copy', handleClipboard);
                document.removeEventListener('cut', handleClipboard);
                document.removeEventListener('paste', handleClipboard);
                document.removeEventListener('keydown', handleKeydown);
                document.removeEventListener('fullscreenchange', handleFullscreenChange);
                stopAudioMonitoring();
            });

            //handleChangeDuration
            const handleChangeDuration = (() => {

                //decrement duration
                duration.value = duration.value - 1000;

                //increment counter
                counter.value = counter.value + 1;

                //cek jika durasi di atas 0
                if (duration.value > 0) {

                    //update duration if 10 seconds
                    if (counter.value % 10 == 1) {

                        //update duration
                        axios.put(`/student/exam-duration/update/${props.duration.id}`, {
                            duration: duration.value
                        }).then((response) => {
                            if (typeof response.data.duration === 'number') {
                                duration.value = response.data.duration;
                            }

                            if (response.data.redirect_url) {
                                window.location.href = response.data.redirect_url;
                            }
                        })

                    }

                }

            });

            //metohd prevPage
            const prevPage = (() => {

                //update duration
                axios.put(`/student/exam-duration/update/${props.duration.id}`, {
                    duration: duration.value
                });

                //redirect to prevPage
                router.get(`/student/exam/${props.id}/${props.page - 1}`);

            });

            //method nextPage
            const nextPage = (() => {

                //update duration
                axios.put(`/student/exam-duration/update/${props.duration.id}`, {
                    duration: duration.value
                });

                //redirect to nextPage
                router.get(`/student/exam/${props.id}/${props.page + 1}`);
            });

            //method clickQuestion
            const clickQuestion = ((index) => {

                //update duration
                axios.put(`/student/exam-duration/update/${props.duration.id}`, {
                    duration: duration.value
                });

                //redirect to questin
                router.get(`/student/exam/${props.id}/${index + 1}`);
            });

            //method submit answer
            const submitAnswer = ((exam_id, question_id, answer) => {

                router.post('/student/exam-answer', {
                    exam_id: exam_id,
                    exam_session_id: props.exam_group.exam_session.id,
                    question_id: question_id,
                    answer: answer,
                    duration: duration.value
                });

            });

            const submitEssayAnswer = ((exam_id, question_id) => {
                if (essaySaveTimer.value) {
                    clearTimeout(essaySaveTimer.value);
                    essaySaveTimer.value = null;
                }

                router.post('/student/exam-answer', {
                    exam_id: exam_id,
                    exam_session_id: props.exam_group.exam_session.id,
                    question_id: question_id,
                    essay_answer: essayAnswer.value,
                    duration: duration.value
                }, {
                    preserveScroll: true,
                    onStart: () => {
                        essaySaveStatus.value = 'Menyimpan...';
                    },
                    onSuccess: () => {
                        essaySaveStatus.value = 'Tersimpan';
                    },
                    onError: () => {
                        essaySaveStatus.value = 'Gagal menyimpan';
                    },
                });

            });

            const scheduleEssayAutosave = ((exam_id, question_id) => {
                if (essaySaveTimer.value) {
                    clearTimeout(essaySaveTimer.value);
                }

                essaySaveStatus.value = 'Menunggu autosave...';
                essaySaveTimer.value = setTimeout(() => {
                    submitEssayAnswer(exam_id, question_id);
                }, 1000);
            });

            const toggleFlagQuestion = (() => {
                if (! props.question_active) {
                    return;
                }

                router.post('/student/exam-answer/flag', {
                    answer_id: props.question_active.id,
                }, {
                    preserveScroll: true,
                });
            });

            //define state modal
            const showModalEndExam      = ref(false);

            const handleCountdownEnd = (() => {
                endExam('time_expired');
            });

            //method endExam
            const endExam = ((endedReason = 'submitted') => {

                if (examSubmitLocked.value) {
                    return;
                }

                examSubmitLocked.value = true;

                router.post('/student/exam-end', {
                    exam_group_id: props.exam_group.id,
                    exam_id: props.exam_group.exam.id,
                    exam_session_id: props.exam_group.exam_session.id,
                    ended_reason: endedReason,
                });

                //show success alert
                Swal.fire({
                    title: 'Success!',
                    text: 'Ujian Selesai!.',
                    icon: 'success',
                    showConfirmButton: false,
                    timer: 4000
                });           

            });
            
            //return
            return {
                options,
                duration,
                handleChangeDuration,
                prevPage,
                nextPage,
                clickQuestion,
                submitAnswer,
                submitEssayAnswer,
                scheduleEssayAutosave,
                toggleFlagQuestion,
                essayAnswer,
                essaySaveStatus,
                antiCheatViolationCount,
                audioMonitoringActive,
                audioMonitoringStatus,
                showModalEndExam,
                handleCountdownEnd,
                endExam,
            }

        }
    }

</script>

<style>

</style>
