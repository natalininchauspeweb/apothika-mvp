<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();
const copiedEmail = ref('');

// Correo de contacto general del proyecto, para farmacias y consultas de privacidad
const projectEmail = 'apothika.app@gmail.com';

const creators = [
  {
    name: 'Natalin Inchauspe',
    initials: 'NI',
    role: 'Co-creadora · Diseño UX/UI y desarrollo web',
    focus: 'Programación front-end, diseño visual y accesibilidad digital.',
    email: 'natalin.inchauspe@davinci.edu.ar',
    linkedin: 'https://www.linkedin.com/in/natalininchauspe/',
  },
  {
    name: 'Julieta Mendieta',
    initials: 'JM',
    role: 'Co-creadora · Diseño UX/UI y desarrollo web',
    focus: 'Programación front-end, diseño visual y accesibilidad digital.',
    email: 'julieta.mendieta@davinci.edu.ar',
    linkedin: 'https://www.linkedin.com/in/julieta-mendieta-18606a148/',
  },
];

function goBack() {
  if (window.history.length > 1) {
    router.back();
  } else {
    router.push('/');
  }
}

async function copyEmail(email) {
  try {
    await navigator.clipboard.writeText(email);
    copiedEmail.value = email;
    setTimeout(() => {
      if (copiedEmail.value === email) copiedEmail.value = '';
    }, 2500);
  } catch {
    window.location.href = `mailto:${email}`;
  }
}
</script>

<template>
  <main class="min-h-screen bg-slate-50 px-4 py-8 text-slate-800 sm:px-6">
    <div class="mx-auto max-w-2xl">
      <!-- Barra superior -->
      <nav aria-label="Navegación de página" class="mb-6 flex items-center justify-between">
        <button
          type="button"
          @click="goBack"
          class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-100 cursor-pointer"
        >
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
          </svg>
          <span>Volver</span>
        </button>

        <RouterLink
          :to="{ name: 'privacy' }"
          class="text-sm font-semibold text-teal-800 underline-offset-4 hover:underline"
        >
          Política de privacidad
        </RouterLink>
      </nav>

      <!-- Encabezado -->
      <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
        <span class="inline-block rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800">
          Sobre APOTHIKA
        </span>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
          Contacto y equipo creador
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
          <strong>APOTHIKA</strong> nace para acompañar a las farmacias independientes en su
          transformación digital, combinando fidelización sin fricción y educación en salud
          preventiva centrada en las personas.
        </p>

        <!-- Tarjetas de creadoras -->
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
          <article
            v-for="creator in creators"
            :key="creator.name"
            class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/70 p-5"
          >
            <div>
              <div class="flex items-center gap-3">
                <div
                  class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-900 text-sm font-bold text-white"
                  aria-hidden="true"
                >
                  {{ creator.initials }}
                </div>
                <div>
                  <h2 class="text-base font-bold text-slate-900">
                    {{ creator.name }}
                  </h2>
                  <p class="text-xs font-medium text-teal-800">
                    {{ creator.role }}
                  </p>
                </div>
              </div>

              <p class="mt-3 text-xs leading-relaxed text-slate-600">
                {{ creator.focus }}
              </p>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
              <a
                :href="`mailto:${creator.email}`"
                :aria-label="`Escribir correo a ${creator.name}`"
                class="inline-flex flex-1 items-center justify-center rounded-xl bg-teal-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-teal-800"
              >
                Escribir correo
              </a>
              <a
                :href="creator.linkedin"
                target="_blank"
                rel="noopener noreferrer"
                :aria-label="`Perfil de LinkedIn de ${creator.name} (se abre en una nueva pestaña)`"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
              >
                LinkedIn
              </a>
            </div>
          </article>
        </div>

        <!-- Canal general / farmacias y derechos de datos -->
        <section class="mt-6 rounded-2xl border border-teal-100 bg-teal-50/60 p-5">
          <h2 class="text-sm font-bold text-teal-950">
            ¿Querés sumar tu farmacia o realizar una consulta sobre tus datos?
          </h2>
          <p class="mt-1 text-xs leading-relaxed text-teal-900/90">
            Escribinos a nuestro canal directo para demostraciones, consultas institucionales o
            solicitudes vinculadas a tu cuenta y derechos de privacidad.
          </p>

          <div class="mt-3 flex flex-wrap items-center gap-2">
            <a
              :href="`mailto:${projectEmail}?subject=Consulta%20APOTHIKA`"
              class="inline-flex items-center rounded-xl bg-teal-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-800"
            >
              {{ projectEmail }}
            </a>
            <button
              type="button"
              @click="copyEmail(projectEmail)"
              class="inline-flex items-center rounded-xl border border-teal-200 bg-white px-3.5 py-2 text-xs font-semibold text-teal-900 transition hover:bg-teal-100/60 cursor-pointer"
            >
              {{ copiedEmail === projectEmail ? 'Correo copiado' : 'Copiar correo' }}
            </button>
          </div>
          <p v-if="copiedEmail === projectEmail" role="status" aria-live="polite" class="sr-only">
            Correo copiado al portapapeles.
          </p>
        </section>
      </section>
    </div>
  </main>
</template>