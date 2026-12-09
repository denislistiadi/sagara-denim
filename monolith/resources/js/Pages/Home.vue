<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { mdiCheckCircleOutline } from '@mdi/js';

interface StackItem {
    name: string;
    description: string;
}

const stack: StackItem[] = [
    {
        name: 'Laravel 12',
        description: 'PHP 8.2+, MySQL, session & cache berbasis database.',
    },
    {
        name: 'Inertia.js v2',
        description: 'Routing halaman tanpa endpoint JSON terpisah.',
    },
    {
        name: 'Vue 3 + TypeScript',
        description: 'Strict mode, alias @, dan pipeline Vite.',
    },
    {
        name: 'Tailwind CSS v4',
        description: 'Pelengkap styling; CSS sumber tetap menjadi acuan.',
    },
];

const year: number = new Date().getFullYear();
</script>

<template>
    <Head title="Beranda" />

    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8">
        <section
            class="w-full max-w-2xl overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xl shadow-stone-200/60"
        >
            <header class="bg-[#FF5B00] px-7 py-9 text-white sm:px-10 sm:py-10">
                <div class="flex items-center gap-4">
                    <span
                        class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25"
                    >
                        <img src="/favicon.svg" alt="Sagara Denim" class="size-9">
                    </span>

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.3em] text-white/75">
                            Sagara Denim
                        </p>
                        <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">
                            Fondasi monolith siap
                        </h1>
                    </div>
                </div>

                <p class="mt-6 max-w-xl text-sm leading-relaxed text-white/85">
                    Pipeline Laravel + Inertia.js + Vue 3 (TypeScript) + Vite berjalan.
                    Halaman ini adalah placeholder sementara sebelum dashboard dan modul
                    operasional dipindahkan dari source.
                </p>
            </header>

            <div class="px-7 py-8 sm:px-10">
                <ul class="grid gap-3 sm:grid-cols-2">
                    <li
                        v-for="item in stack"
                        :key="item.name"
                        class="rounded-2xl border border-stone-200 bg-stone-50 p-4"
                    >
                        <div class="flex items-start gap-3">
                            <svg
                                class="mt-0.5 size-5 shrink-0 text-[#FF5B00]"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path :d="mdiCheckCircleOutline" fill="currentColor" />
                            </svg>

                            <div>
                                <p class="text-sm font-bold text-stone-900">{{ item.name }}</p>
                                <p class="mt-1 text-xs leading-relaxed text-stone-500">
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>
                    </li>
                </ul>

                <p class="mt-8 text-center text-xs text-stone-400">
                    Placeholder Tahap 1 · {{ year }} · Zona waktu Asia/Jakarta
                </p>
            </div>
        </section>
    </main>
</template>
