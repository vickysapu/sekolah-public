<template>
    <button
        class="inline-flex items-center justify-center rounded-lg border border-transparent bg-red-600 px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-white shadow-md shadow-red-600/30 transition duration-200 ease-out hover:-translate-y-0.5 hover:bg-red-500 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 active:translate-y-0 active:scale-95 active:bg-red-700 disabled:pointer-events-none disabled:opacity-60 motion-reduce:transform-none motion-reduce:transition-none"
    >
        <slot />
    </button>
</template>