<script setup>
import { useRouter } from 'vue-router';

const router = useRouter();

function goBack() {
  if (window.history.length > 1) {
    router.back();
  } else {
    router.push('/');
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
          :to="{ name: 'contact' }"
          class="text-sm font-semibold text-teal-800 underline-offset-4 hover:underline"
        >
          Contacto
        </RouterLink>
      </nav>

      <!-- Tarjeta principal -->
      <article class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
        <header class="border-b border-slate-100 pb-5">
          <span class="inline-block rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800">
            Transparencia y ética en salud
          </span>
          <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
            Política de privacidad y marco sanitario
          </h1>
          <p class="mt-2 text-sm leading-relaxed text-slate-600">
            En <strong>APOTHIKA</strong> cuidamos tus datos personales con el mismo rigor que el
            ámbito farmacéutico exige para el cuidado de la salud. Este documento explica qué
            información tratamos, con qué finalidad y qué derechos te asisten según la normativa
            vigente en la República Argentina.
          </p>
          <p class="mt-2 text-xs text-slate-400">
            Última actualización: noviembre de 2026
          </p>
        </header>

        <div class="mt-6 space-y-6 text-sm leading-relaxed text-slate-700">
          <section>
            <h2 class="text-base font-bold text-slate-900">
              1. Responsables y alcance de la plataforma
            </h2>
            <p class="mt-1.5">
              APOTHIKA provee la infraestructura tecnológica de fidelización y educación preventiva
              bajo modalidad <em>white-label</em> para farmacias independientes adheridas. Cada
              farmacia es responsable de la gestión comercial de su club de beneficios en mostrador,
              mientras que APOTHIKA actúa como proveedor tecnológico bajo estrictos estándares de
              confidencialidad y seguridad de la información.
            </p>
          </section>

          <section>
            <h2 class="text-base font-bold text-slate-900">
              2. Principio de minimización: qué datos recopilamos
            </h2>
            <p class="mt-1.5">
              En cumplimiento del artículo 4 de la <strong>Ley Nacional N.º 25.326</strong> de
              Protección de los Datos Personales, recopilamos únicamente los datos mínimos y
              pertinentes para operar el programa de beneficios:
            </p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-slate-600">
              <li>
                Datos básicos de registro e identificación (nombre y apellido, DNI, correo
                electrónico y credencial QR).
              </li>
              <li>Historial de puntos acumulados, nivel de constancia y canjes realizados.</li>
              <li>Participación y resultados en trivias educativas de salud preventiva.</li>
            </ul>
          </section>

          <section class="rounded-2xl border border-teal-100 bg-teal-50/60 p-4">
            <h2 class="text-base font-bold text-teal-950">
              3. Protección de datos sensibles: qué datos nunca recopilamos
            </h2>
            <p class="mt-1.5 text-teal-900/90">
              De acuerdo con los artículos 2 y 7 de la Ley N.º 25.326, los datos relativos a la
              salud constituyen <strong>datos sensibles</strong> con protección reforzada. Por
              diseño ético y legal, APOTHIKA <strong>no solicita, registra ni almacena</strong>:
            </p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-teal-900/90">
              <li>Historias clínicas, diagnósticos, patologías ni tratamientos médicos.</li>
              <li>Recetas médicas ni registros de dispensa de medicamentos bajo receta.</li>
              <li>Datos biométricos o bancarios.</li>
            </ul>
            <p class="mt-2 font-medium text-teal-950">
              Tus datos personales jamás se venden, alquilan ni ceden a laboratorios ni a terceros
              con fines publicitarios.
            </p>
          </section>

          <section>
            <h2 class="text-base font-bold text-slate-900">
              4. Cumplimiento sanitario y normativa farmacéutica
            </h2>
            <p class="mt-1.5">
              El funcionamiento de APOTHIKA se alinea con la <strong>Ley Nacional N.º 17.565</strong>
              de ejercicio de la actividad farmacéutica, las leyes provinciales vigentes (como la
              Ley N.º 10.606 en la provincia de Buenos Aires), los códigos de ética de los colegios
              de farmacéuticos y los lineamientos de la <strong>ANMAT</strong>:
            </p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-slate-600">
              <li>
                <strong>Exclusión de medicamentos bajo receta:</strong> la acumulación de puntos y
                el canje de beneficios aplican exclusivamente a productos de venta libre (OTC),
                dermocosmética, cuidado personal, higiene y participación educativa. En ningún caso
                se incentiva, promociona ni premia la adquisición de medicamentos bajo receta.
              </li>
              <li>
                <strong>Carácter educativo de las trivias:</strong> los contenidos preventivos son
                curados centralmente con criterio sanitario, no promueven la automedicación y
                <strong>no reemplazan la consulta médica ni el consejo profesional del farmacéutico</strong>
                en el mostrador.
              </li>
            </ul>
          </section>

          <section>
            <h2 class="text-base font-bold text-slate-900">
              5. Derechos de las personas usuarias (derechos ARCO)
            </h2>
            <p class="mt-1.5">
              Como titular de los datos personales tenés derecho a solicitar el <strong>acceso</strong>
              en forma gratuita (en intervalos no inferiores a seis meses, salvo que se acredite un
              interés legítimo, conforme al art. 14 inc. 3 de la Ley N.º 25.326), así como la
              <strong>rectificación, actualización o supresión</strong> de tus datos y la baja
              definitiva de tu cuenta en cualquier momento.
            </p>
            <p class="mt-1.5">
              Para ejercer cualquiera de estos derechos, podés escribirnos directamente desde
              nuestra sección de
              <RouterLink
                :to="{ name: 'contact' }"
                class="font-semibold text-teal-800 underline underline-offset-2"
              >
                contacto
              </RouterLink>.
            </p>
          </section>

          <section class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">
              Órgano de control — Resolución AAIP 14/2018
            </h2>
            <p class="mt-1.5">
              La <strong>AGENCIA DE ACCESO A LA INFORMACIÓN PÚBLICA</strong>, en su carácter de
              Órgano de Control de la Ley N.º 25.326, tiene la atribución de atender las denuncias y
              reclamos que interpongan quienes resulten afectados en sus derechos por incumplimiento
              de las normas vigentes en materia de protección de datos personales.
            </p>
          </section>
        </div>
      </article>
    </div>
  </main>
</template>