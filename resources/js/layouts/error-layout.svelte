<script lang="ts">
  import type { Snippet } from 'svelte';
  import { page } from '@inertiajs/svelte';
  import AppBrand from '@/components/app-brand.svelte';
  import LanguageSwitcher from '@/components/language-switcher.svelte';
  import ThemeToggler from '@/components/theme-toggler.svelte';
  import { t } from '@/lib/i18n';

  let { children }: { children?: Snippet } = $props();

  const year = new Date().getFullYear();
  const status = $derived(Number(page.props.status) || 0);
  const statusName = $derived(String(page.props.statusName ?? ''));
</script>

<!-- Viewport-filling shell: header and footer keep their natural height, main grows. -->
<div class="error-shell">
  <header class="error-header">
    <AppBrand href="/" height={28} />
    <div class="d-flex align-items-center gap-2">
      <LanguageSwitcher />
      <ThemeToggler />
    </div>
  </header>

  <main id="main-content" class="error-main">
    {@render children?.()}
  </main>

  <footer class="error-footer">
    <span>{t('footer.copyright', { year })}</span>
    {#if status}
      <span>HTTP {status}{statusName ? ` · ${statusName}` : ''}</span>
    {/if}
  </footer>
</div>

<style>
  .error-shell {
    --error-accent: #15803d;
    --error-accent-soft: rgb(21 128 61 / 0.14);

    display: flex;
    flex-direction: column;
    min-height: 100vh;
    min-height: 100dvh;
    background: var(--bs-body-bg);
    color: var(--bs-body-color);
    transition:
      background-color 0.2s ease,
      color 0.2s ease;
  }

  :global([data-bs-theme='dark']) .error-shell {
    --error-accent: #4ade80;
    --error-accent-soft: rgb(74 222 128 / 0.16);
  }

  .error-header,
  .error-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem 1rem;
    padding: 1rem clamp(1rem, 4vw, 2.5rem);
  }

  .error-footer {
    color: var(--bs-secondary-color);
    font-size: 0.875rem;
  }

  .error-main {
    position: relative;
    display: flex;
    flex: 1 1 auto;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 1.5rem 1rem;
  }
</style>
