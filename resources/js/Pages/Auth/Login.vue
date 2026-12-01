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

