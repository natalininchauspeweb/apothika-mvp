<script setup>
import { computed, inject, onMounted, ref } from 'vue';
import {
  Award,
  CalendarDays,
  CheckCircle2,
  Coins,
  Flower2,
  Leaf,
  Lightbulb,
  Lock,
  Play,
  Snowflake,
  Sparkles,
  Sun,
  XCircle,
} from 'lucide-vue-next';
import { answerPatientTrivia, fetchPatientTrivias } from '../../services/patient';
import { updateLocalPoints } from '../../services/auth';
import { globalFeedbackKey } from '../../symbols/inject';
import BaseLoader from '../../components/BaseLoader.vue';
import LoaderButton from '../../components/form/LoaderButton.vue';
import BaseButton from '../../components/form/BaseButton.vue';

const feedback = inject(globalFeedbackKey);

const SEASON_STYLE_MAP = {
  summer: {
    icon: Sun,
    badgeClass: 'bg-amber-100 text-amber-900 border-amber-300',
  },
  autumn: {
    icon: Leaf,
    badgeClass: 'bg-orange-100 text-orange-900 border-orange-300',
  },
  winter: {
    icon: Snowflake,
    badgeClass: 'bg-sky-100 text-sky-900 border-sky-300',
  },
  spring: {
    icon: Flower2,
    badgeClass: 'bg-emerald-100 text-emerald-900 border-emerald-300',
  },
  all_year: {
    icon: CalendarDays,
    badgeClass: 'bg-gray-100 text-brand-primary border-gray-300',
  },
};

const trivias = ref([]);
const seasons = ref([]);
const currentSeason = ref('summer');
const selectedSeason = ref('all');
const isLoading = ref(true);

// Estado de la trivia que el cliente está respondiendo actualmente
const activeTriviaId = ref(null);
const selectedOption = ref(null);
const isSubmitting = ref(false);
const lastResult = ref(null);

// Progreso honesto: solo cuenta las trivias habilitadas en la fecha actual
const unlockedTrivias = computed(() => trivias.value.filter((t) => t.is_unlocked));
const completedCount = computed(
  () => unlockedTrivias.value.filter((t) => t.completed).length
);
const totalCount = computed(() => unlockedTrivias.value.length);
const progressPercent = computed(() => {
  if (!totalCount.value) return 0;
  return Math.round((completedCount.value / totalCount.value) * 100);
});

const seasonCounts = computed(() => {
  const counts = { all: trivias.value.length };
  for (const item of trivias.value) {
    const key = item.season || 'all_year';
    counts[key] = (counts[key] || 0) + 1;
  }
  return counts;
});

const selectedSeasonMeta = computed(
  () => seasons.value.find((s) => s.key === selectedSeason.value) || null
);

const filteredTrivias = computed(() => {
  if (selectedSeason.value === 'all') return trivias.value;
  return trivias.value.filter((t) => (t.season || 'all_year') === selectedSeason.value);
});

const pendingTrivias = computed(() =>
  filteredTrivias.value.filter((t) => t.is_unlocked && !t.completed)
);
const lockedTrivias = computed(() =>
  filteredTrivias.value.filter((t) => !t.is_unlocked && !t.completed)
);
const completedTrivias = computed(() =>
  filteredTrivias.value.filter((t) => t.completed)
);

const activeTrivia = computed(
  () =>
    filteredTrivias.value.find((t) => t.id === activeTriviaId.value && t.is_unlocked) ||
    null
);

function getSeasonIcon(seasonKey) {
  return SEASON_STYLE_MAP[seasonKey]?.icon || CalendarDays;
}

function getSeasonBadgeClass(seasonKey) {
  return SEASON_STYLE_MAP[seasonKey]?.badgeClass || SEASON_STYLE_MAP.all_year.badgeClass;
}

async function loadTrivias() {
  isLoading.value = true;
  try {
    const data = await fetchPatientTrivias();
    trivias.value = data.trivias || [];
    seasons.value = data.seasons || [];
    currentSeason.value = data.current_season || 'summer';

    // Abrimos automáticamente la primera trivia habilitada y pendiente
    const firstPending = trivias.value.find((t) => t.is_unlocked && !t.completed);
    activeTriviaId.value = firstPending ? firstPending.id : null;
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos cargar las trivias de bienestar.',
    });
  } finally {
    isLoading.value = false;
  }
}

function handleSeasonChange(seasonKey) {
  if (selectedSeason.value === seasonKey) return;
  selectedSeason.value = seasonKey;
  selectedOption.value = null;
  lastResult.value = null;

  const firstPending = pendingTrivias.value[0] || null;
  activeTriviaId.value = firstPending ? firstPending.id : null;
}

function selectTrivia(triviaId) {
  const target = trivias.value.find((t) => t.id === triviaId);
  if (!target || !target.is_unlocked) return;

  activeTriviaId.value = triviaId;
  selectedOption.value = null;
  lastResult.value = null;
}

async function handleAnswer() {
  if (!activeTrivia.value || selectedOption.value === null || isSubmitting.value) return;

  isSubmitting.value = true;
  feedback.clear();

  try {
    const result = await answerPatientTrivia(activeTrivia.value.id, selectedOption.value);

    lastResult.value = {
      triviaId: activeTrivia.value.id,
      ...result,
    };

    // Actualizamos el estado local de esa trivia y el saldo global del cliente
    trivias.value = trivias.value.map((item) =>
      item.id === activeTrivia.value.id
        ? {
            ...item,
            completed: true,
            answered_correctly: result.correct,
            explanation: result.explanation,
          }
        : item
    );

    updateLocalPoints(result.points_balance);

    feedback.show({
      type: result.correct ? 'success' : 'info',
      message: result.message,
    });
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos registrar tu respuesta.',
    });
  } finally {
    isSubmitting.value = false;
  }
}

function goToNextPending() {
  const next = pendingTrivias.value[0] || null;
  activeTriviaId.value = next ? next.id : null;
  selectedOption.value = null;
  lastResult.value = null;
}

onMounted(() => {
  loadTrivias();
});
</script>

<template>
  <main class="max-w-3xl mx-auto w-full px-4 py-6 space-y-6">
    <!-- Cabecera y barra de progreso -->
    <section class="card-duo p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
          <p class="text-xs font-bold uppercase tracking-wider text-brand-secondary inline-flex items-center gap-1.5">
            <Sparkles class="w-4 h-4" aria-hidden="true" />
            <span>Aprendé y sumá puntos</span>
          </p>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-primary">
            Trivias de bienestar
          </h1>
        </div>

        <div class="px-4 py-2 rounded-2xl bg-brand-surface text-brand-primary font-extrabold text-sm">
          {{ completedCount }} / {{ totalCount }} activas completadas
        </div>
      </div>

      <div class="space-y-1.5">
        <div
          role="progressbar"
          :aria-valuenow="progressPercent"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-label="Progreso de trivias habilitadas completadas"
          class="h-3.5 w-full rounded-full bg-gray-200 overflow-hidden"
        >
          <div
            class="h-full rounded-full bg-brand-secondary transition-all duration-300"
            :style="{ width: `${progressPercent}%` }"
          />
        </div>
        <p class="text-xs text-brand-muted">
          Podés responder las trivias de la temporada actual y las permanentes. Las de próximas estaciones se desbloquean automáticamente cuando llega su fecha.
        </p>
      </div>

      <!-- Filtro por temporada -->
      <div v-if="!isLoading && seasons.length > 0" class="pt-2 border-t border-gray-100 space-y-2.5">
        <div
          role="group"
          aria-label="Filtrar trivias por temporada"
          class="flex flex-wrap gap-2"
        >
          <button
            type="button"
            :aria-pressed="selectedSeason === 'all'"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border-2 transition cursor-pointer"
            :class="
              selectedSeason === 'all'
                ? 'bg-brand-primary border-brand-primary text-white'
                : 'bg-white border-gray-200 text-brand-muted hover:border-brand-secondary hover:text-brand-primary'
            "
            @click="handleSeasonChange('all')"
          >
            <span>Todas</span>
            <span class="opacity-80">({{ seasonCounts.all || 0 }})</span>
          </button>

          <button
            v-for="season in seasons"
            :key="season.key"
            type="button"
            :aria-pressed="selectedSeason === season.key"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border-2 transition cursor-pointer"
            :class="
              selectedSeason === season.key
                ? 'bg-brand-primary border-brand-primary text-white'
                : season.is_unlocked
                  ? 'bg-white border-gray-200 text-brand-muted hover:border-brand-secondary hover:text-brand-primary'
                  : 'bg-gray-50 border-gray-200 text-brand-muted/80 hover:border-gray-300'
            "
            @click="handleSeasonChange(season.key)"
          >
            <component :is="getSeasonIcon(season.key)" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>{{ season.label }}</span>
            <span
              v-if="season.is_current"
              class="text-[10px] uppercase px-1.5 py-0.5 rounded-full bg-game-gold/80 text-brand-primary font-extrabold"
            >
              Hoy
            </span>
            <Lock
              v-else-if="!season.is_unlocked"
              class="w-3 h-3 opacity-75"
              aria-hidden="true"
            />
            <span class="opacity-80">({{ seasonCounts[season.key] || 0 }})</span>
          </button>
        </div>

        <p
          v-if="selectedSeasonMeta"
          class="text-xs text-brand-muted bg-brand-surface/75 rounded-xl px-3.5 py-2"
        >
          <strong class="text-brand-primary">{{ selectedSeasonMeta.label }} ({{ selectedSeasonMeta.months }}):</strong>
          {{ selectedSeasonMeta.tagline }}.
          <span v-if="!selectedSeasonMeta.is_unlocked" class="font-semibold text-brand-primary">
            Se habilita al comenzar esta temporada.
          </span>
        </p>
      </div>
    </section>

    <!-- Estado de carga -->
    <div
      v-if="isLoading"
      role="status"
      aria-live="polite"
      class="card-duo p-10 flex flex-col items-center gap-3 text-sm text-brand-muted"
    >
      <BaseLoader color="#28A2A5" size="md" />
      <p>Preparando tus desafíos de salud...</p>
    </div>

    <template v-else>
      <!-- Tarjeta interactiva de Trivia activa (solo habilitadas hoy) -->
      <section v-if="activeTrivia" class="card-duo p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-1 rounded-full bg-brand-secondary/15 text-brand-primary font-bold text-xs uppercase tracking-wide">
              {{ activeTrivia.category }}
            </span>

            <span
              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-xs font-bold"
              :class="getSeasonBadgeClass(activeTrivia.season)"
            >
              <component :is="getSeasonIcon(activeTrivia.season)" class="w-3.5 h-3.5" aria-hidden="true" />
              <span>{{ activeTrivia.season_label }}</span>
              <span v-if="activeTrivia.is_current_season" class="font-extrabold">· Temporada actual</span>
            </span>
          </div>

          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-game-gold/30 text-brand-primary font-extrabold text-xs">
            <Coins class="w-3.5 h-3.5" aria-hidden="true" />
            <span>+{{ activeTrivia.points_reward }} pts</span>
          </span>
        </div>

        <h2 class="text-lg sm:text-xl font-extrabold text-brand-primary leading-snug">
          {{ activeTrivia.question }}
        </h2>

        <!-- Opciones táctiles estilo Duolingo -->
        <div role="radiogroup" :aria-label="activeTrivia.question" class="space-y-3">
          <button
            v-for="(optionText, index) in activeTrivia.options"
            :key="index"
            type="button"
            role="radio"
            :aria-checked="selectedOption === index"
            :disabled="Boolean(lastResult) || isSubmitting"
            class="w-full text-left p-4 rounded-2xl border-2 border-b-4 transition flex items-start gap-3 cursor-pointer disabled:cursor-default"
            :class="[
              lastResult && index === lastResult.correct_option_index
                ? 'border-game-success bg-game-success/12 text-green-950 font-bold'
                : lastResult && selectedOption === index && !lastResult.correct
                  ? 'border-game-error bg-game-error/12 text-red-950 font-bold'
                  : selectedOption === index
                    ? 'border-brand-secondary bg-brand-secondary/10 text-brand-primary font-bold'
                    : 'border-gray-200 bg-white text-brand-text hover:border-brand-secondary/60',
            ]"
            @click="selectedOption = index"
          >
            <span
              class="w-7 h-7 rounded-lg border-2 text-xs font-extrabold inline-flex items-center justify-center shrink-0 mt-0.5"
              :class="
                selectedOption === index
                  ? 'border-brand-secondary bg-brand-secondary text-white'
                  : 'border-gray-300 text-brand-muted'
              "
            >
              {{ String.fromCharCode(65 + index) }}
            </span>
            <span class="text-sm leading-relaxed">{{ optionText }}</span>
          </button>
        </div>

        <!-- Botón de confirmar respuesta -->
        <div v-if="!lastResult" class="pt-1">
          <LoaderButton
            type="button"
            variant="primary"
            full-width
            :loading="isSubmitting"
            :disabled="selectedOption === null"
            @click="handleAnswer"
          >
            Comprobar respuesta
          </LoaderButton>
        </div>

        <!-- Panel de devolución educativa post-respuesta -->
        <div
          v-else
          role="status"
          aria-live="polite"
          class="rounded-2xl border-2 p-4 space-y-3"
          :class="
            lastResult.correct
              ? 'border-game-success bg-game-success/10 text-green-950'
              : 'border-game-warning bg-game-warning/15 text-amber-950'
          "
        >
          <div class="flex items-center gap-2 font-extrabold text-base">
            <CheckCircle2 v-if="lastResult.correct" class="w-5 h-5 text-game-success shrink-0" aria-hidden="true" />
            <XCircle v-else class="w-5 h-5 text-game-error shrink-0" aria-hidden="true" />
            <span>
              {{
                lastResult.correct
                  ? `¡Respuesta correcta! Sumaste +${lastResult.points_awarded} pts`
                  : 'Casi, pero hoy aprendiste algo clave'
              }}
            </span>
          </div>

          <p class="text-sm leading-relaxed flex items-start gap-2">
            <Lightbulb class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
            <span>{{ lastResult.explanation }}</span>
          </p>

          <BaseButton
            type="button"
            :variant="lastResult.correct ? 'success' : 'brandDark'"
            full-width
            @click="goToNextPending"
          >
            {{ pendingTrivias.length > 0 ? 'Siguiente trivia' : 'Ver mi resumen' }}
          </BaseButton>
        </div>
      </section>

      <!-- Estado: el cliente está explorando una temporada futura (bloqueada) -->
      <section
        v-else-if="selectedSeasonMeta && !selectedSeasonMeta.is_unlocked"
        class="card-duo p-8 text-center space-y-3 bg-brand-surface/50"
      >
        <div class="w-14 h-14 mx-auto rounded-2xl bg-white border-2 border-gray-200 text-brand-primary inline-flex items-center justify-center">
          <Lock class="w-7 h-7" aria-hidden="true" />
        </div>
        <h2 class="text-xl font-extrabold text-brand-primary">
          Temporada {{ selectedSeasonMeta.label }} · Próximamente ({{ selectedSeasonMeta.months }})
        </h2>
        <p class="text-sm text-brand-muted max-w-md mx-auto">
          Estas trivias de <strong>{{ selectedSeasonMeta.tagline.toLowerCase() }}</strong> se desbloquearán automáticamente cuando inicie la temporada para acompañarte en el momento justo del año.
        </p>
        <div class="pt-1">
          <button
            type="button"
            class="btn-duo inline-flex items-center gap-2 bg-brand-secondary text-white font-bold text-xs px-4 py-2 rounded-xl cursor-pointer"
            @click="handleSeasonChange(currentSeason)"
          >
            Ir a las trivias activas de hoy
          </button>
        </div>
      </section>

      <!-- Estado de todas las trivias habilitadas completadas -->
      <section v-else class="card-duo p-8 text-center space-y-3">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-game-gold/30 text-brand-primary inline-flex items-center justify-center">
          <Award class="w-8 h-8" aria-hidden="true" />
        </div>
        <h2 class="text-xl font-extrabold text-brand-primary">
          {{
            selectedSeason === 'all'
              ? '¡Completaste todas las trivias activas!'
              : `¡Completaste todas las trivias de ${selectedSeasonMeta?.label || 'esta temporada'}!`
          }}
        </h2>
        <p class="text-sm text-brand-muted max-w-md mx-auto">
          {{
            selectedSeason === 'all'
              ? 'Excelente trabajo cuidando tu salud preventiva. Podés repasar las explicaciones abajo o canjear tus puntos en el catálogo.'
              : 'Podés repasar tus respuestas abajo o seguir jugando con las demás trivias habilitadas.'
          }}
        </p>
        <div v-if="selectedSeason !== 'all'" class="pt-1">
          <button
            type="button"
            class="btn-duo inline-flex items-center gap-2 bg-brand-secondary text-white font-bold text-xs px-4 py-2 rounded-xl cursor-pointer"
            @click="handleSeasonChange('all')"
          >
            Ver todas las temporadas
          </button>
        </div>
      </section>

      <!-- Lista de otras trivias pendientes (habilitadas hoy) -->
      <section v-if="pendingTrivias.length > 1" class="space-y-3">
        <h2 class="text-base font-extrabold text-brand-primary">
          Más desafíos disponibles hoy ({{ pendingTrivias.length }})
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <article
            v-for="trivia in pendingTrivias"
            :key="trivia.id"
            class="card-duo p-4 flex flex-col justify-between gap-3"
            :class="trivia.id === activeTriviaId ? 'border-brand-secondary ring-2 ring-brand-secondary/20' : ''"
          >
            <div class="space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-brand-secondary">{{ trivia.category }}</span>
                <span class="font-extrabold text-brand-primary">+{{ trivia.points_reward }} pts</span>
              </div>

              <div>
                <span
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-bold"
                  :class="getSeasonBadgeClass(trivia.season)"
                >
                  <component :is="getSeasonIcon(trivia.season)" class="w-3 h-3" aria-hidden="true" />
                  <span>{{ trivia.season_label }}</span>
                </span>
              </div>

              <h3 class="text-sm font-bold text-brand-primary leading-snug">
                {{ trivia.question }}
              </h3>
            </div>

            <button
              type="button"
              class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold border-2 transition cursor-pointer"
              :class="
                trivia.id === activeTriviaId
                  ? 'bg-brand-secondary border-brand-secondary text-white'
                  : 'bg-white border-gray-200 text-brand-primary hover:border-brand-secondary'
              "
              @click="selectTrivia(trivia.id)"
            >
              <Play class="w-3.5 h-3.5" aria-hidden="true" />
              <span>{{ trivia.id === activeTriviaId ? 'Jugando ahora' : 'Responder esta' }}</span>
            </button>
          </article>
        </div>
      </section>

      <!-- Vista previa de próximas temporadas (bloqueadas hasta su fecha) -->
      <section v-if="lockedTrivias.length > 0" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-base font-extrabold text-brand-primary inline-flex items-center gap-2">
            <Lock class="w-4 h-4 text-brand-muted" aria-hidden="true" />
            <span>Próximos desafíos de temporada ({{ lockedTrivias.length }})</span>
          </h2>
          <span class="text-xs text-brand-muted">Se habilitan según el calendario estacional</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <article
            v-for="trivia in lockedTrivias"
            :key="trivia.id"
            class="card-duo p-4 flex flex-col justify-between gap-3 bg-gray-50/90 opacity-85"
          >
            <div class="space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-brand-muted">{{ trivia.category }}</span>
                <span class="font-extrabold text-brand-muted">+{{ trivia.points_reward }} pts</span>
              </div>

              <div>
                <span
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-bold"
                  :class="getSeasonBadgeClass(trivia.season)"
                >
                  <component :is="getSeasonIcon(trivia.season)" class="w-3 h-3" aria-hidden="true" />
                  <span>{{ trivia.season_label }} · {{ trivia.season_months }}</span>
                </span>
              </div>

              <h3 class="text-sm font-bold text-brand-primary/85 leading-snug">
                {{ trivia.question }}
              </h3>
            </div>

            <div class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold border-2 border-dashed border-gray-300 bg-white/70 text-brand-muted">
              <Lock class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              <span>Disponible en {{ trivia.season_label }} ({{ trivia.season_months }})</span>
            </div>
          </article>
        </div>
      </section>

      <!-- Repaso de trivias ya respondidas -->
      <section v-if="completedTrivias.length > 0" class="space-y-3">
        <h2 class="text-base font-extrabold text-brand-primary">
          Trivias completadas ({{ completedTrivias.length }})
        </h2>

        <div class="space-y-3">
          <article
            v-for="trivia in completedTrivias"
            :key="trivia.id"
            class="card-duo p-4 space-y-2 opacity-95"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-brand-muted uppercase tracking-wide">
                  {{ trivia.category }}
                </span>
                <span
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-bold"
                  :class="getSeasonBadgeClass(trivia.season)"
                >
                  <component :is="getSeasonIcon(trivia.season)" class="w-3 h-3" aria-hidden="true" />
                  <span>{{ trivia.season_label }}</span>
                </span>
              </div>

              <span
                class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-0.5 rounded-full"
                :class="
                  trivia.answered_correctly
                    ? 'bg-game-success/15 text-green-900'
                    : 'bg-gray-100 text-brand-muted'
                "
              >
                <CheckCircle2 v-if="trivia.answered_correctly" class="w-3.5 h-3.5 text-game-success" aria-hidden="true" />
                <span>{{ trivia.answered_correctly ? `Acertada (+${trivia.points_reward} pts)` : 'Completada' }}</span>
              </span>
            </div>

            <h3 class="text-sm font-extrabold text-brand-primary">
              {{ trivia.question }}
            </h3>
            <p v-if="trivia.explanation" class="text-xs text-brand-muted leading-relaxed">
              {{ trivia.explanation }}
            </p>
          </article>
        </div>
      </section>
    </template>
  </main>
</template>