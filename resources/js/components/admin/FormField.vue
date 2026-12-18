<script setup lang="ts">
/** Etiqueta + campo + error, con el estilo de los formularios del panel. */
defineProps<{ label: string; error?: string; help?: string; optional?: boolean }>();
</script>

<template>
    <div class="admin-form-group" :class="{ 'has-field-error': error }">
        <label class="admin-form-label">
            <span class="field-label">{{ label }} <small v-if="optional">(opcional)</small></span>
            <slot />
        </label>
        <p v-if="help" class="admin-form-help">{{ help }}</p>
        <p v-if="error" class="admin-form-error" role="alert">{{ error }}</p>
    </div>
</template>

<style scoped>
.admin-form-group > label {
    display: block;
    width: 100%;
    margin: 0;
}

.field-label {
    display: block;
    margin-bottom: 7px;
}

.field-label small {
    color: var(--sc-page-text-secondary);
    font-weight: 400;
}

.has-field-error :deep(.admin-form-input) {
    border-color: #e83e4d;
}
</style>
