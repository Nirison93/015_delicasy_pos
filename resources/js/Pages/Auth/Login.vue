<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import InputError from "@/Components/InputError.vue";
import TextInput from "@/Components/TextInput.vue";
import { computed, ref, onMounted } from "vue";

const page = usePage();
const companyInfo = computed(() => page.props.companyInfo);

defineProps({
  canResetPassword: Boolean,
  status: String,
});

const showPassword = ref(false);
const isFormVisible = ref(false);
const snowflakes = Array.from({ length: 48 }, (_, index) => ({
  left: (index * 37 + 11) % 100,
  size: 4 + (index * 5) % 9,
  delay: -((index * 0.43) % 12),
  duration: 7 + (index * 3) % 8,
  drift: ((index * 29) % 70) - 35,
  opacity: 0.45 + (index % 5) * 0.1,
}));

const form = useForm({
  identity: "",
  password: "",
  remember: false,
});

onMounted(() => {
  isFormVisible.value = true;
});

const submit = () => {
  form
    .transform((data) => ({
      ...data,
      remember: form.remember ? "on" : "",
    }))
    .post(route("login"), {
      onFinish: () => form.reset("password"),
    });
};
</script>

<template>
  <Head title="Log in" />

  <div class="min-h-screen bg-slate-950 lg:grid lg:grid-cols-[1.05fr_0.95fr]">
    <section class="group relative hidden min-h-screen overflow-hidden lg:block">
      <img
        src="/images/login_page_img.webp"
        alt="Restaurant dining area"
        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.02]"
      />
      <div class="absolute inset-0 bg-gradient-to-br from-slate-950/70 via-slate-950/30 to-emerald-950/60"></div>

      <div class="christmas-lights" aria-hidden="true">
        <span v-for="light in 12" :key="light" :style="{ '--light-delay': `${light * -0.18}s` }"></span>
      </div>

      <div class="snowfall" aria-hidden="true">
        <span
          v-for="(flake, index) in snowflakes"
          :key="index"
          class="snowflake"
          :style="{
            '--left': `${flake.left}%`,
            '--size': `${flake.size}px`,
            '--delay': `${flake.delay}s`,
            '--duration': `${flake.duration}s`,
            '--drift': `${flake.drift}px`,
            '--snow-opacity': flake.opacity,
          }"
        ></span>
      </div>

      <div class="festive-sky" aria-hidden="true">
        <svg class="sleigh-flight" viewBox="0 0 760 290" fill="none" xmlns="http://www.w3.org/2000/svg">
          <g class="reindeer reindeer-one">
            <path d="M142 174c18-16 41-14 53 2 10 13 7 31-7 39-17 10-42 2-49-13-5-10-4-20 3-28Z" fill="#8B4A2D"/>
            <path d="M187 181l30-10 15 8-38 16-7-14Z" fill="#A65C3A"/>
            <path d="M215 169l19-14 10 5-14 19-15-10Z" fill="#9B5535"/>
            <circle cx="234" cy="162" r="3.5" fill="#fff"/>
            <circle cx="241" cy="160" r="5.5" fill="#F43F5E"/>
            <path d="M218 165l-9-21m12 18 8-18m-20 22-17-10" stroke="#6B3A25" stroke-width="4" stroke-linecap="round"/>
            <path d="M151 204l-5 38m32-34 8 35" stroke="#6B3A25" stroke-width="7" stroke-linecap="round"/>
          </g>
          <g class="reindeer reindeer-two">
            <path d="M246 174c18-16 41-14 53 2 10 13 7 31-7 39-17 10-42 2-49-13-5-10-4-20 3-28Z" fill="#975136"/>
            <path d="M291 181l30-10 15 8-38 16-7-14Z" fill="#B66A43"/>
            <path d="M319 169l19-14 10 5-14 19-15-10Z" fill="#A65C3A"/>
            <circle cx="338" cy="162" r="3.5" fill="#fff"/>
            <circle cx="345" cy="160" r="5.5" fill="#F43F5E"/>
            <path d="M322 165l-9-21m12 18 8-18m-20 22-17-10" stroke="#74432E" stroke-width="4" stroke-linecap="round"/>
            <path d="M255 204l-5 38m32-34 8 35" stroke="#74432E" stroke-width="7" stroke-linecap="round"/>
          </g>
          <g class="reindeer reindeer-three">
            <path d="M350 174c18-16 41-14 53 2 10 13 7 31-7 39-17 10-42 2-49-13-5-10-4-20 3-28Z" fill="#8B4A2D"/>
            <path d="M395 181l30-10 15 8-38 16-7-14Z" fill="#A65C3A"/>
            <path d="M423 169l19-14 10 5-14 19-15-10Z" fill="#9B5535"/>
            <circle cx="442" cy="162" r="3.5" fill="#fff"/>
            <circle cx="449" cy="160" r="5.5" fill="#F43F5E"/>
            <path d="M426 165l-9-21m12 18 8-18m-20 22-17-10" stroke="#6B3A25" stroke-width="4" stroke-linecap="round"/>
            <path d="M359 204l-5 38m32-34 8 35" stroke="#6B3A25" stroke-width="7" stroke-linecap="round"/>
          </g>
          <path d="M196 200c70-11 142-11 214 1" stroke="#FACC15" stroke-width="3" stroke-dasharray="7 9" stroke-linecap="round"/>
          <path d="M406 198h156l22 43H425l-19-43Z" fill="#B91C1C"/>
          <path d="M422 202h145l-7 16H416l6-16Z" fill="#F59E0B"/>
          <path d="M423 238c37 24 126 24 162 0" stroke="#7C3A20" stroke-width="9" stroke-linecap="round"/>
          <path d="M435 246c42 14 105 14 142 0" stroke="#FBBF24" stroke-width="4" stroke-linecap="round"/>
          <g class="santa">
            <circle cx="488" cy="159" r="28" fill="#F8FAFC"/>
            <path d="M460 163c2-32 18-48 39-48 17 0 32 10 38 32-25-7-50-1-77 16Z" fill="#DC2626"/>
            <circle cx="500" cy="112" r="7" fill="#DC2626"/>
            <path d="M472 158c11 10 34 11 49 0l-4 17c-11 10-32 11-43 0l-2-17Z" fill="#F8FAFC"/>
            <circle cx="501" cy="145" r="3" fill="#1E293B"/>
            <path d="M500 155c8 1 12 5 12 9-6 6-18 5-23-1" fill="#F8FAFC"/>
            <path d="M463 176c20-8 46-8 65 1l12 22h-92l15-23Z" fill="#DC2626"/>
            <rect x="459" y="196" width="81" height="8" rx="4" fill="#1F2937"/>
            <rect x="491" y="196" width="13" height="9" rx="2" fill="#FCD34D"/>
            <path d="M456 210h88" stroke="#F8FAFC" stroke-width="8" stroke-linecap="round"/>
          </g>
          <g fill="#10B981">
            <rect x="530" y="220" width="18" height="13" rx="3"/>
            <rect x="550" y="218" width="18" height="15" rx="3"/>
            <rect x="568" y="221" width="15" height="12" rx="3"/>
          </g>
          <g fill="#F8FAFC">
            <circle cx="540" cy="222" r="3"/>
            <circle cx="556" cy="220" r="3"/>
            <circle cx="575" cy="223" r="3"/>
          </g>
        </svg>
      </div>

      <div class="absolute bottom-10 left-10 right-10">
        <div class="mb-4 flex items-center gap-3">
          <span class="h-px w-12 bg-emerald-300/70"></span>
          <span class="text-[12px] font-bold uppercase tracking-[0.28em] text-emerald-200">Season's greetings</span>
        </div>
        <p class="max-w-md text-[42px] font-bold leading-[1.05] tracking-tight text-white">
          Warm wishes for a festive season <br> Online මුදලාලී
        </p>
      </div>

    </section>

    <main class="flex min-h-screen items-center justify-center bg-slate-50 px-5 py-10 sm:px-8 lg:px-12">
      <div
        class="w-full max-w-[460px] transition-all duration-700"
        :class="isFormVisible ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
      >
        <div class="mb-8 flex items-center gap-3 lg:hidden">
          <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-md shadow-emerald-900/15">
            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5.25 9v11.25h13.5V9M9 20.25v-6h6v6" />
            </svg>
          </span>
          <span class="text-[16px] font-bold text-slate-800">Delicasy POS</span>
        </div>

        <div class="mb-7">
          <p class="mb-2 text-[13px] font-semibold uppercase tracking-[0.16em] text-emerald-700">
            Welcome back
          </p>
          <h1 class="text-[34px] font-bold tracking-tight text-slate-900">Sign in to your account</h1>
          <p class="mt-2 text-[15px] leading-6 text-slate-500">
            Enter your details below to continue.
          </p>
        </div>

        <form
          @submit.prevent="submit"
          class="space-y-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-[0_18px_50px_-24px_rgba(15,23,42,0.22)] sm:p-8"
        >
          <div>
            <label for="identity" class="mb-2 block text-[14px] font-semibold text-slate-700">
              Username or email
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
              </span>
              <TextInput
                id="identity"
                v-model="form.identity"
                type="text"
                class="h-[58px] w-full rounded-xl border border-slate-200 bg-slate-50 pl-12 pr-4 text-[16px] text-slate-900 shadow-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10"
                required
                autofocus
                placeholder="Enter your username"
                autocomplete="username"
              />
            </div>
            <InputError class="mt-2 text-[13px] text-red-600" :message="form.errors.identity" />
          </div>

          <div>
            <label for="password" class="mb-2 block text-[14px] font-semibold text-slate-700">
              Password
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
              </span>
              <TextInput
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                class="h-[58px] w-full rounded-xl border border-slate-200 bg-slate-50 pl-12 pr-14 text-[16px] text-slate-900 shadow-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10"
                required
                placeholder="Enter your password"
                autocomplete="current-password"
              />
              <button
                type="button"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                :aria-pressed="showPassword"
                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"
                @click="showPassword = !showPassword"
              >
                <svg v-if="!showPassword" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <svg v-else class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12c1.292 4.338 5.31 7.5 10.066 7.5.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
              </button>
            </div>
            <InputError class="mt-2 text-[13px] text-red-600" :message="form.errors.password" />
          </div>

          <button
            type="submit"
            :disabled="form.processing"
            class="flex h-[60px] w-full items-center justify-center gap-3 rounded-xl bg-emerald-600 px-5 text-[16px] font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
          >
            <svg v-if="form.processing" class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
              <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity="0.25" stroke-width="4" />
              <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
            </svg>
            <span>{{ form.processing ? "Signing in..." : "Sign in" }}</span>
          </button>
        </form>

        <div v-if="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[14px] text-emerald-800">
          {{ status }}
        </div>

        <p class="mt-7 text-center text-[13px] text-slate-500">
          Powered by
          <span class="font-semibold text-emerald-700">ඔන්ලයින් මුදලාලී</span>
        </p>
      </div>
    </main>
  </div>
</template>

<style scoped>
.christmas-lights {
  position: absolute;
  z-index: 8;
  top: 20px;
  left: 4%;
  right: 4%;
  height: 34px;
  display: flex;
  justify-content: space-between;
  border-top: 2px solid rgba(255, 255, 255, 0.22);
  border-radius: 50%;
}

.christmas-lights span {
  width: 9px;
  height: 13px;
  margin-top: 8px;
  border-radius: 50% 50% 45% 45%;
  background: #fbbf24;
  box-shadow: 0 0 14px 4px rgba(251, 191, 36, 0.72);
  animation: twinkle 1.8s var(--light-delay) ease-in-out infinite alternate;
}

.christmas-lights span:nth-child(3n) {
  background: #34d399;
  box-shadow: 0 0 14px 4px rgba(52, 211, 153, 0.7);
}

.christmas-lights span:nth-child(3n + 1) {
  background: #f87171;
  box-shadow: 0 0 14px 4px rgba(248, 113, 113, 0.68);
}

.snowfall {
  position: absolute;
  z-index: 7;
  inset: 0;
  pointer-events: none;
  overflow: hidden;
}

.snowflake {
  position: absolute;
  top: -20px;
  left: var(--left);
  width: var(--size);
  height: var(--size);
  border-radius: 9999px;
  opacity: var(--snow-opacity);
  background: rgba(255, 255, 255, 0.95);
  box-shadow: 0 0 8px rgba(255, 255, 255, 0.75);
  animation: snowfall var(--duration) var(--delay) linear infinite;
}

.festive-sky {
  position: absolute;
  z-index: 6;
  top: 11%;
  left: 2%;
  width: 82%;
  max-width: 760px;
  opacity: 0.96;
  filter: drop-shadow(0 16px 18px rgba(15, 23, 42, 0.32));
  animation: sky-enter 1.1s ease-out both;
}

.sleigh-flight {
  width: 100%;
  height: auto;
  animation: sleigh-bob 3.2s ease-in-out infinite;
}

.reindeer {
  transform-origin: center;
  animation: reindeer-gallop 0.48s ease-in-out infinite alternate;
}

.reindeer-two {
  animation-delay: -0.12s;
}

.reindeer-three {
  animation-delay: -0.24s;
}

.santa {
  transform-origin: 500px 200px;
  animation: santa-wave 2.4s ease-in-out infinite;
}

@keyframes snowfall {
  0% {
    transform: translate3d(0, -3vh, 0) rotate(0deg);
  }
  100% {
    transform: translate3d(var(--drift), 105vh, 0) rotate(360deg);
  }
}

@keyframes twinkle {
  from { opacity: 0.38; transform: scale(0.82); }
  to { opacity: 1; transform: scale(1.08); }
}

@keyframes sky-enter {
  from { opacity: 0; transform: translateX(-18%) translateY(-12px); }
  to { opacity: 0.96; transform: translateX(0) translateY(0); }
}

@keyframes sleigh-bob {
  0%, 100% { transform: translateY(0) rotate(-0.4deg); }
  50% { transform: translateY(-7px) rotate(0.4deg); }
}

@keyframes reindeer-gallop {
  from { transform: translateY(0) rotate(-1deg); }
  to { transform: translateY(-4px) rotate(1deg); }
}

@keyframes santa-wave {
  0%, 100% { transform: rotate(0deg); }
  50% { transform: rotate(1.5deg); }
}

@media (prefers-reduced-motion: reduce) {
  .snowflake,
  .christmas-lights span,
  .sleigh-flight,
  .reindeer,
  .santa {
    animation: none;
  }

  .festive-sky {
    animation: none;
  }
}
</style>

