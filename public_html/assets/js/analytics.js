'use strict';
(() => {
  const id = document.body.dataset.analyticsId || '';
  // Never load a tag for a placeholder or an invalid ID.
  if (!/^G-[A-Z0-9]+$/.test(id)) return;
  const banner = document.getElementById('analytics-consent');
  const settings = document.querySelector('[data-analytics-settings]');
  const accept = banner?.querySelector('[data-analytics-choice="granted"]');
  const reject = banner?.querySelector('[data-analytics-choice="denied"]');
  if (!banner || !settings || !accept || !reject) return;

  const key = 'ejari_analytics_consent_v1';
  const ttl = 180 * 24 * 60 * 60 * 1000;
  const disabled = 'ga-disable-' + id;
  // Do not send personal or transaction data from forms, payment/status pages,
  // arbitrary query strings or fragments. Only marketing/info routes qualify.
  const production = location.protocol === 'https:' &&
    (location.hostname === 'dubaiejariservices.com' || location.hostname === 'www.dubaiejariservices.com');
  const path = document.body.dataset.analyticsPath || '';
  const eligible = production && document.body.dataset.analyticsEligible === 'true' &&
    !document.querySelector('form') && path.startsWith('/') && !path.includes('?') && !path.includes('#') &&
    !location.search && !location.hash;
  const consent = value => ({
    analytics_storage: value,
    ad_storage: 'denied',
    ad_user_data: 'denied',
    ad_personalization: 'denied'
  });
  let started = false;
  let openedBySettings = false;
  let expiryTimer;
  window[disabled] = true;

  function choice() {
    try {
      const value = JSON.parse(localStorage.getItem(key) || 'null');
      if (value && ['granted', 'denied'].includes(value.value) &&
          Number.isFinite(value.expires) && value.expires > Date.now()) return value;
    } catch {}
    return null;
  }

  function save(value) {
    try {
      localStorage.setItem(key, JSON.stringify({value, expires: Date.now() + ttl}));
      return choice()?.value === value;
    } catch { return false; }
  }

  function clearCookies() {
    if (!production) return;
    // This implementation sets host-only cookies at /. Also remove a matching
    // site-domain cookie if previously created by this GA4 property.
    const names = ['_ga', '_ga_' + id.slice(2)];
    for (const name of names) {
      document.cookie = name + '=; Max-Age=0; Path=/; Secure; SameSite=Lax';
      if (location.hostname === 'dubaiejariservices.com' || location.hostname === 'www.dubaiejariservices.com') {
        document.cookie = name + '=; Max-Age=0; Path=/; Domain=dubaiejariservices.com; Secure; SameSite=Lax';
      }
    }
  }

  function referrerOrigin() {
    try {
      const url = new URL(document.referrer);
      return ['https:', 'http:'].includes(url.protocol) ? url.origin + '/' : '';
    } catch { return ''; }
  }

  function start() {
    if (started || !eligible || choice()?.value !== 'granted') return;
    started = true;
    window[disabled] = false;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', consent('denied'));
    window.gtag('consent', 'update', consent('granted'));
    window.gtag('js', new Date());
    const page = {
      page_location: location.origin + path,
      page_referrer: referrerOrigin()
    };
    window.gtag('config', id, {
      ...page, send_page_view: false,
      allow_google_signals: false,
      allow_ad_personalization_signals: false,
      cookie_domain: 'none', cookie_expires: 15552000, cookie_update: false,
      cookie_flags: 'SameSite=Lax;Secure'
    });
    window.gtag('event', 'page_view', {...page, send_to: id});
    const tag = document.createElement('script');
    tag.async = true;
    tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.append(tag);
  }

  function stop() {
    window[disabled] = true;
    clearCookies();
    if (started) {
      // Disable measurement before updating consent; reload to remove the tag.
      window.gtag?.('consent', 'update', consent('denied'));
      location.reload();
    }
  }

  function show(focus = false) {
    banner.hidden = false;
    settings.setAttribute('aria-expanded', 'true');
    if (focus) reject.focus();
  }
  function hide() {
    banner.hidden = true;
    settings.setAttribute('aria-expanded', 'false');
    if (openedBySettings) settings.focus();
    openedBySettings = false;
  }
  function scheduleExpiry(value) {
    clearTimeout(expiryTimer);
    if (!value) return;
    // setTimeout has a maximum delay of about 24 days.
    expiryTimer = setTimeout(sync, Math.min(Math.max(0, value.expires - Date.now()), 2147483647));
  }
  function sync() {
    const value = choice();
    scheduleExpiry(value);
    if (value?.value === 'granted') { hide(); start(); }
    else {
      stop();
      if (value?.value === 'denied') hide(); else show();
    }
  }
  function choose(value) {
    if (!save(value)) {
      // Fail closed if storage is blocked; no analytics on this page.
      stop();
      hide();
      return;
    }
    sync();
  }

  settings.hidden = false;
  settings.addEventListener('click', () => {
    openedBySettings = true;
    show(true);
  });
  accept.addEventListener('click', () => choose('granted'));
  reject.addEventListener('click', () => choose('denied'));
  window.addEventListener('storage', event => {
    if (event.key === key || event.key === null) sync();
  });
  // A background/restored tab rechecks expiry and consent before proceeding.
  window.addEventListener('pageshow', sync);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') sync();
  });
  sync();
})();
