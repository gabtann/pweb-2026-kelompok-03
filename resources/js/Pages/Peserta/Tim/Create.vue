<script setup>
import TimForm from './Partials/TimForm.vue';

defineProps({
  event: { type: Object, required: true },
  preview: { type: Boolean, default: false },
  previewLeader: { type: Object, default: () => ({}) },
});
</script>

<template>
  <TimForm :event="event" :preview="preview" :preview-leader="previewLeader" />
</template>
