import { writable } from 'svelte/store';

function createEventBus() {
  const { subscribe, set } = writable(null);

  return {
    subscribe,
    emit: (event) => set(event),
    clear: () => set(null)
  };
}

export const eventBus = createEventBus();