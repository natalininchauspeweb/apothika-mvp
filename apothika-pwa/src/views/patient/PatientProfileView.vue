<script setup>
import { computed, inject, ref, watch } from 'vue';
import {
  ArrowLeft,
  CheckCircle2,
  QrCode,
  RotateCcw,
  Save,
  ShieldCheck,
  User,
} from 'lucide-vue-next';
import { useAuth } from '../../composables/useAuth';
import { useTheme } from '../../composables/useTheme';
import { updateOwnProfile } from '../../services/auth';
import { globalFeedbackKey } from '../../symbols/inject';
import BaseLabel from '../../components/form/BaseLabel.vue';
import BaseInput from '../../components/form/BaseInput.vue';
import LoaderButton from '../../components/form/LoaderButton.vue';

const { loggedUser } = useAuth();
const { pharmacyBranding } = useTheme();
const feedback = inject(globalFeedbackKey);

const form = ref({
  name: '',
  dni: '',
  email: '',
  phone: '',
});

const fieldErrors = ref({});
const isSaving = ref(false);
const savedJustNow = ref(false);

function hydrateForm(user) {
  form.value = {
    name: user?.name || '',
    dni: user?.dni || '',
    email: user?.email || '',
    phone: user?.phone || '',
  };
  fieldErrors.value = {};
}

watch(
  loggedUser,
  (user) => {
    if (user?.id) {
      hydrateForm(user);
    }
  },
  { immediate: true }
);

const hasChanges = computed(() => {
  const user = loggedUser.value;
  return (
    form.value.name.trim() !== (user.name || '') ||
    form.value.dni.replace(/\D+/g, '') !== (user.dni || '') ||
    form.value.email.trim().toLowerCase() !== (user.email || '').toLowerCase() ||
    form.value.phone.trim() !== (user.phone || '')
  );
});

const lastEditorLabel = computed(() => {
  const editor = loggedUser.value.profile_updated_by;
  if (!editor || typeof editor !== 'object') return null;

  if (editor.id === loggedUser.value.id) {
    return 'Vos (titular de la cuenta)';
  }

  if (editor.role === 'pharmacy') {
    return `${editor.name} (asistido en mostrador)`;
  }

  return editor.name || null;
});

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

async function handleSubmit() {
  if (isSaving.value) return;

  isSaving.value = true;
  savedJustNow.value = false;
  fieldErrors.value = {};
  feedback.clear();

  try {
    const result = await updateOwnProfile({
      name: form.value.name.trim(),
      dni: form.value.dni.replace(/\D+/g, ''),
      email: form.value.email.trim().toLowerCase(),
      phone: form.value.phone.trim() || null,
    });

    savedJustNow.value = true;
    feedback.show({
      type: 'success',
      message: result.message || 'Tus datos personales fueron actualizados correctamente.',
    });
  } catch (error) {
    fieldErrors.value = error.errors || {};
    feedback.show({
      type: 'error',
      message: error.message || 'Revisá los campos antes de guardar tus cambios.',
    });
  } finally {
    isSaving.value = false;
  }
}
</script>

<template>
  <main class="max-w-3xl mx-auto w-full px-4 py-6 space-y-6">
    <!-- Cabecera -->
    <section class="card-duo p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <RouterLink
          :to="{ name: 'patient.home' }"
          class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-secondary hover:underline"
        >
          <ArrowLeft class="w-4 h-4" aria-hidden="true" />
          <span>Volver a Inicio</span>
        </RouterLink>

        <span class="text-xs font-bold uppercase tracking-wider text-brand-muted">
          {{ pharmacyBranding.name }}
        </span>
      </div>

      <div class="space-y-1">
        <p class="text-xs font-bold uppercase tracking-wider text-brand-secondary inline-flex items-center gap-1.5">
          <User class="w-4 h-4" aria-hidden="true" />
          <span>Datos personales</span>
        </p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-primary">
          Mi perfil
        </h1>
        <p class="text-sm text-brand-muted">
          Mantené actualizados tus datos de identificación y contacto para operar sin demoras en el mostrador.
        </p>
      </div>
    </section>

    <!-- Formulario de edición -->
    <section aria-labelledby="profile-form-heading" class="card-duo p-6 space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="profile-form-heading" class="text-lg font-extrabold text-brand-primary">
          Datos de tu cuenta
        </h2>

        <button
          v-if="hasChanges"
          type="button"
          class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-muted hover:text-brand-primary transition cursor-pointer"
          @click="hydrateForm(loggedUser)"
        >
          <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
          <span>Descartar cambios</span>
        </button>
      </div>

      <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="sm:col-span-2">
            <BaseLabel for="profile-name">Nombre y apellido</BaseLabel>
            <BaseInput
              id="profile-name"
              v-model="form.name"
              type="text"
              autocomplete="name"
              maxlength="120"
              placeholder="Ej.: Camila Gómez"
              :has-error="Boolean(fieldErrors.name)"
              required
            />
            <p v-if="fieldErrors.name" class="mt-1 text-xs font-medium text-game-error">
              {{ fieldErrors.name[0] }}
            </p>
          </div>

          <div>
            <BaseLabel for="profile-dni">DNI (sin puntos)</BaseLabel>
            <BaseInput
              id="profile-dni"
              v-model="form.dni"
              type="text"
              inputmode="numeric"
              maxlength="12"
              placeholder="Ej.: 38456123"
              :has-error="Boolean(fieldErrors.dni)"
              required
            />
            <p v-if="fieldErrors.dni" class="mt-1 text-xs font-medium text-game-error">
              {{ fieldErrors.dni[0] }}
            </p>
          </div>

          <div>
            <BaseLabel for="profile-phone">Teléfono de contacto (opcional)</BaseLabel>
            <BaseInput
              id="profile-phone"
              v-model="form.phone"
              type="tel"
              autocomplete="tel"
              maxlength="30"
              placeholder="Ej.: 11 5555-4321"
              :has-error="Boolean(fieldErrors.phone)"
            />
            <p v-if="fieldErrors.phone" class="mt-1 text-xs font-medium text-game-error">
              {{ fieldErrors.phone[0] }}
            </p>
          </div>

          <div class="sm:col-span-2">
            <BaseLabel for="profile-email">Correo electrónico</BaseLabel>
            <BaseInput
              id="profile-email"
              v-model="form.email"
              type="email"
              autocomplete="email"
              maxlength="255"
              placeholder="tu@correo.com"
              :has-error="Boolean(fieldErrors.email)"
              required
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs font-medium text-game-error">
              {{ fieldErrors.email[0] }}
            </p>
          </div>
        </div>

        <!-- Identificador QR de solo lectura -->
        <div class="rounded-2xl bg-brand-surface/75 border-2 border-gray-200/80 p-4 flex items-start gap-3">
          <span class="w-9 h-9 rounded-xl bg-white border border-gray-200 text-brand-secondary inline-flex items-center justify-center shrink-0">
            <QrCode class="w-5 h-5" aria-hidden="true" />
          </span>
          <div class="space-y-0.5 text-xs">
            <p class="font-bold text-brand-primary">
              Código identificador de pase:
              <span class="font-mono">{{ loggedUser.qr_code || 'Sin asignar' }}</span>
            </p>
            <p class="text-brand-muted leading-relaxed">
              Este código se mantiene fijo aunque corrijas tu DNI o correo, para que tu pase digital o llavero físico siga funcionando sin inconvenientes.
            </p>
          </div>
        </div>

        <div class="pt-1">
          <LoaderButton
            :loading="isSaving"
            :disabled="!hasChanges"
            variant="primary"
            full-width
          >
            <Save class="w-4 h-4" aria-hidden="true" />
            <span>Guardar cambios</span>
          </LoaderButton>
        </div>

        <p
          v-if="savedJustNow && !hasChanges"
          role="status"
          aria-live="polite"
          class="text-xs font-bold text-game-success inline-flex items-center gap-1.5"
        >
          <CheckCircle2 class="w-4 h-4 shrink-0" aria-hidden="true" />
          <span>Tus datos están al día.</span>
        </p>
      </form>
    </section>

    <!-- Transparencia y constancia de rectificación (Ley 25.326) -->
    <section aria-labelledby="profile-legal-heading" class="card-duo p-6 space-y-3 bg-brand-surface/40">
      <div class="inline-flex items-center gap-2">
        <ShieldCheck class="w-5 h-5 text-brand-secondary shrink-0" aria-hidden="true" />
        <h2 id="profile-legal-heading" class="text-base font-extrabold text-brand-primary">
          Transparencia y respaldo de datos (Ley N.º 25.326)
        </h2>
      </div>

      <p class="text-xs text-brand-muted leading-relaxed">
        Solo almacenamos los datos mínimos necesarios para acreditar tus puntos y validar beneficios. Si alguna vez necesitás ayuda para corregir un dato en la farmacia, el sistema deja constancia de la fecha y de quién realizó la rectificación presencial.
      </p>

      <div
        v-if="loggedUser.profile_updated_at"
        class="rounded-xl bg-white border border-gray-200 p-3.5 text-xs space-y-1 text-brand-muted"
      >
        <p class="font-bold text-brand-primary">Última actualización registrada</p>
        <p>
          Fecha: <strong class="text-brand-primary">{{ formatDate(loggedUser.profile_updated_at) }}</strong>
        </p>
        <p v-if="lastEditorLabel">
          Realizada por: <strong class="text-brand-primary">{{ lastEditorLabel }}</strong>
        </p>
        <p v-if="loggedUser.profile_update_reason">
          Motivo: <span class="text-brand-primary">{{ loggedUser.profile_update_reason }}</span>
        </p>
      </div>

      <p class="text-xs text-brand-muted">
        Podés consultar en cualquier momento nuestra
        <RouterLink
          :to="{ name: 'privacy' }"
          class="font-bold text-brand-secondary underline-offset-2 hover:underline"
        >
          Política de privacidad y marco sanitario
        </RouterLink>.
      </p>
    </section>
  </main>
</template>