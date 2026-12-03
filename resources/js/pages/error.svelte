<script lang="ts">
  import type { Component } from 'svelte';
  import { onMount } from 'svelte';
  import ArrowLeft from '@lucide/svelte/icons/arrow-left';
  import CircleAlert from '@lucide/svelte/icons/circle-alert';
  import Compass from '@lucide/svelte/icons/compass';
  import Construction from '@lucide/svelte/icons/construction';
  import Gauge from '@lucide/svelte/icons/gauge';
  import Hourglass from '@lucide/svelte/icons/hourglass';
  import House from '@lucide/svelte/icons/house';
  import LogIn from '@lucide/svelte/icons/log-in';
  import RotateCw from '@lucide/svelte/icons/rotate-cw';
  import RouteOff from '@lucide/svelte/icons/route-off';
  import ServerCrash from '@lucide/svelte/icons/server-crash';
  import ShieldBan from '@lucide/svelte/icons/shield-ban';
  import TimerOff from '@lucide/svelte/icons/timer-off';
  import Unplug from '@lucide/svelte/icons/unplug';
  import UserRound from '@lucide/svelte/icons/user-round';
  import AppHead from '@/components/app-head.svelte';
  import Link from '@/components/link.svelte';
  import { home, login } from '@/wayfinder/routes';

  type ErrorAction = { type: 'home' | 'back' | 'login' | 'retry'; label: string };

  let {
    status,
    icon,
    title,
    text,
    caption = null,
    primary,
    secondary = null,
    retryAfter = null,
    retryInLabel = '',
  }: {
    status: number;
    icon: string;
    title: string;
    text: string;
    caption?: string | null;
    primary: ErrorAction;
    secondary?: ErrorAction | null;
    retryAfter?: number | null;
    /** Localised template with a literal `:seconds` placeholder. */
    retryInLabel?: string;
  } = $props();

  const icons: Record<string, Component> = {
    'circle-alert': CircleAlert,
    compass: Compass,
    construction: Construction,
    gauge: Gauge,
    hourglass: Hourglass,
    'route-off': RouteOff,
    'server-crash': ServerCrash,
    'shield-ban': ShieldBan,
    'timer-off': TimerOff,
    unplug: Unplug,
    'user-round': UserRound,
  };

  const actionIcons: Record<ErrorAction['type'], Component> = {
    home: House,
    back: ArrowLeft,
    login: LogIn,
    retry: RotateCw,
  };

  /** Small visual variation per error family; the layout and tokens stay shared. */
  const tone = $derived(
    status === 404 || status === 405
      ? 'lost'
      : status === 401 || status === 403
        ? 'access'
        : status === 419 || status === 429 || status === 504
          ? 'time'
          : 'server',
  );

  const Icon = $derived(icons[icon] ?? Compass);
  const actions = $derived([primary, secondary].filter((a) => a !== null));

  // svelte-ignore state_referenced_locally
  let remaining = $state(retryAfter ?? 0);
  const waiting = $derived(remaining > 0);

  onMount(() => {
    if (remaining <= 0) {
      return;
    }

    const timer = setInterval(() => {
      remaining -= 1;

      if (remaining <= 0) {
        clearInterval(timer);
      }
    }, 1000);

    return () => clearInterval(timer);
  });

  /** `history.back()` only when the visitor came from this site; otherwise the homepage is the safe fallback. */
  function canGoBack(): boolean {
    try {
      return (
        window.history.length > 1 &&
        document.referrer !== '' &&
        new URL(document.referrer).origin === window.location.origin
      );
    } catch {
      return false;
    }
  }

  function goBack(): void {
    if (canGoBack()) {
      window.history.back();
    } else {
      window.location.assign(home().url);
    }
  }

  function reload(): void {
    window.location.reload();
  }
</script>

<AppHead title={`${status} ${title}`} />

<section class="error-page" data-tone={tone} aria-labelledby="error-title">
  <svg class="error-decor" viewBox="0 0 800 800" aria-hidden="true" focusable="false">
    <circle class="ring ring-1" cx="400" cy="400" r="150" />
    <circle class="ring ring-2" cx="400" cy="400" r="260" />
    <circle class="ring ring-3" cx="400" cy="400" r="370" />
    <circle class="dot dot-1" cx="150" cy="200" r="6" />
    <circle class="dot dot-2" cx="660" cy="150" r="4" />
    <circle class="dot dot-3" cx="700" cy="560" r="7" />
    <circle class="dot dot-4" cx="110" cy="620" r="4" />
    <path class="line" d="M40 740h120M640 60h120" />
  </svg>

  <div class="error-content">
    <div class="error-code">
      <span class="error-status" role="img" aria-label={`HTTP ${status}`}>{status}</span>
      <span class="error-badge" aria-hidden="true"><Icon size={28} strokeWidth={2} /></span>
    </div>

    <h1 id="error-title" class="error-title">{title}</h1>
    <p class="error-text">{text}</p>

    <div class="error-actions">
      {#each actions as action, index (action.type)}
        {@const ActionIcon = actionIcons[action.type]}
        {@const variant = index === 0 ? 'btn-primary' : 'btn-outline-secondary'}
        {#if action.type === 'home' || action.type === 'login'}
          <Link
            href={action.type === 'home' ? home().url : login().url}
            class={`btn ${variant} error-btn`}
          >
            <ActionIcon size={18} aria-hidden="true" />{action.label}
          </Link>
        {:else}
          <button
            type="button"
            class={`btn ${variant} error-btn`}
            disabled={action.type === 'retry' && waiting}
            onclick={action.type === 'back' ? goBack : reload}
          >
            <ActionIcon size={18} aria-hidden="true" />
            {action.type === 'retry' && waiting
              ? retryInLabel.replace(':seconds', String(remaining))
              : action.label}
          </button>
        {/if}
      {/each}
    </div>

    {#if caption}
      <p class="error-caption">{caption}</p>
    {/if}
  </div>
</section>

<style>
  .error-page {
    display: contents;
  }

  /* Decoration only: sits behind the content, never receives pointer events. */
  .error-decor {
    position: absolute;
    top: 50%;
    left: 50%;
    width: min(150vmin, 62rem);
    aspect-ratio: 1;
    transform: translate(-50%, -50%);
    pointer-events: none;
    fill: none;
    stroke: var(--error-accent);
    stroke-width: 1.5;
  }

  .ring {
    opacity: 0.22;
  }

  .ring-2 {
    opacity: 0.14;
  }

  .ring-3 {
    opacity: 0.08;
  }

  [data-tone='lost'] .ring-2,
  [data-tone='time'] .ring-3 {
    stroke-dasharray: 3 10;
    stroke-linecap: round;
  }

  [data-tone='access'] .ring-1 {
    stroke-dasharray: 14 8;
  }

  [data-tone='server'] .ring-2 {
    stroke-dasharray: 1 7;
    stroke-linecap: round;
  }

  .dot {
    fill: var(--error-accent);
    stroke: none;
    opacity: 0.45;
  }

  .line {
    opacity: 0.25;
    stroke-linecap: round;
  }

  .error-content {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
    max-width: 40rem;
    text-align: center;
  }

  .error-code {
    position: relative;
    display: inline-block;
    margin-bottom: 0.5rem;
  }

  .error-status {
    display: block;
    color: var(--error-accent);
    font-size: clamp(6rem, 26vw, 12rem);
    font-weight: 800;
    letter-spacing: -0.05em;
    line-height: 0.9;
  }

  .error-badge {
    position: absolute;
    top: -0.25rem;
    right: clamp(-3.25rem, -7vw, -1.5rem);
    display: grid;
    place-items: center;
    width: clamp(2.75rem, 9vw, 4rem);
    aspect-ratio: 1;
    border: 2px solid var(--error-accent);
    border-radius: 50%;
    background: var(--bs-body-bg);
    color: var(--error-accent);
    box-shadow: 0 0 0 6px var(--error-accent-soft);
  }

  [data-tone='access'] .error-badge,
  [data-tone='server'] .error-badge {
    border-radius: 1rem;
  }

  .error-title {
    margin: 0.75rem 0 0.75rem;
    font-size: clamp(1.5rem, 5vw, 2.5rem);
    font-weight: 700;
    line-height: 1.15;
    text-wrap: balance;
  }

  .error-text {
    max-width: 34rem;
    margin: 0 0 1.75rem;
    color: var(--bs-secondary-color);
    font-size: clamp(1rem, 2.4vw, 1.125rem);
    line-height: 1.6;
    text-wrap: pretty;
  }

  .error-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.75rem;
  }

  .error-actions :global(.error-btn) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 2.75rem;
    padding-inline: 1.25rem;
    transition:
      transform 0.15s ease,
      background-color 0.15s ease,
      border-color 0.15s ease;
  }

  .error-actions :global(.error-btn:hover:not(:disabled)) {
    transform: translateY(-1px);
  }

  .error-caption {
    margin: 1.5rem 0 0;
    color: var(--bs-secondary-color);
    font-size: 0.9375rem;
    font-style: italic;
  }

  @media (max-width: 480px) {
    .error-actions {
      flex-direction: column;
      width: 100%;
      max-width: 20rem;
    }
  }

  @media (prefers-reduced-motion: no-preference) {
    .error-content {
      animation: error-rise 0.5s ease-out both;
    }

    .dot {
      animation: error-float 6s ease-in-out infinite;
    }

    .dot-2 {
      animation-delay: -2s;
    }

    .dot-3 {
      animation-delay: -4s;
    }

    @keyframes error-rise {
      from {
        opacity: 0;
        transform: translateY(0.75rem);
      }
    }

    @keyframes error-float {
      50% {
        transform: translateY(-8px);
      }
    }
  }
</style>
