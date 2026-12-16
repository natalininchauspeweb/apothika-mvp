<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { KeyRound, Printer, X } from 'lucide-vue-next';
import QRCode from 'qrcode';

const props = defineProps({
  client: {
    type: Object,
    required: true,
  },
  pharmacy: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(['close']);

const qrDataUrl = ref('');
const isGenerating = ref(true);

const pharmacyName = computed(() => props.pharmacy?.name || 'Farmacia');
const pharmacyLogoUrl = computed(() => props.pharmacy?.logo_url || '');

async function buildQrImage() {
  if (!props.client?.qr_code) return;
  isGenerating.value = true;
  try {
    qrDataUrl.value = await QRCode.toDataURL(props.client.qr_code, {
      width: 420,
      margin: 1,
      errorCorrectionLevel: 'M',
      color: {
        dark: '#111827',
        light: '#FFFFFF',
      },
    });
  } finally {
    isGenerating.value = false;
  }
}

function handleKeydown(event) {
  if (event.key === 'Escape') {
    emit('close');
  }
}

function handlePrintKeychain() {
  if (!qrDataUrl.value) return;

  const printWindow = window.open('', '_blank', 'width=520,height=640');
  if (!printWindow) return;

  const safeName = String(props.client.name || '').replace(/</g, '&lt;');
  const safeDni = String(props.client.dni || '').replace(/</g, '&lt;');
  const safeCode = String(props.client.qr_code || '').replace(/</g, '&lt;');
  const safePharmacy = String(pharmacyName.value || '').replace(/</g, '&lt;');
  const apothikaIconUrl = `${window.location.origin}/icons/icon-192.png`;

  const logoBlock = pharmacyLogoUrl.value
    ? `<img src="${pharmacyLogoUrl.value}" alt="Logo de ${safePharmacy}" style="max-height:22px;max-width:95px;object-fit:contain;" />`
    : `<span style="font-weight:800;font-size:10px;letter-spacing:0.06em;color:#002D3A;text-transform:uppercase;">${safePharmacy}</span>`;

  printWindow.document.write(`<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Llavero QR — ${safeName}</title>
  <style>
    @page { margin: 12mm; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Albert Sans', 'Segoe UI', system-ui, sans-serif;
      background: #ffffff;
      color: #1f2937;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      gap: 16px;
    }
    .cut-guide {
      border: 1px dashed #9ca3af;
      padding: 6px;
      border-radius: 14px;
    }
    .keychain {
      position: relative;
      width: 54mm;
      height: 54mm;
      border-radius: 5mm;
      background: #ffffff;
      border: 1px solid #e5e7eb;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: space-between;
      padding: 3.5mm 3mm 2mm;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .ring-hole {
      width: 3.4mm;
      height: 3.4mm;
      border-radius: 999px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      position: absolute;
      top: 2mm;
      left: 50%;
      transform: translateX(-50%);
    }
    .brand-top {
      margin-top: 3.5mm;
      height: 6mm;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .qr-wrap {
      width: 31mm;
      height: 31mm;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 2;
    }
    .qr-wrap img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }
    .wave-bg {
      position: absolute;
      inset-x: 0;
      bottom: 0;
      width: 100%;
      height: 15mm;
      z-index: 1;
    }
    .apothika-foot {
      position: relative;
      z-index: 2;
      display: inline-flex;
      align-items: center;
      gap: 1.5mm;
      color: #ffffff;
      font-weight: 800;
      font-size: 8.5pt;
      letter-spacing: 0.08em;
      padding-bottom: 0.6mm;
    }
    .apothika-foot img {
      width: 3.6mm;
      height: 3.6mm;
      object-fit: contain;
    }
    .meta {
      text-align: center;
      font-size: 11px;
      color: #4b5563;
      line-height: 1.5;
    }
    .meta strong { color: #111827; }
    .meta code { font-family: ui-monospace, monospace; font-size: 10px; }
  </style>
</head>
<body>
  <div class="cut-guide">
    <div class="keychain">
      <div class="ring-hole"></div>
      <div class="brand-top">${logoBlock}</div>
      <div class="qr-wrap">
        <img src="${qrDataUrl.value}" alt="Código QR de ${safeName}" />
      </div>
      <svg class="wave-bg" viewBox="0 0 240 70" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,34 C42,6 88,48 140,30 C182,16 212,26 240,38 L240,70 L0,70 Z" fill="#46B89D" />
        <path d="M0,42 C46,16 94,54 146,36 C188,22 216,34 240,46 L240,70 L0,70 Z" fill="#165A4B" />
        <path d="M4,29 C46,2 92,43 142,25 C184,11 214,22 238,34" fill="none" stroke="#F06A64" stroke-width="3" stroke-linecap="round" stroke-dasharray="1 7" />
      </svg>
      <div class="apothika-foot">
        <img src="${apothikaIconUrl}" alt="" />
        <span>APOTHIKA</span>
      </div>
    </div>
  </div>
  <div class="meta">
    <p><strong>${safeName}</strong> · DNI ${safeDni}</p>
    <p><code>${safeCode}</code></p>
  </div>
  <script>
    window.onload = function () {
      setTimeout(function () { window.print(); }, 250);
    };
  <\/script>
</body>
</html>`);
  printWindow.document.close();
}

onMounted(() => {
  buildQrImage();
  window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
  <div
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="keychain-modal-title"
    @click.self="emit('close')"
  >
    <div class="w-full max-w-md rounded-3xl bg-white border-2 border-apothika-emerald/25 shadow-xl overflow-hidden">
      <!-- Cabecera del modal -->
      <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-gray-100">
        <div class="inline-flex items-center gap-2">
          <KeyRound class="w-5 h-5 text-apothika-emerald" aria-hidden="true" />
          <h2 id="keychain-modal-title" class="text-base font-extrabold text-apothika-charcoal">
            Llavero físico con QR
          </h2>
        </div>

        <button
          type="button"
          aria-label="Cerrar vista previa del llavero"
          class="p-1.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-100 transition cursor-pointer"
          @click="emit('close')"
        >
          <X class="w-4 h-4" aria-hidden="true" />
        </button>
      </div>

      <!-- Cuerpo: vista previa del llavero -->
      <div class="p-6 space-y-5 flex flex-col items-center bg-apothika-offwhite/70">
        <!-- Tarjeta cuadrada inspirada en el diseño físico del llavero -->
        <div class="relative w-64 h-64 rounded-3xl bg-white border-2 border-gray-200 shadow-md overflow-hidden flex flex-col items-center justify-between pt-7 pb-2.5 px-4">
          <!-- Perforación superior simulada para argolla -->
          <span
            aria-hidden="true"
            class="absolute top-2.5 left-1/2 -translate-x-1/2 w-4 h-4 rounded-full border-2 border-gray-300 bg-gray-100 shadow-inner"
          />

          <!-- Logo de la farmacia -->
          <div class="h-7 flex items-center justify-center z-10">
            <img
              v-if="pharmacyLogoUrl"
              :src="pharmacyLogoUrl"
              :alt="`Logo de ${pharmacyName}`"
              class="max-h-6 max-w-28 object-contain"
            />
            <span
              v-else
              class="text-xs font-extrabold uppercase tracking-wider text-brand-primary"
            >
              {{ pharmacyName }}
            </span>
          </div>

          <!-- Código QR central -->
          <div class="w-36 h-36 flex items-center justify-center z-10 bg-white rounded-xl p-1">
            <img
              v-if="qrDataUrl"
              :src="qrDataUrl"
              :alt="`Código QR personal de ${client.name}`"
              class="w-full h-full object-contain"
            />
            <span v-else class="text-xs text-brand-muted">Generando QR...</span>
          </div>

          <!-- Trama orgánica inferior: Verde Esmeralda + Menta + Puntos Coral -->
          <svg
            class="absolute inset-x-0 bottom-0 w-full h-16 pointer-events-none"
            viewBox="0 0 240 70"
            preserveAspectRatio="none"
            aria-hidden="true"
          >
            <path
              d="M0,34 C42,6 88,48 140,30 C182,16 212,26 240,38 L240,70 L0,70 Z"
              fill="#46B89D"
            />
            <path
              d="M0,42 C46,16 94,54 146,36 C188,22 216,34 240,46 L240,70 L0,70 Z"
              fill="#165A4B"
            />
            <path
              d="M4,29 C46,2 92,43 142,25 C184,11 214,22 238,34"
              fill="none"
              stroke="#F06A64"
              stroke-width="3"
              stroke-linecap="round"
              stroke-dasharray="1 7"
            />
          </svg>

          <!-- Co-branding APOTHIKA en la base -->
          <div class="relative z-10 inline-flex items-center gap-1.5 text-white font-heading font-extrabold text-xs tracking-widest">
            <img
              src="/icons/icon-192.png"
              alt=""
              aria-hidden="true"
              class="w-4 h-4 object-contain"
            />
            <span>APOTHIKA</span>
          </div>
        </div>

        <!-- Datos del titular -->
        <div class="text-center space-y-1">
          <p class="text-sm font-extrabold text-apothika-charcoal">
            {{ client.name }}
          </p>
          <p class="text-xs text-brand-muted">
            DNI {{ client.dni }} · <span class="font-mono font-bold text-apothika-emerald">{{ client.qr_code }}</span>
          </p>
          <p class="text-[11px] text-brand-muted max-w-xs">
            Escaneando este llavero en caja, el cliente acumula puntos OTC y canjea beneficios sin necesidad de usar celular.
          </p>
        </div>
      </div>

      <!-- Acciones -->
      <div class="px-5 py-4 bg-white border-t border-gray-100 flex items-center justify-end gap-2.5">
        <button
          type="button"
          class="px-4 py-2 rounded-xl border-2 border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-apothika-charcoal transition cursor-pointer"
          @click="emit('close')"
        >
          Cerrar
        </button>
        <button
          type="button"
          class="btn-duo bg-apothika-emerald text-white text-xs font-bold px-4 py-2 rounded-xl inline-flex items-center gap-2 cursor-pointer disabled:opacity-50"
          :disabled="isGenerating || !qrDataUrl"
          @click="handlePrintKeychain"
        >
          <Printer class="w-4 h-4" aria-hidden="true" />
          <span>Imprimir / Guardar PDF</span>
        </button>
      </div>
    </div>
  </div>
</template>