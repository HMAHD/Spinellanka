const isPopoverOpen = (element) =>
  element.matches(":is(:popover-open, .\\:popover-open)");

const loadPopoverFallback = async () => {
  if (!("popover" in HTMLElement.prototype)) {
    await import("@oddbird/popover-polyfill");
  }
};

const setupSiteNavigation = () => {
  const header = document.querySelector("[data-site-header]");
  const inner = header?.querySelector(".site-header-inner");
  const menuButton = header?.querySelector(".menu-button");
  const menu = document.querySelector("#site-menu");

  if (
    !(header instanceof HTMLElement) ||
    !(inner instanceof HTMLElement) ||
    !(menu instanceof HTMLElement)
  ) {
    return;
  }

  let lastCollapsedWidth = 0;

  const syncLayout = (force = false) => {
    const currentlyWide = header.classList.contains("is-wide");
    const headerWidth = header.clientWidth;

    if (!force && !currentlyWide && headerWidth <= lastCollapsedWidth) {
      return;
    }

    const wasMenuOpen = !currentlyWide && isPopoverOpen(menu);
    if (wasMenuOpen) {
      menu.hidePopover();
    }

    header.classList.add("is-measuring");
    header.classList.add("is-wide");
    menu.removeAttribute("popover");

    const brand = inner.querySelector(".brand");
    const actions = inner.querySelector(".header-actions");
    const actionsWidth =
      actions instanceof HTMLElement
        ? actions.getBoundingClientRect().width + 16
        : 0;
    const availableForMenu =
      brand instanceof HTMLElement
        ? inner.clientWidth -
          brand.getBoundingClientRect().width -
          actionsWidth -
          24
        : inner.clientWidth;
    const fitsInline =
      inner.scrollWidth <= inner.clientWidth &&
      menu.scrollWidth <= availableForMenu;

    if (fitsInline) {
      lastCollapsedWidth = 0;
      if (menuButton instanceof HTMLButtonElement) {
        menuButton.setAttribute("aria-expanded", "false");
      }
    } else {
      header.classList.remove("is-wide");
      lastCollapsedWidth = headerWidth;
      menu.setAttribute("popover", "auto");

      if (wasMenuOpen) {
        menu.showPopover();
      }
    }

    requestAnimationFrame(() => {
      header.classList.remove("is-measuring");
      const bottom = Math.round(header.getBoundingClientRect().bottom + 8);
      document.documentElement.style.setProperty(
        "--mobile-menu-top",
        `${bottom}px`,
      );
    });
  };

  menu.addEventListener("toggle", (event) => {
    if (menuButton instanceof HTMLButtonElement) {
      const open = event.newState === "open";
      menuButton.setAttribute(
        "aria-expanded",
        open && !header.classList.contains("is-wide") ? "true" : "false",
      );
    }
  });

  menu.addEventListener("click", (event) => {
    const anchor =
      event.target instanceof Element ? event.target.closest("a") : null;
    if (!anchor) {
      return;
    }
    if (!header.classList.contains("is-wide") && isPopoverOpen(menu)) {
      menu.hidePopover();
    }
  });

  if ("ResizeObserver" in window) {
    const observer = new ResizeObserver(() => syncLayout(false));
    observer.observe(header);
    observer.observe(menu);
  } else {
    window.addEventListener("resize", () => syncLayout(true), {
      passive: true,
    });
  }

  syncLayout(true);
};

const setupColomboClock = () => {
  const clock = document.querySelector("[data-colombo-clock]");
  if (!(clock instanceof HTMLTimeElement)) return;
  const format = new Intl.DateTimeFormat("en-GB", {
    timeZone: "Asia/Colombo",
    hour: "2-digit",
    minute: "2-digit",
    hourCycle: "h23",
  });
  const update = () => {
    const now = new Date();
    clock.textContent = `${format.format(now)} · UTC+05:30`;
    clock.dateTime = now.toISOString();
  };
  update();
  window.setInterval(update, 60_000);
};

const revealSections = () => {
  if (
    !("IntersectionObserver" in window) ||
    window.matchMedia("(prefers-reduced-motion: reduce)").matches
  ) {
    return;
  }

  const elements = document.querySelectorAll("[data-reveal]");

  if (elements.length === 0) {
    return;
  }

  document.documentElement.classList.add("reveal-ready");

  const revealInOrAboveViewport = () => {
    const cutoff = window.innerHeight + 80;
    elements.forEach((element) => {
      if (element.classList.contains("is-visible")) {
        return;
      }
      if (element.getBoundingClientRect().top <= cutoff) {
        element.classList.add("is-visible");
      }
    });
  };

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) {
          return;
        }

        entry.target.classList.add("is-visible");
        observer.unobserve(entry.target);
      });
    },
    { rootMargin: "0px 0px 80px 0px", threshold: 0.01 },
  );

  elements.forEach((element) => observer.observe(element));
  revealInOrAboveViewport();
  window.addEventListener("scroll", revealInOrAboveViewport, { passive: true });
  window.addEventListener("hashchange", () =>
    requestAnimationFrame(revealInOrAboveViewport),
  );
};

const setupConsentAwareAnalytics = () => {
  const bar = document.querySelector("#analytics-consent-bar");
  if (!(bar instanceof HTMLElement)) {
    return;
  }

  const storageKey = "spinellanka_analytics_consent";
  const domain = bar.dataset.analyticsDomain || "";
  const scriptSrc = bar.dataset.analyticsSrc || "";

  if (!domain || !scriptSrc) {
    return;
  }

  const loadPlausibleScript = () => {
    if (
      document.querySelector('script[data-spinellanka-analytics="plausible"]')
    ) {
      return;
    }

    const script = document.createElement("script");
    script.async = true;
    script.defer = true;
    script.setAttribute("fetchpriority", "low");
    script.setAttribute("data-domain", domain);
    script.setAttribute("data-spinellanka-analytics", "plausible");
    script.src = scriptSrc;
    document.head.appendChild(script);
  };

  let choice = null;
  try {
    choice = window.localStorage.getItem(storageKey);
  } catch {
    choice = null;
  }

  if (choice === "accepted") {
    loadPlausibleScript();
  } else if (choice !== "declined") {
    bar.hidden = false;
  }

  const manageButtons = document.querySelectorAll("[data-analytics-manage]");
  manageButtons.forEach((btn) => {
    if (btn instanceof HTMLButtonElement) {
      btn.hidden = false;
      btn.addEventListener("click", () => {
        bar.hidden = false;
        const acceptBtn = bar.querySelector("[data-analytics-accept]");
        if (acceptBtn instanceof HTMLButtonElement) {
          acceptBtn.focus();
        }
      });
    }
  });

  const acceptBtn = bar.querySelector("[data-analytics-accept]");
  const declineBtn = bar.querySelector("[data-analytics-decline]");

  if (acceptBtn instanceof HTMLButtonElement) {
    acceptBtn.addEventListener("click", () => {
      try {
        window.localStorage.setItem(storageKey, "accepted");
      } catch {
        // Ignore storage restrictions
      }
      bar.hidden = true;
      loadPlausibleScript();
    });
  }

  if (declineBtn instanceof HTMLButtonElement) {
    declineBtn.addEventListener("click", () => {
      try {
        window.localStorage.setItem(storageKey, "declined");
      } catch {
        // Ignore storage restrictions
      }
      bar.hidden = true;
    });
  }
};

const setupHomeLauncher = () => {
  const switcher = document.querySelector("[data-hero-switcher]");
  const launcherForm = document.querySelector("#home-launcher-form");
  const launcherPrompt = document.querySelector("#launcher-prompt");
  const fieldsHost = document.querySelector("#launcher-fields");
  const titleEl = document.querySelector("#launcher-service-title");
  const heroImg = document.querySelector("#home-hero-img");
  const heroCaption = document.querySelector("#home-hero-caption");
  const liveEl = document.querySelector("#launcher-live");

  if (
    !(switcher instanceof HTMLElement) ||
    !(launcherForm instanceof HTMLFormElement) ||
    !(fieldsHost instanceof HTMLElement)
  ) {
    return;
  }

  let config = {};
  try {
    config = JSON.parse(switcher.dataset.launcherConfig || "{}");
  } catch {
    config = {};
  }

  const createField = ({ id, name, label, type, placeholder, value }) => {
    const wrap = document.createElement("div");
    wrap.className = "launcher-field";

    const labelEl = document.createElement("label");
    labelEl.setAttribute("for", id);
    labelEl.textContent = label;

    const input = document.createElement("input");
    input.id = id;
    input.name = name;
    input.type = type;
    if (placeholder) {
      input.placeholder = placeholder;
    }
    if (value) {
      input.value = value;
    }

    wrap.append(labelEl, input);
    return wrap;
  };

  const createAirportSelect = (id, name, label) => {
    const wrap = document.createElement("div");
    wrap.className = "launcher-field";

    const labelEl = document.createElement("label");
    labelEl.setAttribute("for", id);
    labelEl.textContent = label;

    const select = document.createElement("select");
    select.id = id;
    select.name = name;

    const options = [
      { value: "CMB", text: "CMB — Bandaranaike Intl" },
      { value: "HRI", text: "HRI — Mattala Rajapaksa" },
      { value: "JAF", text: "JAF — Jaffna Intl" },
    ];
    options.forEach((opt) => {
      const option = document.createElement("option");
      option.value = opt.value;
      option.textContent = opt.text;
      select.appendChild(option);
    });

    wrap.append(labelEl, select);
    return wrap;
  };

  const renderServiceFields = (serviceKey) => {
    const meta = config[serviceKey];
    if (!meta) {
      return;
    }

    launcherForm.action = meta.action || launcherForm.action;
    if (titleEl) {
      titleEl.textContent = meta.title || serviceKey;
    }

    if (heroImg instanceof HTMLImageElement && meta.image) {
      const pictureEl = heroImg.closest("picture");
      if (pictureEl) {
        pictureEl.querySelectorAll("source").forEach((s) => s.remove());
      }
      heroImg.src = meta.image;
      heroImg.alt = meta.alt || heroImg.alt;
    }
    if (heroCaption instanceof HTMLElement && meta.caption) {
      const textSpan = heroCaption.querySelector("span:last-child");
      if (textSpan) {
        textSpan.textContent = meta.caption;
      }
    }

    fieldsHost.innerHTML = "";

    if (serviceKey === "ride") {
      fieldsHost.append(
        createField({
          id: "launch-ride-origin",
          name: "origin",
          label: "Pickup location",
          type: "text",
          placeholder: "e.g. Colombo Fort",
        }),
        createField({
          id: "launch-ride-destination",
          name: "destination",
          label: "Destination",
          type: "text",
          placeholder: "e.g. Galle Fort",
        }),
        createField({
          id: "launch-ride-date",
          name: "date",
          label: "Travel date",
          type: "date",
        }),
      );
    } else if (serviceKey === "rent") {
      fieldsHost.append(
        createField({
          id: "launch-rent-pickup",
          name: "pickup_date",
          label: "Pickup date",
          type: "date",
        }),
        createField({
          id: "launch-rent-return",
          name: "return_date",
          label: "Return date",
          type: "date",
        }),
        createField({
          id: "launch-rent-hub",
          name: "pickup_location_text",
          label: "Collection hub",
          type: "text",
          value: "Colombo Hub",
        }),
      );
    } else if (serviceKey === "airport_transfer") {
      fieldsHost.append(
        createAirportSelect(
          "launch-at-airport",
          "airport",
          "Departure airport",
        ),
        createField({
          id: "launch-at-origin",
          name: "origin",
          label: "Pickup address",
          type: "text",
          placeholder: "e.g. Galle Fort",
        }),
        createField({
          id: "launch-at-date",
          name: "date",
          label: "Departure date",
          type: "date",
        }),
      );
    } else if (serviceKey === "airport_pickup") {
      fieldsHost.append(
        createAirportSelect("launch-ap-airport", "airport", "Arrival airport"),
        createField({
          id: "launch-ap-dest",
          name: "destination",
          label: "Drop-off destination",
          type: "text",
          placeholder: "e.g. Colombo Central",
        }),
        createField({
          id: "launch-ap-date",
          name: "date",
          label: "Arrival date",
          type: "date",
        }),
      );
    }

    const submit = document.createElement("button");
    submit.type = "submit";
    submit.className = "button";
    submit.textContent = "Check Available Vehicles";
    fieldsHost.appendChild(submit);

    if (launcherPrompt instanceof HTMLElement) {
      launcherPrompt.hidden = true;
    }
    launcherForm.hidden = false;

    if (liveEl) {
      liveEl.textContent = `${meta.title || serviceKey} quick launcher open.`;
    }
  };

  const buttons = switcher.querySelectorAll("[data-hero-service]");
  buttons.forEach((btn) => {
    if (!(btn instanceof HTMLButtonElement)) {
      return;
    }
    btn.addEventListener("click", () => {
      const targetKey = btn.dataset.heroService || "";
      buttons.forEach((other) => {
        other.setAttribute("aria-pressed", other === btn ? "true" : "false");
      });
      renderServiceFields(targetKey);
    });
  });
};

const setupPackageFilters = () => {
  const group = document.querySelector("[data-package-filter-group]");
  const grid = document.querySelector("#home-package-grid");
  const liveCount = document.querySelector("#home-package-count");

  if (!(group instanceof HTMLElement) || !(grid instanceof HTMLElement)) {
    return;
  }

  const buttons = group.querySelectorAll("[data-package-filter]");
  const cards = grid.querySelectorAll("[data-package-card]");

  buttons.forEach((btn) => {
    if (!(btn instanceof HTMLButtonElement)) {
      return;
    }
    btn.addEventListener("click", () => {
      const filterValue = btn.dataset.packageFilter || "all";
      buttons.forEach((other) => {
        other.setAttribute("aria-pressed", other === btn ? "true" : "false");
      });

      let visibleCount = 0;
      cards.forEach((card) => {
        if (!(card instanceof HTMLElement)) {
          return;
        }
        const match =
          filterValue === "all" || card.dataset.serviceFilter === filterValue;
        card.hidden = !match;
        if (match) {
          visibleCount += 1;
        }
      });

      if (liveCount) {
        const total = cards.length;
        const noun = total === 1 ? "package" : "packages";
        liveCount.textContent = `Showing ${visibleCount} of ${total} ${noun}`;
      }
    });
  });
};

const setupPackageDialog = () => {
  const dialog = document.querySelector("#package-details-dialog");
  const closeBtn = document.querySelector("#dialog-close-btn");
  const titleEl = document.querySelector("#dialog-pkg-title");
  const contentEl = document.querySelector("#dialog-pkg-content");
  const fullLink = document.querySelector("#dialog-full-page-link");
  const startLink = document.querySelector("#dialog-start-link");

  const fallback = document.querySelector("#package-details-fallback");
  const fallbackClose = document.querySelector("#fallback-close-btn");
  const fallbackTitle = document.querySelector("#fallback-pkg-title");
  const fallbackContent = document.querySelector("#fallback-pkg-content");
  const fallbackFull = document.querySelector("#fallback-full-page-link");
  const fallbackStart = document.querySelector("#fallback-start-link");

  const supportsModal =
    dialog instanceof HTMLDialogElement &&
    typeof dialog.showModal === "function";

  let fallbackReturnFocusEl = null;

  const populateContent = (targetEl, payload) => {
    targetEl.innerHTML = "";

    if (payload.imageUrl) {
      const img = document.createElement("img");
      img.className = "dialog-hero-img";
      img.src = payload.imageUrl;
      img.alt = payload.imageAlt || payload.title || "";
      targetEl.appendChild(img);
    }

    const badges = document.createElement("div");
    badges.className = "badge-row";

    if (payload.serviceLabel) {
      const bService = document.createElement("span");
      bService.className = "badge badge-service";
      bService.textContent = payload.serviceLabel;
      badges.appendChild(bService);
    }
    if (payload.driverLabel) {
      const bDriver = document.createElement("span");
      bDriver.className = "badge badge-service";
      bDriver.textContent = payload.driverLabel;
      badges.appendChild(bDriver);
    }
    if (payload.promoLabel) {
      const bPromo = document.createElement("span");
      bPromo.className = "badge badge-saving";
      bPromo.textContent = payload.promoLabel;
      badges.appendChild(bPromo);
    }
    if (payload.isDemo) {
      const bDemo = document.createElement("span");
      bDemo.className = "badge badge-demo";
      bDemo.textContent = "Demo";
      badges.appendChild(bDemo);
    }
    targetEl.appendChild(badges);

    if (payload.summary) {
      const p = document.createElement("p");
      p.textContent = payload.summary;
      targetEl.appendChild(p);
    }

    const box = document.createElement("div");
    box.className = "dialog-box";
    const h3 = document.createElement("h3");
    h3.textContent = "Included details & terms";
    box.appendChild(h3);

    const list = document.createElement("ul");
    const items = [
      ...(Array.isArray(payload.facts) ? payload.facts : []),
      ...(Array.isArray(payload.descriptionLines)
        ? payload.descriptionLines
        : []),
    ];
    items.forEach((line) => {
      const clean = String(line || "")
        .replace(/^[#*-]\s*/, "")
        .trim();
      if (!clean) {
        return;
      }
      const li = document.createElement("li");
      li.textContent = clean;
      list.appendChild(li);
    });
    box.appendChild(list);
    targetEl.appendChild(box);

    if (payload.promoExplanation) {
      const promoP = document.createElement("p");
      promoP.className = "price-lkr";
      promoP.textContent = `Promotion note: ${payload.promoExplanation}`;
      targetEl.appendChild(promoP);
    }
  };

  if (dialog instanceof HTMLDialogElement) {
    if (closeBtn instanceof HTMLButtonElement) {
      closeBtn.addEventListener("click", () => {
        dialog.close("close");
      });
    }

    if (!("closedBy" in HTMLDialogElement.prototype)) {
      dialog.addEventListener("click", (event) => {
        const rect = dialog.getBoundingClientRect();
        const inside =
          event.clientX >= rect.left &&
          event.clientX <= rect.right &&
          event.clientY >= rect.top &&
          event.clientY <= rect.bottom;
        if (!inside) {
          dialog.close("dismiss");
        }
      });
    }
  }

  if (
    fallback instanceof HTMLElement &&
    fallbackClose instanceof HTMLButtonElement
  ) {
    fallbackClose.addEventListener("click", () => {
      fallback.hidden = true;
      if (fallbackReturnFocusEl instanceof HTMLElement) {
        fallbackReturnFocusEl.focus();
        fallbackReturnFocusEl = null;
      }
    });
  }

  document.addEventListener("click", (event) => {
    const trigger =
      event.target instanceof Element
        ? event.target.closest("[data-package-details-link]")
        : null;
    if (!(trigger instanceof HTMLElement)) {
      return;
    }

    let payload = null;
    try {
      payload = JSON.parse(trigger.dataset.packagePayload || "null");
    } catch {
      payload = null;
    }

    if (!payload) {
      return;
    }

    event.preventDefault();

    if (
      supportsModal &&
      dialog instanceof HTMLDialogElement &&
      contentEl instanceof HTMLElement
    ) {
      if (titleEl) {
        titleEl.textContent = payload.title || "Package details";
      }
      populateContent(contentEl, payload);
      if (fullLink instanceof HTMLAnchorElement && payload.dealUrl) {
        fullLink.href = payload.dealUrl;
      }
      if (startLink instanceof HTMLAnchorElement && payload.startUrl) {
        startLink.href = payload.startUrl;
      }
      dialog.returnValue = "";
      dialog.showModal();
      return;
    }

    if (
      fallback instanceof HTMLElement &&
      fallbackContent instanceof HTMLElement
    ) {
      fallbackReturnFocusEl = trigger;
      if (fallbackTitle) {
        fallbackTitle.textContent = payload.title || "Package details";
      }
      populateContent(fallbackContent, payload);
      if (fallbackFull instanceof HTMLAnchorElement && payload.dealUrl) {
        fallbackFull.href = payload.dealUrl;
      }
      if (fallbackStart instanceof HTMLAnchorElement && payload.startUrl) {
        fallbackStart.href = payload.startUrl;
      }
      fallback.hidden = false;
      fallback.scrollIntoView({ behavior: "auto", block: "start" });
      if (fallbackTitle instanceof HTMLElement) {
        fallbackTitle.focus();
      }
    }
  });
};

const setupMobileExpandables = () => {
  const containers = document.querySelectorAll("[data-mobile-expandable]");
  containers.forEach((grid) => {
    if (!(grid instanceof HTMLElement)) {
      return;
    }
    const extras = grid.querySelectorAll('[data-mobile-extra="true"]');
    if (extras.length === 0) {
      return;
    }

    const wrap = grid.parentElement?.querySelector("[data-mobile-expand-wrap]");
    const btn = wrap?.querySelector("[data-mobile-expand-btn]");
    const live = grid.parentElement?.querySelector("[data-mobile-expand-live]");

    grid.classList.add("is-mobile-collapsed");
    if (wrap instanceof HTMLElement) {
      wrap.hidden = false;
    }

    if (btn instanceof HTMLButtonElement) {
      btn.setAttribute("aria-expanded", "false");
      btn.addEventListener("click", () => {
        const expanded = grid.classList.contains("is-mobile-collapsed");
        grid.classList.toggle("is-mobile-collapsed", !expanded);
        btn.setAttribute("aria-expanded", expanded ? "true" : "false");
        btn.textContent = expanded
          ? "Show fewer packages"
          : `Show ${extras.length} more ${extras.length === 1 ? "package" : "packages"}`;
        if (live) {
          live.textContent = expanded
            ? `Showing all ${grid.querySelectorAll("[data-package-card]").length} packages.`
            : "Collapsed back to 4 mobile packages.";
        }
      });
    }
  });
};

const setupHoldCountdown = () => {
  const banner = document.querySelector("[data-hold-expires-at]");
  if (!(banner instanceof HTMLElement)) {
    return;
  }

  const expiresIso = banner.dataset.holdExpiresAt || "";
  const expiresMs = Date.parse(expiresIso);
  if (!Number.isFinite(expiresMs)) {
    return;
  }

  const countdownEl = banner.querySelector("[data-hold-countdown]");
  const expiredBanner = document.querySelector("[data-hold-expired-banner]");
  const submitBtn = document.querySelector(
    ".booking-form .submit-btn, .booking-form button[type='submit']",
  );

  const tick = () => {
    const remainingSec = Math.max(
      0,
      Math.floor((expiresMs - Date.now()) / 1000),
    );
    const mins = String(Math.floor(remainingSec / 60)).padStart(2, "0");
    const secs = String(remainingSec % 60).padStart(2, "0");

    if (countdownEl) {
      countdownEl.textContent = `Hold expires in ${mins}:${secs}`;
    }

    if (remainingSec <= 0) {
      banner.hidden = true;
      if (expiredBanner instanceof HTMLElement) {
        expiredBanner.hidden = false;
      }
      if (submitBtn instanceof HTMLButtonElement) {
        submitBtn.disabled = true;
      }
      return false;
    }

    return true;
  };

  if (tick()) {
    const timer = window.setInterval(() => {
      if (!tick()) {
        window.clearInterval(timer);
      }
    }, 1000);
  }
};

const setupPaymentOptionsStrip = () => {
  const strip = document.querySelector("[data-payment-strip]");
  if (!(strip instanceof HTMLElement)) {
    return;
  }

  const toggleBtn = strip.querySelector("[data-payment-toggle]");
  const statusEl = strip.querySelector("[data-payment-status]");
  const motionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
  let isManuallyPaused = false;

  const isReducedMotion = () => motionQuery.matches;

  const syncState = () => {
    const paused = isManuallyPaused || isReducedMotion();
    strip.classList.toggle("is-paused", paused);

    if (!(toggleBtn instanceof HTMLButtonElement)) {
      return;
    }
    if (isReducedMotion()) {
      toggleBtn.hidden = true;
      return;
    }
    toggleBtn.hidden = false;
    toggleBtn.textContent = isManuallyPaused ? "Play" : "Pause";
    toggleBtn.setAttribute(
      "aria-label",
      isManuallyPaused
        ? "Play settlement options animation"
        : "Pause settlement options animation",
    );
  };

  if (toggleBtn instanceof HTMLButtonElement) {
    toggleBtn.addEventListener("click", () => {
      isManuallyPaused = !isManuallyPaused;
      syncState();
      if (statusEl) {
        statusEl.textContent = isManuallyPaused
          ? "Settlement options animation paused."
          : "Settlement options animation resumed.";
      }
    });
  }

  motionQuery.addEventListener?.("change", () => {
    syncState();
  });

  syncState();
};

const setupRideStopBuilder = () => {
  const addBtn = document.getElementById("add-stop-btn");
  const container = document.getElementById("stops-container");
  const noStopsMsg = document.getElementById("no-stops-msg");
  const statusRegion = document.getElementById("reorder-status");

  if (
    !(addBtn instanceof HTMLButtonElement) ||
    !(container instanceof HTMLElement)
  ) {
    return;
  }

  const reindexStops = () => {
    const rows = container.querySelectorAll(".stop-row");
    rows.forEach((r, i) => {
      if (!(r instanceof HTMLElement)) {
        return;
      }
      r.dataset.index = String(i);
      const badge = r.querySelector(".stop-badge");
      if (badge) {
        badge.textContent = String(i + 1);
        badge.setAttribute("aria-label", `Stop ${i + 1}`);
      }
      const locInput = r.querySelector('input[type="text"]');
      if (locInput instanceof HTMLInputElement) {
        locInput.id = `stop_loc_${i}`;
        locInput.name = `stops[${i}][location_text]`;
      }
      const pidInput = r.querySelector('input[name$="[place_id]"]');
      if (pidInput instanceof HTMLInputElement) {
        pidInput.name = `stops[${i}][place_id]`;
      }
      const latInput = r.querySelector('input[name$="[latitude]"]');
      if (latInput instanceof HTMLInputElement) {
        latInput.name = `stops[${i}][latitude]`;
      }
      const lngInput = r.querySelector('input[name$="[longitude]"]');
      if (lngInput instanceof HTMLInputElement) {
        lngInput.name = `stops[${i}][longitude]`;
      }
      const waitSelect = r.querySelector("select");
      if (waitSelect instanceof HTMLSelectElement) {
        waitSelect.id = `stop_wait_${i}`;
        waitSelect.name = `stops[${i}][waiting_minutes]`;
      }
      const upBtn = r.querySelector(".js-move-up");
      if (upBtn instanceof HTMLButtonElement) {
        upBtn.disabled = i === 0;
        upBtn.setAttribute("aria-label", `Move stop ${i + 1} up`);
      }
      const downBtn = r.querySelector(".js-move-down");
      if (downBtn instanceof HTMLButtonElement) {
        downBtn.disabled = i === rows.length - 1;
        downBtn.setAttribute("aria-label", `Move stop ${i + 1} down`);
      }
    });
  };

  addBtn.addEventListener("click", (e) => {
    const currentRows = container.querySelectorAll(".stop-row");
    if (currentRows.length >= 10) {
      return;
    }

    e.preventDefault();
    if (noStopsMsg) {
      noStopsMsg.style.display = "none";
    }

    const newIndex = currentRows.length;
    const row = document.createElement("div");
    row.className = "stop-row";
    row.dataset.index = String(newIndex);
    row.setAttribute("role", "listitem");

    row.innerHTML = `
      <span class="stop-badge" aria-label="Stop ${newIndex + 1}">${newIndex + 1}</span>
      <div class="stop-loc-wrap sl-autocomplete-wrap">
        <label for="stop_loc_${newIndex}" class="sr-only">Stop ${newIndex + 1} Location</label>
        <input type="text" id="stop_loc_${newIndex}" name="stops[${newIndex}][location_text]" placeholder="Stop address or landmark" class="form-input" required>
        <input type="hidden" name="stops[${newIndex}][place_id]" value="">
        <input type="hidden" name="stops[${newIndex}][latitude]" value="">
        <input type="hidden" name="stops[${newIndex}][longitude]" value="">
      </div>
      <div class="stop-wait-wrap">
        <label for="stop_wait_${newIndex}" class="sr-only">Stop ${newIndex + 1} Waiting Duration</label>
        <select id="stop_wait_${newIndex}" name="stops[${newIndex}][waiting_minutes]" class="form-input">
          <option value="0">No waiting</option>
          <option value="15">15 min</option>
          <option value="30">30 min</option>
          <option value="60">1 hour</option>
          <option value="90">1.5 hours</option>
          <option value="120">2 hours</option>
          <option value="180">3 hours</option>
          <option value="240">4 hours</option>
          <option value="300">5 hours</option>
        </select>
      </div>
      <div class="stop-actions">
        <button type="button" class="icon-button js-move-up" aria-label="Move stop ${newIndex + 1} up">&uarr;</button>
        <button type="button" class="icon-button js-move-down" aria-label="Move stop ${newIndex + 1} down">&darr;</button>
        <button type="button" class="icon-button pin-btn" data-pin-trigger="stop" aria-label="Pin stop on map">Pin</button>
        <button type="button" class="icon-button pin-btn" data-pin-clear="stop" aria-label="Clear stop pin" hidden>Clr</button>
        <button type="button" class="icon-button stop-remove js-remove" aria-label="Remove stop">&times;</button>
      </div>
    `;

    container.appendChild(row);
    reindexStops();
    if (statusRegion) {
      statusRegion.textContent = `Stop ${newIndex + 1} added.`;
    }
    row.querySelector("input")?.focus();

    if (container.querySelectorAll(".stop-row").length >= 10) {
      addBtn.disabled = true;
    }
  });

  container.addEventListener("click", (e) => {
    const target = e.target instanceof Element ? e.target : null;
    const row = target?.closest(".stop-row");
    if (!(row instanceof HTMLElement)) {
      return;
    }

    if (target.closest(".js-remove")) {
      e.preventDefault();
      row.remove();
      reindexStops();
      if (statusRegion) {
        statusRegion.textContent = "Stop removed.";
      }
      if (container.querySelectorAll(".stop-row").length < 10) {
        addBtn.disabled = false;
      }
      if (container.querySelectorAll(".stop-row").length === 0 && noStopsMsg) {
        noStopsMsg.style.display = "block";
      }
    } else if (target.closest(".js-move-up")) {
      e.preventDefault();
      const prev = row.previousElementSibling;
      if (prev && prev.classList.contains("stop-row")) {
        container.insertBefore(row, prev);
        reindexStops();
        if (statusRegion) {
          statusRegion.textContent = "Stop moved up.";
        }
        row.querySelector(".js-move-up")?.focus();
      }
    } else if (target.closest(".js-move-down")) {
      e.preventDefault();
      const next = row.nextElementSibling;
      if (next && next.classList.contains("stop-row")) {
        container.insertBefore(next, row);
        reindexStops();
        if (statusRegion) {
          statusRegion.textContent = "Stop moved down.";
        }
        row.querySelector(".js-move-down")?.focus();
      }
    }
  });

  const hasReturnToggle = document.getElementById("has_return");
  const returnLegFields = document.getElementById("return-leg-fields");
  if (
    hasReturnToggle instanceof HTMLInputElement &&
    returnLegFields instanceof HTMLElement
  ) {
    hasReturnToggle.addEventListener("change", () => {
      returnLegFields.hidden = !hasReturnToggle.checked;
      returnLegFields.style.display = hasReturnToggle.checked
        ? "block"
        : "none";
    });
  }
};

loadPopoverFallback()
  .catch(() => undefined)
  .finally(() => {
    setupSiteNavigation();
  });
revealSections();
setupConsentAwareAnalytics();
setupColomboClock();
setupHomeLauncher();
setupPackageFilters();
setupPackageDialog();
setupMobileExpandables();
setupHoldCountdown();
setupPaymentOptionsStrip();
setupRideStopBuilder();

if (document.querySelector("[data-booking-route-map]")) {
  import("./booking-route-map.js")
    .then(({ initBookingRouteMaps }) => {
      initBookingRouteMaps();
    })
    .catch(() => undefined);
}
