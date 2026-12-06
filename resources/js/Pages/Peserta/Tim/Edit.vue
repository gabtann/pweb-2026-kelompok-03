<script setup>
import TimForm from './Partials/TimForm.vue';

defineProps({
  event: { type: Object, required: true },
  tim: { type: Object, required: true },
});
</script>

<template>
  <TimForm :event="event" :tim="tim" />
</template>
