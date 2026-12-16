<script setup>
import { computed, inject, onMounted, ref } from 'vue';
import {
  ArrowRight,
  Award,
  BarChart3,
  CheckCircle2,
  Coins,
  Gift,
  HeartHandshake,
  History,
  KeyRound,
  QrCode,
  RefreshCw,
  ShoppingBag,
  Smartphone,
  Sparkles,
  Store,
  Tag,
  Ticket,
  TrendingUp,
  Users,
} from 'lucide-vue-next';
import { useAuth } from '../../composables/useAuth';
import { fetchPharmacyDashboard } from '../../services/pharmacy';
import { globalFeedbackKey } from '../../symbols/inject';
import BaseLoader from '../../components/BaseLoader.vue';

const { loggedUser } = useAuth();
const feedback = inject(globalFeedbackKey);

const selectedPeriod = ref('all'); // '7d' | '30d' | 'all'
const pharmacy = ref(null);
const metrics = ref({
  points_issued: 0,
  points_redeemed: 0,
  coupons_used: 0,
  coupons_available: 0,
  coupon_conversion_rate: 0,
  total_patients: 0,
  app_patients: 0,
  keychain_patients: 0,
  family_links_count: 0,
  otc_sales_count: 0,
  otc_volume_ars: 0,
  avg_otc_ticket_ars: 0,
});
const analytics = ref({
  top_rewards: [],
  top_otc_categories: [],
  points_breakdown: {
    otc_points: 0,
    otc_count: 0,
    trivia_points: 0,
    trivia_count: 0,
    redeemed_points: 0,
    redemption_count: 0,
  },
});
const recentTransactions = ref([]);
const isLoading = ref(true);
const isRefreshing = ref(false);

const PERIOD_OPTIONS = [
  { value: '7d', label: '7 días', fullLabel: 'Últimos 7 días' },
  { value: '30d', label: '30 días', fullLabel: 'Últimos 30 días' },
  { value: 'all', label: 'Todo', fullLabel: 'Todo el historial' },
];

const TX_TYPE_META = {
  purchase: {
    label: 'Compra OTC',
    icon: ShoppingBag,
    badgeClass: 'bg-apothika-mint/20 text-apothika-emerald',
  },
  trivia: {
    label: 'Trivia',
    icon: Sparkles,
    badgeClass: 'bg-game-gold/30 text-apothika-charcoal',
  },
  redemption: {
    label: 'Canje',
    icon: Gift,
    badgeClass: 'bg-gray-100 text-gray-700',
  },
};

const activePeriodLabel = computed(
  () => PERIOD_OPTIONS.find((opt) => opt.value === selectedPeriod.value)?.fullLabel || 'Todo el historial'
);

const topRewards = computed(() => analytics.value.top_rewards || []);
const topOtcCategories = computed(() => analytics.value.top_otc_categories || []);
const pointsBreakdown = computed(() => analytics.value.points_breakdown || {});

const starReward = computed(() =>
  topRewards.value.length > 0 && topRewards.value[0].total_redeemed > 0
    ? topRewards.value[0]
    : null
);

const starCategory = computed(() =>
  topOtcCategories.value.length > 0 && topOtcCategories.value[0].sales_count > 0
    ? topOtcCategories.value[0]
    : null
);

const totalCouponsPeriod = computed(
  () => (metrics.value.coupons_used || 0) + (metrics.value.coupons_available || 0)
);

const keychainSharePercent = computed(() => {
  const total = metrics.value.total_patients || 0;
  if (total === 0) return 0;
  return Math.round(((metrics.value.keychain_patients || 0) * 100) / total);
});

const otcPointsSharePercent = computed(() => {
  const issued = (pointsBreakdown.value.otc_points || 0) + (pointsBreakdown.value.trivia_points || 0);
  if (issued === 0) return 0;
  return Math.round(((pointsBreakdown.value.otc_points || 0) * 100) / issued);
});

function formatNumber(value) {
  return new Intl.NumberFormat('es-AR').format(value || 0);
}

function formatCurrency(value) {
  return new Intl.NumberFormat('es-AR', {
    style: 'currency',
    currency: 'ARS',
    maximumFractionDigits: 0,
  }).format(value || 0);
}

function formatDate(isoString) {
  if (!isoString) return '';
  return new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(isoString));
}

async function loadDashboard({ silent = false } = {}) {
  if (silent) {
    isRefreshing.value = true;
  } else {
    isLoading.value = true;
  }

  try {
    const data = await fetchPharmacyDashboard(selectedPeriod.value);
    pharmacy.value = data.pharmacy;
    metrics.value = {
      ...metrics.value,
      ...(data.metrics || {}),
    };
    analytics.value = {
      top_rewards: data.analytics?.top_rewards || [],
      top_otc_categories: data.analytics?.top_otc_categories || [],
      points_breakdown: {
        ...analytics.value.points_breakdown,
        ...(data.analytics?.points_breakdown || {}),
      },
    };
    recentTransactions.value = data.recent_transactions || [];
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos cargar las métricas de tu farmacia.',
    });
  } finally {
    isLoading.value = false;
    isRefreshing.value = false;
  }
}

function handlePeriodChange(period) {
  if (selectedPeriod.value === period || isRefreshing.value) return;
  selectedPeriod.value = period;
  loadDashboard({ silent: true });
}

onMounted(() => {
  loadDashboard();
});
</script>

<template>
  <main class="max-w-5xl mx-auto w-full px-4 py-6 space-y-6">
    <!-- Cabecera del panel B2B + selector de período -->
    <section class="card-duo p-6 border-apothika-emerald/25 space-y-4">
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1.5">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-apothika-mint/20 text-apothika-emerald font-bold text-xs uppercase tracking-wide">
            <Store class="w-4 h-4" aria-hidden="true" />
            <span>Panel gerencial B2B · APOTHIKA</span>
          </div>

          <h1 class="text-2xl sm:text-3xl font-extrabold text-apothika-emerald">
            {{ pharmacy?.name || loggedUser.pharmacy?.name || 'Panel de farmacia' }}
          </h1>

          <p class="text-sm text-brand-muted">
            Tasa activa:
            <strong class="text-apothika-charcoal">
              {{ pharmacy?.points_per_1000_ars ?? loggedUser.pharmacy?.points_per_1000_ars ?? 10 }} pts cada $1.000 ARS
            </strong>
            en productos de venta libre (OTC).
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <div
            role="group"
            aria-label="Filtrar métricas por período"
            class="inline-flex rounded-xl bg-gray-100 p-1"
          >
            <button
              v-for="option in PERIOD_OPTIONS"
              :key="option.value"
              type="button"
              :aria-pressed="selectedPeriod === option.value"
              :disabled="isLoading || isRefreshing"
              class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer disabled:opacity-60"
              :class="
                selectedPeriod === option.value
                  ? 'bg-apothika-emerald text-white shadow-xs'
                  : 'text-apothika-charcoal hover:bg-white/80'
              "
              @click="handlePeriodChange(option.value)"
            >
              {{ option.label }}
            </button>
          </div>

          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border-2 border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-apothika-emerald transition cursor-pointer disabled:opacity-50"
            :disabled="isLoading || isRefreshing"
            @click="loadDashboard({ silent: true })"
          >
            <RefreshCw
              class="w-3.5 h-3.5"
              :class="{ 'animate-spin': isRefreshing }"
              aria-hidden="true"
            />
            <span>Actualizar</span>
          </button>
        </div>
      </div>

      <!-- Lectura ejecutiva rápida del período -->
      <div
        v-if="!isLoading && (starReward || starCategory || metrics.coupons_available > 0)"
        class="rounded-2xl bg-apothika-offwhite border border-apothika-emerald/20 px-4 py-3 text-xs text-apothika-charcoal leading-relaxed flex flex-wrap items-center gap-x-4 gap-y-1.5"
      >
        <span class="inline-flex items-center gap-1.5 font-extrabold text-apothika-emerald">
          <TrendingUp class="w-4 h-4 shrink-0" aria-hidden="true" />
          <span>Lectura rápida ({{ activePeriodLabel }}):</span>
        </span>

        <span v-if="starCategory">
          Rubro más vendido: <strong class="text-apothika-emerald">{{ starCategory.label }}</strong> ({{ starCategory.share_percent }}%)
        </span>
        <span v-if="starReward">
          · Beneficio líder: <strong class="text-apothika-emerald">{{ starReward.title }}</strong> ({{ starReward.total_redeemed }} {{ starReward.total_redeemed === 1 ? 'canje' : 'canjes' }})
        </span>
        <span v-if="metrics.coupons_available > 0">
          · <strong class="text-apothika-coral">{{ formatNumber(metrics.coupons_available) }}</strong> {{ metrics.coupons_available === 1 ? 'cupón pendiente' : 'cupones pendientes' }} por volver a caja
        </span>
      </div>
    </section>

    <!-- Estado de carga inicial -->
    <div
      v-if="isLoading"
      role="status"
      aria-live="polite"
      class="card-duo p-10 flex flex-col items-center gap-3 text-sm text-brand-muted"
    >
      <BaseLoader color="#165A4B" size="md" />
      <p>Cargando analítica comercial de tu farmacia...</p>
    </div>

    <template v-else>
      <!-- KPIs principales -->
      <section aria-labelledby="kpi-heading" class="space-y-3">
        <div class="flex items-center justify-between gap-2">
          <h2 id="kpi-heading" class="text-base font-extrabold text-apothika-charcoal">
            Resumen del programa
          </h2>
          <span class="text-xs font-semibold text-brand-muted">{{ activePeriodLabel }}</span>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          <article class="card-duo p-4 sm:p-5 space-y-2">
            <div class="w-10 h-10 rounded-xl bg-apothika-mint/20 text-apothika-emerald inline-flex items-center justify-center">
              <ShoppingBag class="w-5 h-5" aria-hidden="true" />
            </div>
            <h3 class="text-xs font-semibold text-brand-muted">Volumen OTC registrado</h3>
            <p class="text-xl sm:text-2xl font-heading font-extrabold text-apothika-charcoal">
              {{ formatCurrency(metrics.otc_volume_ars) }}
            </p>
            <p class="text-[11px] text-brand-muted">
              {{ formatNumber(metrics.otc_sales_count) }} {{ metrics.otc_sales_count === 1 ? 'ticket' : 'tickets' }}
              <template v-if="metrics.avg_otc_ticket_ars > 0">
                · Prom. {{ formatCurrency(metrics.avg_otc_ticket_ars) }}
              </template>
            </p>
          </article>

          <article class="card-duo p-4 sm:p-5 space-y-2">
            <div class="w-10 h-10 rounded-xl bg-game-success/15 text-game-success inline-flex items-center justify-center">
              <CheckCircle2 class="w-5 h-5" aria-hidden="true" />
            </div>
            <h3 class="text-xs font-semibold text-brand-muted">Canjes aplicados en caja</h3>
            <p class="text-xl sm:text-2xl font-heading font-extrabold text-apothika-charcoal">
              {{ formatNumber(metrics.coupons_used) }}
              <span v-if="totalCouponsPeriod > 0" class="text-xs font-bold text-game-success">
                ({{ metrics.coupon_conversion_rate }}%)
              </span>
            </p>
            <p class="text-[11px] text-brand-muted">
              {{ formatNumber(metrics.coupons_available) }} pendientes por retirar
            </p>
          </article>

          <article class="card-duo p-4 sm:p-5 space-y-2">
            <div class="w-10 h-10 rounded-xl bg-game-gold/30 text-apothika-charcoal inline-flex items-center justify-center">
              <Coins class="w-5 h-5" aria-hidden="true" />
            </div>
            <h3 class="text-xs font-semibold text-brand-muted">Puntos emitidos</h3>
            <p class="text-xl sm:text-2xl font-heading font-extrabold text-apothika-charcoal">
              {{ formatNumber(metrics.points_issued) }}
            </p>
            <p class="text-[11px] text-brand-muted">
              {{ formatNumber(metrics.points_redeemed) }} pts canjeados en premios
            </p>
          </article>

          <article class="card-duo p-4 sm:p-5 space-y-2">
            <div class="w-10 h-10 rounded-xl bg-apothika-emerald/12 text-apothika-emerald inline-flex items-center justify-center">
              <Users class="w-5 h-5" aria-hidden="true" />
            </div>
            <h3 class="text-xs font-semibold text-brand-muted">Clientes adheridos</h3>
            <p class="text-xl sm:text-2xl font-heading font-extrabold text-apothika-charcoal">
              {{ formatNumber(metrics.total_patients) }}
            </p>
            <p class="text-[11px] text-brand-muted">
              {{ formatNumber(metrics.app_patients) }} app · {{ formatNumber(metrics.keychain_patients) }} llavero QR
            </p>
          </article>
        </div>
      </section>

      <!-- Inteligencia comercial: Qué canjea más la gente & Qué se vende más en OTC -->
      <section aria-labelledby="commercial-analytics-heading" class="space-y-3">
        <div class="flex items-center justify-between gap-2">
          <h2
            id="commercial-analytics-heading"
            class="text-base font-extrabold text-apothika-charcoal inline-flex items-center gap-2"
          >
            <BarChart3 class="w-5 h-5 text-apothika-emerald" aria-hidden="true" />
            <span>Inteligencia comercial</span>
          </h2>
          <RouterLink
            :to="{ name: 'pharmacy.rewards' }"
            class="text-xs font-bold text-apothika-emerald hover:underline"
          >
            Gestionar catálogo →
          </RouterLink>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <!-- Ranking 1: Beneficios más canjeados -->
          <article class="card-duo p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-2">
              <div class="space-y-0.5">
                <h3 class="text-base font-extrabold text-apothika-charcoal inline-flex items-center gap-2">
                  <Award class="w-4 h-4 text-apothika-emerald shrink-0" aria-hidden="true" />
                  <span>Beneficios más canjeados</span>
                </h3>
                <p class="text-xs text-brand-muted">
                  Qué premios eligen tus clientes y cuántos vuelven a caja.
                </p>
              </div>
              <span class="text-xs font-bold text-apothika-emerald whitespace-nowrap">
                {{ formatNumber(totalCouponsPeriod) }} {{ totalCouponsPeriod === 1 ? 'canje' : 'canjes' }}
              </span>
            </div>

            <div
              v-if="topRewards.length === 0"
              class="rounded-2xl bg-apothika-offwhite p-5 text-center text-xs text-brand-muted"
            >
              Todavía no creaste beneficios en el catálogo.
            </div>

            <ul v-else class="space-y-3.5">
              <li
                v-for="(reward, index) in topRewards"
                :key="reward.id"
                class="space-y-1.5"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0 flex items-start gap-2">
                    <span
                      class="w-5 h-5 rounded-full text-[11px] font-extrabold inline-flex items-center justify-center shrink-0 mt-0.5"
                      :class="
                        index === 0 && reward.total_redeemed > 0
                          ? 'bg-apothika-emerald text-white'
                          : 'bg-gray-100 text-brand-muted'
                      "
                    >
                      {{ index + 1 }}
                    </span>
                    <div class="min-w-0">
                      <p class="text-sm font-bold text-apothika-charcoal leading-snug truncate">
                        {{ reward.title }}
                      </p>
                      <p class="text-[11px] text-brand-muted">
                        {{ formatNumber(reward.points_cost) }} pts
                        <span v-if="!reward.is_active" class="text-apothika-coral font-bold"> · Pausado</span>
                        <template v-if="reward.total_redeemed > 0">
                          · {{ reward.used_count }} en caja · {{ reward.available_count }} pendientes
                        </template>
                      </p>
                    </div>
                  </div>

                  <div class="text-right shrink-0">
                    <p class="text-sm font-heading font-extrabold text-apothika-emerald">
                      {{ formatNumber(reward.total_redeemed) }}
                    </p>
                    <p class="text-[11px] text-brand-muted">{{ reward.share_percent }}%</p>
                  </div>
                </div>

                <div
                  role="progressbar"
                  :aria-valuenow="reward.share_percent"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  :aria-label="`Participación de ${reward.title}`"
                  class="h-2 w-full rounded-full bg-gray-100 overflow-hidden"
                >
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="index === 0 && reward.total_redeemed > 0 ? 'bg-apothika-emerald' : 'bg-apothika-mint'"
                    :style="{ width: `${reward.total_redeemed > 0 ? Math.max(reward.share_percent, 6) : 0}%` }"
                  />
                </div>
              </li>
            </ul>
          </article>

          <!-- Ranking 2: Qué rubros OTC se venden más -->
          <article class="card-duo p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-2">
              <div class="space-y-0.5">
                <h3 class="text-base font-extrabold text-apothika-charcoal inline-flex items-center gap-2">
                  <Tag class="w-4 h-4 text-apothika-emerald shrink-0" aria-hidden="true" />
                  <span>Rubros OTC más vendidos</span>
                </h3>
                <p class="text-xs text-brand-muted">
                  Demanda real por categoría de venta libre acreditada en mostrador.
                </p>
              </div>
              <span class="text-xs font-bold text-apothika-emerald whitespace-nowrap">
                {{ formatNumber(metrics.otc_sales_count) }} {{ metrics.otc_sales_count === 1 ? 'venta' : 'ventas' }}
              </span>
            </div>

            <div
              v-if="topOtcCategories.length === 0"
              class="rounded-2xl bg-apothika-offwhite p-5 text-center space-y-1.5"
            >
              <p class="text-xs font-bold text-apothika-charcoal">
                Aún no hay ventas OTC registradas en este período
              </p>
              <p class="text-[11px] text-brand-muted">
                Al acreditar una compra en Mostrador, elegí el rubro (Dermocosmética, Solar, Suplementos...) para verlo reflejado acá al instante.
              </p>
            </div>

            <ul v-else class="space-y-3.5">
              <li
                v-for="(category, index) in topOtcCategories"
                :key="category.slug"
                class="space-y-1.5"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0 flex items-start gap-2">
                    <span
                      class="w-5 h-5 rounded-full text-[11px] font-extrabold inline-flex items-center justify-center shrink-0 mt-0.5"
                      :class="
                        index === 0
                          ? 'bg-apothika-emerald text-white'
                          : 'bg-gray-100 text-brand-muted'
                      "
                    >
                      {{ index + 1 }}
                    </span>
                    <div class="min-w-0">
                      <p class="text-sm font-bold text-apothika-charcoal leading-snug">
                        {{ category.label }}
                      </p>
                      <p class="text-[11px] text-brand-muted">
                        {{ formatNumber(category.sales_count) }} {{ category.sales_count === 1 ? 'ticket' : 'tickets' }}
                        · +{{ formatNumber(category.points_awarded) }} pts
                      </p>
                    </div>
                  </div>

                  <div class="text-right shrink-0">
                    <p class="text-sm font-heading font-extrabold text-apothika-emerald">
                      {{ category.total_amount_ars > 0 ? formatCurrency(category.total_amount_ars) : `${category.share_percent}%` }}
                    </p>
                    <p class="text-[11px] text-brand-muted">{{ category.share_percent }}% de tickets</p>
                  </div>
                </div>

                <div
                  role="progressbar"
                  :aria-valuenow="category.share_percent"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  :aria-label="`Participación de ${category.label}`"
                  class="h-2 w-full rounded-full bg-gray-100 overflow-hidden"
                >
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="index === 0 ? 'bg-apothika-emerald' : 'bg-apothika-mint'"
                    :style="{ width: `${Math.max(category.share_percent, 6)}%` }"
                  />
                </div>
              </li>
            </ul>
          </article>
        </div>
      </section>

      <!-- Inclusión digital y origen de actividad -->
      <section aria-labelledby="adoption-heading" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <article class="card-duo p-5 sm:p-6 space-y-4">
          <div class="space-y-0.5">
            <h2 id="adoption-heading" class="text-base font-extrabold text-apothika-charcoal inline-flex items-center gap-2">
              <KeyRound class="w-4 h-4 text-apothika-emerald" aria-hidden="true" />
              <span>Inclusión digital y alcance familiar</span>
            </h2>
            <p class="text-xs text-brand-muted">
              Distribución del padrón actual entre app móvil, llaveros físicos QR y acompañamiento familiar.
            </p>
          </div>

          <div class="grid grid-cols-3 gap-2.5">
            <div class="rounded-2xl bg-apothika-offwhite p-3 space-y-1">
              <p class="text-[11px] font-bold text-brand-muted inline-flex items-center gap-1">
                <Smartphone class="w-3.5 h-3.5 text-apothika-emerald" aria-hidden="true" />
                <span>App PWA</span>
              </p>
              <p class="text-xl font-heading font-extrabold text-apothika-charcoal">
                {{ formatNumber(metrics.app_patients) }}
              </p>
            </div>

            <div class="rounded-2xl bg-apothika-mint/15 p-3 space-y-1">
              <p class="text-[11px] font-bold text-apothika-emerald inline-flex items-center gap-1">
                <KeyRound class="w-3.5 h-3.5" aria-hidden="true" />
                <span>Llavero QR</span>
              </p>
              <p class="text-xl font-heading font-extrabold text-apothika-emerald">
                {{ formatNumber(metrics.keychain_patients) }}
              </p>
            </div>

            <div class="rounded-2xl bg-apothika-offwhite p-3 space-y-1">
              <p class="text-[11px] font-bold text-brand-muted inline-flex items-center gap-1">
                <HeartHandshake class="w-3.5 h-3.5 text-apothika-emerald" aria-hidden="true" />
                <span>Familiares</span>
              </p>
              <p class="text-xl font-heading font-extrabold text-apothika-charcoal">
                {{ formatNumber(metrics.family_links_count) }}
              </p>
            </div>
          </div>

          <p class="text-xs text-brand-muted leading-relaxed">
            El <strong class="text-apothika-emerald">{{ keychainSharePercent }}%</strong> de tu padrón participa con llavero físico QR sin depender de un smartphone.
          </p>
        </article>

        <article class="card-duo p-5 sm:p-6 space-y-4">
          <div class="space-y-0.5">
            <h2 class="text-base font-extrabold text-apothika-charcoal inline-flex items-center gap-2">
              <Coins class="w-4 h-4 text-apothika-emerald" aria-hidden="true" />
              <span>Origen de los puntos ({{ activePeriodLabel }})</span>
            </h2>
            <p class="text-xs text-brand-muted">
              Equilibrio entre puntos generados en mostrador, trivias preventivas y canjes.
            </p>
          </div>

          <div class="space-y-2.5 text-xs">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-apothika-offwhite px-3.5 py-2.5">
              <span class="inline-flex items-center gap-2 font-bold text-apothika-charcoal">
                <ShoppingBag class="w-4 h-4 text-apothika-emerald" aria-hidden="true" />
                <span>Compras venta libre (OTC)</span>
              </span>
              <span class="font-heading font-extrabold text-apothika-emerald">
                +{{ formatNumber(pointsBreakdown.otc_points) }} pts
                <span class="font-sans font-normal text-brand-muted">({{ otcPointsSharePercent }}%)</span>
              </span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-apothika-offwhite px-3.5 py-2.5">
              <span class="inline-flex items-center gap-2 font-bold text-apothika-charcoal">
                <Sparkles class="w-4 h-4 text-amber-600" aria-hidden="true" />
                <span>Trivias de bienestar ({{ formatNumber(pointsBreakdown.trivia_count) }})</span>
              </span>
              <span class="font-heading font-extrabold text-apothika-charcoal">
                +{{ formatNumber(pointsBreakdown.trivia_points) }} pts
              </span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-apothika-offwhite px-3.5 py-2.5">
              <span class="inline-flex items-center gap-2 font-bold text-apothika-charcoal">
                <Gift class="w-4 h-4 text-apothika-coral" aria-hidden="true" />
                <span>Puntos canjeados ({{ formatNumber(pointsBreakdown.redemption_count) }})</span>
              </span>
              <span class="font-heading font-extrabold text-apothika-coral">
                -{{ formatNumber(pointsBreakdown.redeemed_points) }} pts
              </span>
            </div>
          </div>
        </article>
      </section>

      <!-- Accesos directos operativos -->
      <section aria-labelledby="quick-actions-heading" class="space-y-3">
        <h2 id="quick-actions-heading" class="text-base font-extrabold text-apothika-charcoal">
          Acciones rápidas de mostrador
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <RouterLink
            :to="{ name: 'pharmacy.counter', query: { tab: 'points' } }"
            class="card-duo p-5 hover:border-apothika-emerald transition flex items-center justify-between gap-4 group"
          >
            <div class="flex items-start gap-4">
              <span class="w-12 h-12 rounded-2xl bg-apothika-emerald text-white inline-flex items-center justify-center shrink-0">
                <QrCode class="w-6 h-6" aria-hidden="true" />
              </span>
              <div class="space-y-1">
                <h3 class="text-base font-extrabold text-apothika-charcoal group-hover:text-apothika-emerald transition">
                  Mostrador: OTC, llavero y canje
                </h3>
                <p class="text-xs text-brand-muted leading-relaxed">
                  Escaneá el QR del cliente o su llavero físico para sumar puntos por rubro o aplicar beneficios en caja.
                </p>
              </div>
            </div>
            <ArrowRight class="w-5 h-5 text-apothika-emerald shrink-0" aria-hidden="true" />
          </RouterLink>

          <RouterLink
            :to="{ name: 'pharmacy.counter', query: { tab: 'coupon' } }"
            class="card-duo p-5 hover:border-apothika-emerald transition flex items-center justify-between gap-4 group"
          >
            <div class="flex items-start gap-4">
              <span class="w-12 h-12 rounded-2xl bg-apothika-mint text-apothika-emerald inline-flex items-center justify-center shrink-0">
                <Ticket class="w-6 h-6" aria-hidden="true" />
              </span>
              <div class="space-y-1">
                <h3 class="text-base font-extrabold text-apothika-charcoal group-hover:text-apothika-emerald transition">
                  Validar cupón en caja
                </h3>
                <p class="text-xs text-brand-muted leading-relaxed">
                  Escaneá o tipeá el código <span class="font-mono font-bold">CUP-XXXXXX</span> para aplicar el beneficio y marcarlo usado.
                </p>
              </div>
            </div>
            <ArrowRight class="w-5 h-5 text-apothika-emerald shrink-0" aria-hidden="true" />
          </RouterLink>
        </div>
      </section>

      <!-- Actividad reciente -->
      <section aria-labelledby="recent-activity-heading" class="card-duo p-6 space-y-4">
        <div class="flex items-center justify-between gap-3">
          <div class="inline-flex items-center gap-2">
            <History class="w-5 h-5 text-apothika-emerald" aria-hidden="true" />
            <h2 id="recent-activity-heading" class="text-lg font-extrabold text-apothika-charcoal">
              Actividad reciente
            </h2>
          </div>
          <span class="text-xs font-semibold text-brand-muted">Últimos 10 movimientos</span>
        </div>

        <div
          v-if="recentTransactions.length === 0"
          class="py-8 px-4 text-center rounded-2xl bg-apothika-offwhite text-sm text-brand-muted"
        >
          Todavía no se registraron movimientos en tu farmacia.
        </div>

        <ul v-else class="divide-y divide-gray-100">
          <li
            v-for="tx in recentTransactions"
            :key="tx.id"
            class="py-3.5 flex items-start justify-between gap-4"
          >
            <div class="flex items-start gap-3 min-w-0">
              <span
                class="w-10 h-10 rounded-xl inline-flex items-center justify-center shrink-0"
                :class="TX_TYPE_META[tx.type]?.badgeClass || 'bg-gray-100 text-gray-700'"
              >
                <component
                  :is="TX_TYPE_META[tx.type]?.icon || Coins"
                  class="w-5 h-5"
                  aria-hidden="true"
                />
              </span>

              <div class="min-w-0 space-y-0.5">
                <div class="flex flex-wrap items-center gap-1.5">
                  <p class="text-sm font-bold text-apothika-charcoal leading-snug">
                    {{ tx.patient?.name || 'Cliente' }}
                    <span v-if="tx.patient?.dni" class="font-normal text-xs text-brand-muted">
                      · DNI {{ tx.patient.dni }}
                    </span>
                  </p>
                  <span
                    v-if="tx.patient?.has_physical_keychain"
                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-apothika-mint/20 text-apothika-emerald text-[10px] font-extrabold"
                  >
                    <KeyRound class="w-2.5 h-2.5" aria-hidden="true" />
                    <span>Llavero</span>
                  </span>
                  <span
                    v-if="tx.otc_category_label"
                    class="inline-flex items-center px-2 py-0.5 rounded-full bg-gray-100 text-apothika-charcoal text-[10px] font-bold"
                  >
                    {{ tx.otc_category_label }}
                  </span>
                </div>
                <p class="text-xs text-brand-muted leading-snug">
                  {{ tx.description }}
                </p>
                <p class="text-[11px] font-medium text-brand-muted">
                  {{ TX_TYPE_META[tx.type]?.label || 'Movimiento' }} · {{ formatDate(tx.created_at) }}
                </p>
              </div>
            </div>

            <span
              class="font-heading font-extrabold text-sm sm:text-base whitespace-nowrap shrink-0"
              :class="tx.points >= 0 ? 'text-game-success' : 'text-game-error'"
            >
              {{ tx.points >= 0 ? `+${tx.points}` : tx.points }} pts
            </span>
          </li>
        </ul>
      </section>
    </template>

    <footer class="pt-2 pb-4 text-center text-xs text-brand-muted space-y-1.5">
      <p>
        <strong class="font-bold text-apothika-emerald">APOTHIKA</strong>
        · Gestión de fidelización farmacéutica
      </p>
      <nav
        aria-label="Información legal y contacto"
        class="flex items-center justify-center gap-2.5"
      >
        <RouterLink
          :to="{ name: 'privacy' }"
          class="underline-offset-2 hover:text-apothika-emerald hover:underline transition"
        >
          Política de privacidad
        </RouterLink>
        <span aria-hidden="true" class="opacity-50">·</span>
        <RouterLink
          :to="{ name: 'contact' }"
          class="underline-offset-2 hover:text-apothika-emerald hover:underline transition"
        >
          Contacto
        </RouterLink>
      </nav>
    </footer>
  </main>
</template>