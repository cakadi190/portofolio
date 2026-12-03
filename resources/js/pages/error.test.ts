import { page } from '@inertiajs/svelte';
import { fireEvent, render, screen } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import { describe, expect, it, vi } from 'vitest';
import ErrorLayout from '@/layouts/error-layout.svelte';
import ErrorPage from '@/pages/error.svelte';
import { hrefOf } from '@/tests/helpers';

const props = (overrides = {}) => ({
  status: 404,
  statusName: 'Not Found',
  icon: 'compass',
  title: 'HIHU!!!! Halaman Gak Ketemu!',
  text: 'Kayaknya kamu salah jalan, deh.',
  caption: 'Wis, daripada kesasar tambah adoh.',
  primary: { type: 'home', label: 'Balik ke Beranda' },
  secondary: null,
  retryAfter: null,
  retryInLabel: 'Coba lagi dalam :seconds detik',
  ...overrides,
});

describe('error page', () => {
  it('shows status, headline, text, caption and a homepage action', () => {
    render(ErrorPage, props() as never);

    expect(screen.getByLabelText('HTTP 404')).toBeTruthy();
    expect(
      screen.getByRole('heading', { level: 1, name: /Halaman Gak Ketemu/ }),
    ).toBeTruthy();
    expect(screen.getByText('Wis, daripada kesasar tambah adoh.')).toBeTruthy();
    expect(hrefOf(screen.getByText('Balik ke Beranda').closest('a')!)).toMatch(
      /^\/(id)?\/?$/,
    );
  });

  it('keeps decorative art hidden from assistive tech', () => {
    const { container } = render(ErrorPage, props() as never);

    expect(
      container.querySelector('svg.error-decor')?.getAttribute('aria-hidden'),
    ).toBe('true');
  });

  it('disables retry during the Retry-After countdown', () => {
    render(
      ErrorPage,
      props({
        status: 429,
        primary: { type: 'retry', label: 'Coba Lagi' },
        retryAfter: 30,
      }) as never,
    );

    const button = screen.getByRole('button', {
      name: /Coba lagi dalam 30 detik/,
    }) as HTMLButtonElement;

    expect(button.disabled).toBe(true);
  });

  it('falls back to the homepage when there is no same-site history to go back to', async () => {
    const assign = vi.fn();
    vi.stubGlobal('location', { assign, origin: window.location.origin });

    render(
      ErrorPage,
      props({ primary: { type: 'back', label: 'Kembali' } }) as never,
    );
    await fireEvent.click(screen.getByRole('button', { name: /Kembali/ }));

    expect(assign).toHaveBeenCalled();
    vi.unstubAllGlobals();
  });
});

describe('error layout', () => {
  it('is a minimal shell: brand, switchers, status footer and no site navigation', () => {
    page.props = {
      ...page.props,
      status: 503,
      statusName: 'Service Unavailable',
    };

    const { container } = render(ErrorLayout, {
      children: createRawSnippet(() => ({ render: () => '<p>Isi</p>' })),
    } as never);

    expect(screen.getByText('Isi')).toBeTruthy();
    expect(container.querySelector('nav.navbar')).toBeNull();
    expect(container.querySelector('footer.site-footer')).toBeNull();
    expect(screen.getAllByLabelText(/Ubah ke mode/).length).toBeGreaterThan(0);
    expect(screen.getByText(/HTTP 503 · Service Unavailable/)).toBeTruthy();
    expect(screen.getByText(/Hak cipta © \d{4}/)).toBeTruthy();
  });
});
