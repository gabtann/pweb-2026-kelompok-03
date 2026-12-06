import { ref, onMounted, onUnmounted } from 'vue';

export function useScrollReveal(threshold = 0.12) {
  const targetRef = ref(null);
  const isRevealed = ref(false);
  let observer = null;

  onMounted(() => {
    const el = targetRef.value;
    if (!el) return;

    if (typeof IntersectionObserver === 'undefined') {
      isRevealed.value = true;
      return;
    }

    observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting) {
            isRevealed.value = true;
            observer.unobserve(entry.target);
          }
        }
      },
      { threshold, rootMargin: '0px 0px -40px 0px' }
    );

    observer.observe(el);
  });

  onUnmounted(() => {
    if (observer) observer.disconnect();
  });

  return { targetRef, isRevealed };
}
