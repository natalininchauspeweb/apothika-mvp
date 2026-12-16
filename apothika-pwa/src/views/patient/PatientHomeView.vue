<script setup>
import { computed, inject, onMounted, ref } from 'vue';
import {
  Award,
  Camera,
  Check,
  ChevronLeft,
  ChevronRight,
  Coins,
  Copy,
  Gift,
  HeartHandshake,
  History,
  Info,
  KeyRound,
  QrCode,
  RefreshCw,
  ShoppingBag,
  Sparkles,
  TrendingUp,
  Unlink,
  User,
  UserPlus,
  Users,
  X,
} from 'lucide-vue-next';
import { useAuth } from '../../composables/useAuth';
import { useTheme } from '../../composables/useTheme';
import {
  fetchFamilyMemberPoints,
  fetchFamilyMembers,
  fetchPatientPoints,
  linkFamilyMember,
  unlinkFamilyMember,
} from '../../services/patient';
import { updateLocalPoints } from '../../services/auth';
import { globalFeedbackKey } from '../../symbols/inject';
import QrCodeCard from '../../components/QrCodeCard.vue';
import QrScannerModal from '../../components/QrScannerModal.vue';
import PushNotificationCard from '../../components/PushNotificationCard.vue';
import BaseLoader from '../../components/BaseLoader.vue';
import BaseLabel from '../../components/form/BaseLabel.vue';
import BaseInput from '../../components/form/BaseInput.vue';
import LoaderButton from '../../components/form/LoaderButton.vue';

const { loggedUser } = useAuth();
const { pharmacyBranding } = useTheme();
const feedback = inject(globalFeedbackKey);

const pointsPer1000 = ref(10);
const tier = ref(null);
const transactions = ref([]);
const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
});

const activeFilter = ref('');
const isLoading = ref(true);
const isRefreshing = ref(false);
const copiedCode = ref(false);

// --- Estado de Grupo Familiar ---
const familyMembers = ref([]);
const selectedLinkId = ref(null); // null = cuenta propia | number = link_id del familiar
const activeBalance = ref(loggedUser.value.points_balance || 0);
const activeQrCode = ref(loggedUser.value.qr_code || '');
const activeDni = ref(loggedUser.value.dni || '');

const showLinkForm = ref(false);
const showFamilyScanner = ref(false);
const isLinkingFamily = ref(false);
const linkErrors = ref({});
const linkForm = ref({
  dni: '',
  qr_code: '',
  relationship: '',
  titular_consent_confirmed: false,
});

const confirmUnlinkId = ref(null);
const isUnlinking = ref(false);

const RELATIONSHIP_PRESETS = ['Madre', 'Padre', 'Abuela/o', 'Hijo/a', 'Pareja'];

const FILTER_OPTIONS = [
  { value: '', label: 'Todos' },
  { value: 'purchase', label: 'Compras OTC' },
  { value: 'trivia', label: 'Trivias' },
  { value: 'redemption', label: 'Canjes' },
];

const TYPE_META = {
  purchase: {
    label: 'Compra venta libre',
    icon: ShoppingBag,
    badgeClass: 'bg-brand-secondary/15 text-brand-primary',
  },
  trivia: {
    label: 'Trivia de salud',
    icon: Sparkles,
    badgeClass: 'bg-game-gold/30 text-brand-primary',
  },
  redemption: {
    label: 'Canje de cupón',
    icon: Gift,
    badgeClass: 'bg-gray-100 text-brand-muted',
  },
};

const TIER_STYLES = {
  initial: 'bg-brand-surface text-brand-primary border-gray-300',
  plus: 'bg-brand-secondary/15 text-brand-primary border-brand-secondary',
  ambassador: 'bg-game-gold/35 text-brand-primary border-game-gold',
};

const selectedMember = computed(
  () => familyMembers.value.find((member) => member.link_id === selectedLinkId.value) || null
);

const isViewingFamily = computed(() => selectedMember.value !== null);

const activeSubjectName = computed(() =>
  selectedMember.value ? selectedMember.value.name : loggedUser.value.name
);

const displayedBalance = computed(() =>
  isViewingFamily.value ? activeBalance.value : loggedUser.value.points_balance || 0
);

const displayedQrCode = computed(() =>
  isViewingFamily.value ? activeQrCode.value : loggedUser.value.qr_code || ''
);

const displayedDni = computed(() =>
  isViewingFamily.value ? activeDni.value : loggedUser.value.dni || ''
);

const formattedBalance = computed(() =>
  new Intl.NumberFormat('es-AR').format(displayedBalance.value)
);

const effectivePointsPer1000 = computed(() => {
  const multiplier = tier.value?.multiplier_percent || 100;
  return Math.floor((pointsPer1000.value * multiplier) / 100);
});

async function loadFamilyList() {
  try {
    const data = await fetchFamilyMembers();
    familyMembers.value = data.members || [];
  } catch {
    // Si falla silenciosamente la lista secundaria, no bloqueamos el inicio
  }
}

async function loadPointsData({ page = 1, silent = false } = {}) {
  if (silent) {
    isRefreshing.value = true;
  } else {
    isLoading.value = true;
  }

  try {
    if (selectedLinkId.value !== null) {
      const data = await fetchFamilyMemberPoints(selectedLinkId.value, {
        type: activeFilter.value,
        page,
      });

      pointsPer1000.value = data.points_per_1000_ars ?? 10;
      tier.value = data.tier || null;
      activeBalance.value = data.points_balance ?? 0;
      activeQrCode.value = data.qr_code || '';
      activeDni.value = data.dni || '';

      // Sincronizamos el saldo actualizado en la pastilla del selector
      familyMembers.value = familyMembers.value.map((member) =>
        member.link_id === selectedLinkId.value
          ? {
              ...member,
              points_balance: data.points_balance ?? member.points_balance,
              qr_code: data.qr_code || member.qr_code,
              dni: data.dni || member.dni,
            }
          : member
      );

      transactions.value = data.transactions?.data || [];
      pagination.value = {
        current_page: data.transactions?.current_page || 1,
        last_page: data.transactions?.last_page || 1,
        total: data.transactions?.total || 0,
      };
    } else {
      const data = await fetchPatientPoints({
        type: activeFilter.value,
        page,
      });

      pointsPer1000.value = data.points_per_1000_ars ?? 10;
      tier.value = data.tier || null;
      activeBalance.value = data.points_balance ?? 0;
      activeQrCode.value = data.qr_code || loggedUser.value.qr_code || '';
      activeDni.value = data.dni || loggedUser.value.dni || '';
      updateLocalPoints(data.points_balance);

      transactions.value = data.transactions?.data || [];
      pagination.value = {
        current_page: data.transactions?.current_page || 1,
        last_page: data.transactions?.last_page || 1,
        total: data.transactions?.total || 0,
      };
    }
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos cargar los puntos y movimientos.',
    });
  } finally {
    isLoading.value = false;
    isRefreshing.value = false;
  }
}

function selectProfile(linkId) {
  if (selectedLinkId.value === linkId && !showLinkForm.value) return;
  selectedLinkId.value = linkId;
  showLinkForm.value = false;
  confirmUnlinkId.value = null;
  activeFilter.value = '';
  copiedCode.value = false;

  if (linkId === null) {
    activeBalance.value = loggedUser.value.points_balance || 0;
    activeQrCode.value = loggedUser.value.qr_code || '';
    activeDni.value = loggedUser.value.dni || '';
  } else {
    const member = familyMembers.value.find((m) => m.link_id === linkId);
    if (member) {
      activeBalance.value = member.points_balance ?? 0;
      activeQrCode.value = member.qr_code || '';
      activeDni.value = member.dni || '';
    }
  }

  loadPointsData({ page: 1 });
}

function toggleLinkForm() {
  showLinkForm.value = !showLinkForm.value;
  linkErrors.value = {};
  if (showLinkForm.value) {
    linkForm.value = {
      dni: '',
      qr_code: '',
      relationship: '',
      titular_consent_confirmed: false,
    };
  }
}

function handleFamilyQrScanned(decodedText) {
  showFamilyScanner.value = false;
  const cleaned = String(decodedText || '').trim().toUpperCase();
  linkForm.value.qr_code = cleaned;

  // Si el QR sigue el formato APO-XXX-DNI, completamos automáticamente el DNI si estaba vacío
  const dniMatch = cleaned.match(/(\d{7,9})$/);
  if (dniMatch && !linkForm.value.dni.trim()) {
    linkForm.value.dni = dniMatch[1];
  }
}

async function handleLinkFamilySubmit() {
  if (isLinkingFamily.value) return;

  isLinkingFamily.value = true;
  linkErrors.value = {};
  feedback.clear();

  try {
    const result = await linkFamilyMember({
      dni: linkForm.value.dni.replace(/\D+/g, ''),
      qr_code: linkForm.value.qr_code.trim().toUpperCase(),
      relationship: linkForm.value.relationship.trim(),
      titular_consent_confirmed: linkForm.value.titular_consent_confirmed,
    });

    if (result.member) {
      familyMembers.value = [...familyMembers.value, result.member];
      selectedLinkId.value = result.member.link_id;
      activeBalance.value = result.member.points_balance ?? 0;
      activeQrCode.value = result.member.qr_code || '';
      activeDni.value = result.member.dni || '';
    }

    showLinkForm.value = false;
    activeFilter.value = '';
    await loadPointsData({ page: 1 });

    feedback.show({
      type: 'success',
      message: result.message || 'Familiar vinculado a tu grupo familiar.',
      duration: 6000,
    });
  } catch (error) {
    linkErrors.value = error.errors || {};
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos vincular al familiar. Revisá los datos.',
    });
  } finally {
    isLinkingFamily.value = false;
  }
}

async function handleUnlinkMember(linkId) {
  if (isUnlinking.value) return;

  isUnlinking.value = true;
  feedback.clear();

  try {
    const result = await unlinkFamilyMember(linkId);
    familyMembers.value = familyMembers.value.filter((member) => member.link_id !== linkId);
    confirmUnlinkId.value = null;

    if (selectedLinkId.value === linkId) {
      selectedLinkId.value = null;
      activeFilter.value = '';
      activeBalance.value = loggedUser.value.points_balance || 0;
      activeQrCode.value = loggedUser.value.qr_code || '';
      activeDni.value = loggedUser.value.dni || '';
      await loadPointsData({ page: 1 });
    }

    feedback.show({
      type: 'info',
      message: result.message || 'Familiar desvinculado de tu grupo.',
    });
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos desvincular al familiar.',
    });
  } finally {
    isUnlinking.value = false;
  }
}

function handleFilterChange(type) {
  if (activeFilter.value === type) return;
  activeFilter.value = type;
  loadPointsData({ page: 1 });
}

function handlePageChange(nextPage) {
  if (nextPage < 1 || nextPage > pagination.value.last_page) return;
  loadPointsData({ page: nextPage });
}

async function copyQrCode() {
  if (!displayedQrCode.value || !navigator.clipboard) return;
  try {
    await navigator.clipboard.writeText(displayedQrCode.value);
    copiedCode.value = true;
    setTimeout(() => {
      copiedCode.value = false;
    }, 2000);
  } catch {
    feedback.show({
      type: 'info',
      message: 'Podés dictar el DNI o mostrar el código QR directamente en caja.',
    });
  }
}

function formatDate(isoString) {
  if (!isoString) return '';
  return new Intl.DateTimeFormat('es-AR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(isoString));
}

onMounted(async () => {
  await Promise.all([loadPointsData({ page: 1 }), loadFamilyList()]);
});
</script>

<template>
  <main class="max-w-3xl mx-auto w-full px-4 py-6 space-y-6">
    <!-- Hero: Selector de grupo familiar, saludo y saldo principal -->
    <section class="card-duo p-6 space-y-4">
      <!-- Barra selectora de Grupo Familiar -->
      <div class="pb-3 border-b border-gray-100 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="text-[11px] font-bold uppercase tracking-wider text-brand-muted inline-flex items-center gap-1.5">
            <Users class="w-3.5 h-3.5 text-brand-secondary" aria-hidden="true" />
            <span>Grupo familiar</span>
          </p>

          <button
            type="button"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold border-2 transition cursor-pointer"
            :class="
              showLinkForm
                ? 'border-brand-primary bg-brand-primary text-white'
                : 'border-brand-secondary/40 bg-brand-secondary/10 text-brand-primary hover:border-brand-secondary'
            "
            @click="toggleLinkForm"
          >
            <X v-if="showLinkForm" class="w-3.5 h-3.5" aria-hidden="true" />
            <UserPlus v-else class="w-3.5 h-3.5 text-brand-secondary" aria-hidden="true" />
            <span>{{ showLinkForm ? 'Cerrar' : 'Vincular familiar' }}</span>
          </button>
        </div>

        <div
          role="group"
          aria-label="Seleccionar integrante del grupo familiar"
          class="flex flex-wrap items-center gap-2"
        >
          <button
            type="button"
            :aria-pressed="!isViewingFamily"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border-2 transition cursor-pointer"
            :class="
              !isViewingFamily
                ? 'bg-brand-primary border-brand-primary text-white'
                : 'bg-white border-gray-200 text-brand-muted hover:border-brand-secondary hover:text-brand-primary'
            "
            @click="selectProfile(null)"
          >
            <User class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Mi cuenta</span>
          </button>

          <button
            v-for="member in familyMembers"
            :key="member.link_id"
            type="button"
            :aria-pressed="selectedLinkId === member.link_id"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border-2 transition cursor-pointer"
            :class="
              selectedLinkId === member.link_id
                ? 'bg-brand-secondary border-brand-secondary text-white'
                : 'bg-white border-gray-200 text-brand-primary hover:border-brand-secondary'
            "
            @click="selectProfile(member.link_id)"
          >
            <HeartHandshake class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
            <span>{{ member.name }}</span>
            <span
              class="text-[10px] px-1.5 py-0.5 rounded-full font-extrabold"
              :class="
                selectedLinkId === member.link_id
                  ? 'bg-white/20 text-white'
                  : 'bg-brand-surface text-brand-muted'
              "
            >
              {{ member.relationship }}
            </span>
          </button>
        </div>

        <!-- Formulario para vincular un familiar a cargo (DNI + QR) -->
        <div
          v-if="showLinkForm"
          class="rounded-2xl border-2 border-brand-secondary/35 bg-brand-surface/75 p-4 sm:p-5 space-y-4"
        >
          <div class="space-y-1">
            <p class="text-base font-extrabold text-brand-primary inline-flex items-center gap-2">
              <HeartHandshake class="w-5 h-5 text-brand-secondary shrink-0" aria-hidden="true" />
              <span>Vincular familiar a cargo</span>
            </p>
            <p class="text-xs text-brand-muted leading-relaxed">
              Ideal para acompañar a padres o abuelos que usan <strong>llavero físico con QR</strong>: podés consultar sus puntos y llevar un respaldo de su pase en tu celular.
            </p>
          </div>

          <form class="space-y-3.5" novalidate @submit.prevent="handleLinkFamilySubmit">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
              <div>
                <BaseLabel for="family-dni">DNI del familiar (sin puntos)</BaseLabel>
                <BaseInput
                  id="family-dni"
                  v-model="linkForm.dni"
                  type="text"
                  inputmode="numeric"
                  maxlength="12"
                  placeholder="Ej.: 12456789"
                  :has-error="Boolean(linkErrors.dni)"
                  required
                />
                <p v-if="linkErrors.dni" class="mt-1 text-xs font-medium text-game-error">
                  {{ linkErrors.dni[0] }}
                </p>
              </div>

              <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                  <BaseLabel for="family-qr-code" class="mb-0">Código del llavero o pase QR</BaseLabel>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 text-[11px] font-extrabold text-brand-secondary hover:underline cursor-pointer"
                    @click="showFamilyScanner = true"
                  >
                    <Camera class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Escanear QR</span>
                  </button>
                </div>
                <BaseInput
                  id="family-qr-code"
                  v-model="linkForm.qr_code"
                  type="text"
                  maxlength="80"
                  placeholder="Ej.: APO-DAL-12456789"
                  class="uppercase font-mono"
                  :has-error="Boolean(linkErrors.qr_code)"
                  required
                />
                <p v-if="linkErrors.qr_code" class="mt-1 text-xs font-medium text-game-error">
                  {{ linkErrors.qr_code[0] }}
                </p>
              </div>

              <div class="sm:col-span-2 space-y-2">
                <BaseLabel for="family-relationship">Vínculo familiar</BaseLabel>
                <div class="flex flex-wrap gap-1.5">
                  <button
                    v-for="preset in RELATIONSHIP_PRESETS"
                    :key="preset"
                    type="button"
                    class="px-2.5 py-1 rounded-full text-xs font-bold border transition cursor-pointer"
                    :class="
                      linkForm.relationship === preset
                        ? 'bg-brand-secondary border-brand-secondary text-white'
                        : 'bg-white border-gray-200 text-brand-muted hover:border-brand-secondary hover:text-brand-primary'
                    "
                    @click="linkForm.relationship = preset"
                  >
                    {{ preset }}
                  </button>
                </div>
                <BaseInput
                  id="family-relationship"
                  v-model="linkForm.relationship"
                  type="text"
                  maxlength="40"
                  placeholder="Ej.: Madre, Padre, Abuela..."
                  :has-error="Boolean(linkErrors.relationship)"
                  required
                />
                <p v-if="linkErrors.relationship" class="mt-1 text-xs font-medium text-game-error">
                  {{ linkErrors.relationship[0] }}
                </p>
              </div>
            </div>

            <!-- Conformidad de autorización del titular (Ley 25.326) -->
            <div
              class="rounded-2xl border-2 p-3.5 transition bg-white"
              :class="
                linkErrors.titular_consent_confirmed
                  ? 'border-game-error bg-game-error/8'
                  : 'border-brand-secondary/30'
              "
            >
              <label for="family-consent-check" class="flex items-start gap-3 cursor-pointer">
                <input
                  id="family-consent-check"
                  v-model="linkForm.titular_consent_confirmed"
                  type="checkbox"
                  class="mt-1 w-4 h-4 accent-brand-secondary rounded cursor-pointer shrink-0"
                />
                <span class="text-xs leading-relaxed text-brand-text">
                  <strong class="font-extrabold text-brand-primary">Autorización del titular (Ley N.º 25.326):</strong>
                  confirmo que mi familiar autorizó vincular su cuenta para acompañarlo en el seguimiento de sus puntos y beneficios.
                </span>
              </label>
              <p
                v-if="linkErrors.titular_consent_confirmed"
                class="mt-2 text-xs font-bold text-game-error"
              >
                {{ linkErrors.titular_consent_confirmed[0] }}
              </p>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
              <button
                type="button"
                class="px-3.5 py-2 rounded-xl border-2 border-gray-300 bg-white hover:bg-gray-50 text-xs font-bold text-brand-primary transition cursor-pointer"
                :disabled="isLinkingFamily"
                @click="toggleLinkForm"
              >
                Cancelar
              </button>
              <LoaderButton
                :loading="isLinkingFamily"
                :disabled="!linkForm.titular_consent_confirmed"
                variant="primary"
              >
                <UserPlus class="w-4 h-4" aria-hidden="true" />
                <span>Vincular familiar</span>
              </LoaderButton>
            </div>
          </form>
        </div>
      </div>

      <!-- Banner informativo cuando se visualiza un familiar a cargo -->
      <div
        v-if="isViewingFamily && selectedMember"
        class="rounded-2xl bg-brand-secondary/12 border-2 border-brand-secondary/30 px-4 py-3 flex flex-wrap items-center justify-between gap-2.5 text-xs"
      >
        <div class="flex flex-wrap items-center gap-2 text-brand-primary">
          <HeartHandshake class="w-4 h-4 text-brand-secondary shrink-0" aria-hidden="true" />
          <span>
            Estás acompañando la cuenta de <strong>{{ selectedMember.name }}</strong> ({{ selectedMember.relationship }})
          </span>
          <span
            v-if="selectedMember.has_physical_keychain"
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white text-brand-primary font-extrabold border border-brand-secondary/30"
          >
            <KeyRound class="w-3 h-3 text-brand-secondary" aria-hidden="true" />
            <span>Llavero físico QR</span>
          </span>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 hover:border-brand-secondary font-bold text-brand-primary transition cursor-pointer"
            @click="selectProfile(null)"
          >
            Volver a mi cuenta
          </button>

          <button
            v-if="confirmUnlinkId !== selectedMember.link_id"
            type="button"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-brand-muted hover:text-game-error font-bold transition cursor-pointer"
            @click="confirmUnlinkId = selectedMember.link_id"
          >
            <Unlink class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Desvincular</span>
          </button>

          <template v-else>
            <button
              type="button"
              :disabled="isUnlinking"
              class="px-2 py-1 rounded-lg text-brand-muted hover:text-brand-primary font-bold transition cursor-pointer"
              @click="confirmUnlinkId = null"
            >
              Cancelar
            </button>

            <button
              type="button"
              :disabled="isUnlinking"
              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-game-error text-white font-bold transition cursor-pointer disabled:opacity-50"
              @click="handleUnlinkMember(selectedMember.link_id)"
            >
              <span>{{ isUnlinking ? 'Quitando...' : 'Confirmar quitar' }}</span>
            </button>
          </template>
        </div>
      </div>

      <!-- Saludo y botón actualizar -->
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
          <p class="text-xs font-bold uppercase tracking-wider text-brand-secondary">
            {{ pharmacyBranding.name }} · {{ isViewingFamily ? `Grupo familiar (${selectedMember.relationship})` : 'Club de beneficios' }}
          </p>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-primary">
            {{ isViewingFamily ? activeSubjectName : `Hola, ${activeSubjectName}` }}
          </h1>
        </div>

        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border-2 border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-brand-primary transition cursor-pointer disabled:opacity-50"
          :disabled="isRefreshing || isLoading"
          @click="loadPointsData({ page: pagination.current_page, silent: true })"
        >
          <RefreshCw
            class="w-3.5 h-3.5"
            :class="{ 'animate-spin': isRefreshing }"
            aria-hidden="true"
          />
          <span>Actualizar</span>
        </button>
      </div>

      <!-- Tarjeta destacada de puntos -->
      <div class="rounded-2xl bg-brand-primary text-white p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
          <p class="text-xs font-semibold uppercase tracking-wider text-white/75">
            {{ isViewingFamily ? `Saldo disponible de ${activeSubjectName}` : 'Saldo disponible' }}
          </p>
          <p class="text-3xl sm:text-4xl font-heading font-extrabold inline-flex items-center gap-2.5">
            <Coins class="w-8 h-8 text-game-gold shrink-0" aria-hidden="true" />
            <span>{{ formattedBalance }} pts</span>
          </p>
        </div>

        <div class="rounded-xl bg-white/12 px-4 py-2.5 text-xs leading-relaxed max-w-xs space-y-0.5">
          <p class="font-bold text-game-gold">
            +{{ effectivePointsPer1000 }} pts cada $1.000 ARS
            <span v-if="tier && tier.bonus_percentage > 0" class="font-semibold text-white">
              ({{ tier.multiplier_label }} por nivel)
            </span>
          </p>
          <p class="text-white/85">
            En compras de productos de venta libre (OTC), dermocosmética y perfumería.
          </p>
        </div>
      </div>
    </section>

    <!-- Nivel del club y multiplicador OTC -->
    <section v-if="tier" class="card-duo p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-2">
          <Award class="w-5 h-5 text-brand-secondary" aria-hidden="true" />
          <h2 class="text-lg font-extrabold text-brand-primary">
            Nivel {{ tier.level }} · {{ tier.name }}
          </h2>
        </div>

        <span
          class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 text-xs font-extrabold"
          :class="TIER_STYLES[tier.slug] || TIER_STYLES.initial"
        >
          <TrendingUp class="w-3.5 h-3.5" aria-hidden="true" />
          <span>Multiplicador {{ tier.multiplier_label }} OTC</span>
        </span>
      </div>

      <div class="space-y-2">
        <div class="flex items-center justify-between text-xs font-semibold text-brand-muted">
          <span>
            {{ new Intl.NumberFormat('es-AR').format(tier.lifetime_points) }} pts históricos acumulados
          </span>
          <span v-if="tier.next_tier_name" class="font-bold text-brand-primary">
            Meta: {{ new Intl.NumberFormat('es-AR').format(tier.next_tier_min_points) }} pts
          </span>
          <span v-else class="font-bold text-game-success">
            Nivel máximo alcanzado
          </span>
        </div>

        <div
          role="progressbar"
          :aria-valuenow="tier.progress_percent"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-label="Progreso hacia el próximo nivel del club"
          class="h-3.5 w-full rounded-full bg-gray-200 overflow-hidden"
        >
          <div
            class="h-full rounded-full bg-brand-secondary transition-all duration-300"
            :style="{ width: `${tier.progress_percent}%` }"
          />
        </div>

        <p class="text-xs text-brand-muted leading-relaxed">
          <template v-if="tier.next_tier_name">
            Faltan <strong class="text-brand-primary">{{ new Intl.NumberFormat('es-AR').format(tier.points_to_next_tier) }} pts</strong> para subir a <strong class="text-brand-primary">{{ tier.next_tier_name }}</strong> y multiplicar aún más las compras de venta libre. Canjear beneficios nunca hace bajar de nivel.
          </template>
          <template v-else>
            ¡Felicitaciones! Disfruta el multiplicador máximo ({{ tier.multiplier_label }}) en todas las compras de venta libre. Canjear beneficios nunca hace bajar de nivel.
          </template>
        </p>
      </div>
    </section>

    <!-- Pase digital QR para mostrador (propio o respaldo del familiar) -->
    <section class="card-duo p-6 space-y-5">
      <div class="flex items-start justify-between gap-3">
        <div class="space-y-1">
          <div class="inline-flex items-center gap-2 text-brand-secondary font-bold text-sm">
            <QrCode class="w-5 h-5" aria-hidden="true" />
            <h2 class="text-lg font-extrabold text-brand-primary">
              {{ isViewingFamily ? `Pase de respaldo de ${activeSubjectName}` : 'Tu pase digital de mostrador' }}
            </h2>
          </div>
          <p class="text-sm text-brand-muted">
            {{
              isViewingFamily
                ? 'Si tu familiar olvidó su llavero físico o venís a comprar por él, podés presentar este código QR en caja.'
                : 'Mostrá este código QR o indicá tu DNI al finalizar tu compra de venta libre para acreditar puntos al instante.'
            }}
          </p>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row items-center gap-6 bg-brand-surface/70 rounded-2xl p-5">
        <QrCodeCard
          v-if="displayedQrCode"
          :value="displayedQrCode"
          :label="isViewingFamily ? `Pase de ${activeSubjectName}` : 'Pase digital de cliente'"
          :size="180"
        />

        <div class="flex-1 w-full space-y-4 text-center sm:text-left">
          <div class="space-y-1">
            <p class="text-xs font-bold uppercase tracking-wider text-brand-muted">
              DNI vinculado
            </p>
            <p class="text-xl font-heading font-extrabold text-brand-primary">
              {{ displayedDni || 'Sin DNI registrado' }}
            </p>
          </div>

          <button
            type="button"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border-2 border-gray-200 bg-white hover:border-brand-secondary text-xs font-bold text-brand-primary transition cursor-pointer"
            @click="copyQrCode"
          >
            <Check v-if="copiedCode" class="w-4 h-4 text-game-success" aria-hidden="true" />
            <Copy v-else class="w-4 h-4 text-brand-secondary" aria-hidden="true" />
            <span>{{ copiedCode ? 'Código copiado' : 'Copiar código identificador' }}</span>
          </button>

          <p class="text-xs text-brand-muted flex items-start justify-center sm:justify-start gap-1.5 leading-relaxed">
            <Info class="w-4 h-4 shrink-0 mt-0.5 text-brand-secondary" aria-hidden="true" />
            <span>
              Conforme a la normativa vigente, los medicamentos bajo receta quedan excluidos del programa de puntos.
            </span>
          </p>
        </div>
      </div>
    </section>

    <!-- Historial de movimientos con filtros y paginación -->
    <section class="card-duo p-6 space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-2">
          <History class="w-5 h-5 text-brand-secondary" aria-hidden="true" />
          <h2 class="text-lg font-extrabold text-brand-primary">
            {{ isViewingFamily ? `Movimientos de ${activeSubjectName}` : 'Historial de movimientos' }}
          </h2>
        </div>

        <span class="text-xs font-semibold text-brand-muted">
          {{ pagination.total }} {{ pagination.total === 1 ? 'movimiento' : 'movimientos' }}
        </span>
      </div>

      <!-- Filtros por tipo -->
      <div
        role="group"
        aria-label="Filtrar movimientos por categoría"
        class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2"
      >
        <button
          v-for="option in FILTER_OPTIONS"
          :key="option.value || 'all'"
          type="button"
          :aria-pressed="activeFilter === option.value"
          class="px-3.5 py-2 sm:py-1.5 rounded-full text-xs font-bold border-2 text-center transition cursor-pointer"
          :class="
            activeFilter === option.value
              ? 'bg-brand-primary border-brand-primary text-white'
              : 'bg-white border-gray-200 text-brand-muted hover:border-brand-secondary hover:text-brand-primary'
          "
          @click="handleFilterChange(option.value)"
        >
          {{ option.label }}
        </button>
      </div>

      <!-- Estado de carga -->
      <div
        v-if="isLoading"
        role="status"
        aria-live="polite"
        class="py-10 flex flex-col items-center justify-center gap-3 text-sm text-brand-muted"
      >
        <BaseLoader color="#28A2A5" size="md" />
        <p>Cargando movimientos...</p>
      </div>

      <!-- Estado vacío -->
      <div
        v-else-if="transactions.length === 0"
        class="py-10 px-4 text-center rounded-2xl bg-brand-surface/70 space-y-2"
      >
        <p class="font-bold text-brand-primary">
          Todavía no hay movimientos en esta categoría
        </p>
        <p class="text-xs text-brand-muted max-w-sm mx-auto">
          Presentando el pase QR o el llavero físico en el mostrador en compras de venta libre se acreditan puntos al instante.
        </p>
      </div>

      <!-- Lista de transacciones -->
      <ul v-else class="divide-y divide-gray-100">
        <li
          v-for="tx in transactions"
          :key="tx.id"
          class="py-3.5 flex items-start justify-between gap-4"
        >
          <div class="flex items-start gap-3 min-w-0">
            <span
              class="w-10 h-10 rounded-xl inline-flex items-center justify-center shrink-0"
              :class="TYPE_META[tx.type]?.badgeClass || 'bg-gray-100 text-brand-muted'"
            >
              <component
                :is="TYPE_META[tx.type]?.icon || Coins"
                class="w-5 h-5"
                aria-hidden="true"
              />
            </span>

            <div class="min-w-0 space-y-0.5">
              <p class="text-sm font-bold text-brand-primary leading-snug">
                {{ tx.description }}
              </p>
              <p class="text-xs text-brand-muted">
                {{ TYPE_META[tx.type]?.label || 'Movimiento' }} · {{ formatDate(tx.created_at) }}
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

      <!-- Paginación -->
      <nav
        v-if="!isLoading && pagination.last_page > 1"
        aria-label="Paginación del historial"
        class="pt-3 border-t border-gray-100 flex items-center justify-between gap-4"
      >
        <button
          type="button"
          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border-2 border-gray-200 text-xs font-bold text-brand-primary hover:bg-gray-50 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
          :disabled="pagination.current_page <= 1"
          @click="handlePageChange(pagination.current_page - 1)"
        >
          <ChevronLeft class="w-4 h-4" aria-hidden="true" />
          <span>Anterior</span>
        </button>

        <span class="text-xs font-semibold text-brand-muted">
          Página {{ pagination.current_page }} de {{ pagination.last_page }}
        </span>

        <button
          type="button"
          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border-2 border-gray-200 text-xs font-bold text-brand-primary hover:bg-gray-50 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
          :disabled="pagination.current_page >= pagination.last_page"
          @click="handlePageChange(pagination.current_page + 1)"
        >
          <span>Siguiente</span>
          <ChevronRight class="w-4 h-4" aria-hidden="true" />
        </button>
      </nav>
    </section>

    <!-- Avisos Web Push en tiempo real (puntos propios y grupo familiar) -->
    <PushNotificationCard v-if="!isViewingFamily" />

    <footer class="pt-2 pb-4 text-center text-xs text-brand-muted space-y-1.5">
      <p>
        Impulsado por
        <strong class="font-bold text-apothika-emerald">APOTHIKA</strong>
      </p>
      <nav
        aria-label="Información legal y contacto"
        class="flex items-center justify-center gap-2.5"
      >
        <RouterLink
          :to="{ name: 'privacy' }"
          class="underline-offset-2 hover:text-brand-primary hover:underline transition"
        >
          Política de privacidad
        </RouterLink>
        <span aria-hidden="true" class="opacity-50">·</span>
        <RouterLink
          :to="{ name: 'contact' }"
          class="underline-offset-2 hover:text-brand-primary hover:underline transition"
        >
          Contacto
        </RouterLink>
      </nav>
    </footer>

    <!-- Modal de cámara para escanear el QR del familiar -->
    <QrScannerModal
      v-if="showFamilyScanner"
      title="Escanear pase o llavero QR del familiar"
      hint="Apuntá la cámara al código QR del llavero físico o del pase digital de tu familiar."
      @scanned="handleFamilyQrScanned"
      @close="showFamilyScanner = false"
    />
  </main>
</template>