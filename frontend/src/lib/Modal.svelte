<script lang="ts">
  import { onMount } from 'svelte';
  import { X } from '@lucide/svelte';
  export let title: string;
  export let closeLabel = '닫기';
  export let onclose: () => void;
  export let wide = false;
  let dialog: HTMLDialogElement;
  onMount(() => { const previous = document.activeElement as HTMLElement; dialog.showModal(); return () => { dialog.close(); previous?.focus(); }; });
  function trapTab(event: KeyboardEvent) {
    if (event.key !== 'Tab') return;
    const controls = [...dialog.querySelectorAll<HTMLElement>('button:not(:disabled), a[href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), summary, [tabindex="0"]')].filter(el => el.getClientRects().length > 0);
    if (!controls.length) { event.preventDefault(); return; }
    const first = controls[0], last = controls[controls.length - 1];
    if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog)) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && (document.activeElement === last || document.activeElement === dialog)) { event.preventDefault(); first.focus(); }
  }
</script>
<dialog onkeydown={trapTab} bind:this={dialog} class:wide aria-label={title} oncancel={(event) => {event.preventDefault(); onclose();}}>
  <header class="dialog-header"><h2>{title}</h2><button class="icon-button" aria-label={closeLabel} onclick={onclose}><X size={22}/></button></header>
  <div class="dialog-body"><slot/></div>
</dialog>
