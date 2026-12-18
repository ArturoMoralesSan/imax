<script setup lang="ts">
const name = 'IMAX Durango';
</script>

<template>
    <div class="imax-logo">
        <img src="/img/imax-logo1.png" :alt="name" class="imax-logo-full" />

        <!-- Barra colapsada -->
        <img src="/img/imax-mark.svg" :alt="name" :title="name" class="imax-logo-mark" />
    </div>
</template>

<style scoped>
.imax-logo {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: center;
}

.imax-logo-full {
    width: 132px;
    height: auto;
}

.imax-logo-mark {
    display: none;
    width: 32px;
    height: 32px;
}

:global([data-collapsible='icon'] .imax-logo-full) {
    display: none;
}

:global([data-collapsible='icon'] .imax-logo-mark) {
    display: block;
}
</style>
