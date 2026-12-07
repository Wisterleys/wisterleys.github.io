/**
 * Portfolio Main Script — Navigation, Accessible Drawer & Scrollspy
 * Base Template: iPortfolio - v3.4.0 (BootstrapMade)
 * License: https://bootstrapmade.com/license/
 */
(function () {
  "use strict";

  const DESKTOP_BREAKPOINT = 1200;
  const desktopMedia = window.matchMedia(`(min-width: ${DESKTOP_BREAKPOINT}px)`);
  const reducedMotionMedia = window.matchMedia("(prefers-reduced-motion: reduce)");

  const sidebar = document.getElementById("sidebar-nav");
  const backdrop = document.getElementById("sidebar-backdrop");
  const openBtn = document.getElementById("mobile-menu-toggle");
  const closeBtn = document.getElementById("mobile-menu-close");
  const backToTopBtn = document.getElementById("back-to-top");
  const navLinks = Array.from(document.querySelectorAll("#navbar .nav-link-item"));
  const sections = navLinks
    .map((link) => {
      const hash = link.getAttribute("href");
      return hash && hash.startsWith("#") ? document.querySelector(hash) : null;
    })
    .filter(Boolean);

  let isDrawerOpen = false;

  const getFocusableInSidebar = () => {
    if (!sidebar) return [];
    return Array.from(
      sidebar.querySelectorAll(
        'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )
    ).filter((el) => el.offsetParent !== null);
  };

  const syncSidebarAccessibility = () => {
    if (!sidebar) return;

    if (desktopMedia.matches) {
      isDrawerOpen = false;
      sidebar.classList.remove("is-open");
      sidebar.removeAttribute("aria-hidden");
      sidebar.inert = false;
      document.body.classList.remove("drawer-open");

      if (backdrop) {
        backdrop.classList.remove("is-visible");
        backdrop.hidden = true;
      }
      if (openBtn) {
        openBtn.setAttribute("aria-expanded", "false");
      }
    } else {
      sidebar.inert = !isDrawerOpen;
      if (isDrawerOpen) {
        sidebar.removeAttribute("aria-hidden");
      } else {
        sidebar.setAttribute("aria-hidden", "true");
      }
    }
  };

  const openDrawer = () => {
    if (desktopMedia.matches || !sidebar) return;
    isDrawerOpen = true;
    sidebar.classList.add("is-open");
    sidebar.inert = false;
    sidebar.removeAttribute("aria-hidden");
    document.body.classList.add("drawer-open");

    if (backdrop) {
      backdrop.hidden = false;
      requestAnimationFrame(() => backdrop.classList.add("is-visible"));
    }
    if (openBtn) {
      openBtn.setAttribute("aria-expanded", "true");
    }

    const focusables = getFocusableInSidebar();
    if (focusables.length > 0) {
      focusables[0].focus();
    }
  };

  const closeDrawer = (restoreFocus = true) => {
    if (!isDrawerOpen || !sidebar) return;
    isDrawerOpen = false;
    sidebar.classList.remove("is-open");
    sidebar.inert = true;
    sidebar.setAttribute("aria-hidden", "true");
    document.body.classList.remove("drawer-open");

    if (backdrop) {
      backdrop.classList.remove("is-visible");
      backdrop.hidden = true;
    }
    if (openBtn) {
      openBtn.setAttribute("aria-expanded", "false");
      if (restoreFocus && !desktopMedia.matches) {
        openBtn.focus();
      }
    }
  };

  if (openBtn) {
    openBtn.addEventListener("click", () => {
      if (isDrawerOpen) {
        closeDrawer(true);
      } else {
        openDrawer();
      }
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener("click", () => closeDrawer(true));
  }

  if (backdrop) {
    backdrop.addEventListener("click", () => closeDrawer(true));
  }

  document.addEventListener("keydown", (event) => {
    if (!isDrawerOpen) return;

    if (event.key === "Escape") {
      event.preventDefault();
      closeDrawer(true);
      return;
    }

    if (event.key === "Tab") {
      const focusables = getFocusableInSidebar();
      if (focusables.length === 0) return;

      const first = focusables[0];
      const last = focusables[focusables.length - 1];

      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  if (typeof desktopMedia.addEventListener === "function") {
    desktopMedia.addEventListener("change", syncSidebarAccessibility);
  } else {
    desktopMedia.addListener(syncSidebarAccessibility);
  }
  syncSidebarAccessibility();

  /* Smooth scroll for internal anchor links */
  const scrollToTarget = (targetEl) => {
    const offset = desktopMedia.matches ? 0 : 56;
    const top = targetEl.getBoundingClientRect().top + window.scrollY - offset;
    window.scrollTo({
      top: Math.max(0, top),
      behavior: reducedMotionMedia.matches ? "auto" : "smooth"
    });
  };

  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", (event) => {
      const hash = anchor.getAttribute("href");
      if (!hash || hash === "#") return;

      const targetEl = document.querySelector(hash);
      if (!targetEl) return;

      event.preventDefault();
      if (isDrawerOpen) {
        closeDrawer(false);
      }
      scrollToTarget(targetEl);

      if (history.pushState) {
        history.pushState(null, "", hash);
      }
    });
  });

  /* Scrollspy for active navigation link */
  const setActiveNav = (activeId) => {
    navLinks.forEach((link) => {
      const isMatch = link.getAttribute("href") === `#${activeId}`;
      link.classList.toggle("active", isMatch);
      if (isMatch) {
        link.setAttribute("aria-current", "location");
      } else {
        link.removeAttribute("aria-current");
      }
    });
  };

  const updateActiveSection = () => {
    if (sections.length === 0) return;

    const scrollPosition = window.scrollY + (desktopMedia.matches ? 160 : 180);
    let currentId = sections[0].id;

    for (const section of sections) {
      if (section.offsetTop <= scrollPosition) {
        currentId = section.id;
      }
    }

    const nearBottom =
      window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 40;
    if (nearBottom) {
      currentId = sections[sections.length - 1].id;
    }

    setActiveNav(currentId);
  };

  /* Back-to-top visibility */
  const updateBackToTop = () => {
    if (!backToTopBtn) return;
    backToTopBtn.classList.toggle("is-visible", window.scrollY > 280);
  };

  if (backToTopBtn) {
    backToTopBtn.addEventListener("click", () => {
      window.scrollTo({
        top: 0,
        behavior: reducedMotionMedia.matches ? "auto" : "smooth"
      });
    });
  }

  let ticking = false;
  window.addEventListener(
    "scroll",
    () => {
      if (!ticking) {
        window.requestAnimationFrame(() => {
          updateActiveSection();
          updateBackToTop();
          ticking = false;
        });
        ticking = true;
      }
    },
    { passive: true }
  );

  window.addEventListener("load", () => {
    updateActiveSection();
    updateBackToTop();
  });
})();
